<?php

namespace Platform\TeamConnectors\Livewire\Channels;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Platform\TeamConnectors\Models\TeamConnectorChannel;
use Platform\TeamConnectors\Models\TeamConnectorProviderConnection;
use Platform\TeamConnectors\Registry\InboundConsumerRegistry;
use Platform\TeamConnectors\Services\ChannelSharingService;

/**
 * Verwaltung der Kanäle und ihrer generischen Bindungen sowie der Freigaben.
 *
 * Kanäle sind owner-zentriert: standardmäßig privat (nur der Ersteller), per
 * „Teilen" für einzelne Personen oder das ganze Team freigebbar. Nur der Owner
 * verwaltet Bindungen, Status, Löschen und Freigaben.
 */
class Index extends Component
{
    // Kanal anlegen
    public bool $showCreate = false;
    public ?int $providerConnectionId = null;
    public string $channelName = '';
    public string $senderIdentifier = '';

    // Bindungen
    public bool $showBindings = false;
    public ?int $bindingChannelId = null;
    public string $consumerKey = '';
    public string $contextType = '';
    public ?int $contextId = null;

    // Teilen
    public bool $showShares = false;
    public ?int $shareChannelId = null;
    public string $shareMode = 'team'; // team | user
    public ?int $shareUserId = null;

    // Bearbeiten
    public bool $showEditChannel = false;
    public ?int $editChannelId = null;
    public string $editChannelName = '';
    public string $editSenderIdentifier = '';

    protected function typeForProvider(string $provider): string
    {
        return match ($provider) {
            'whatsapp' => 'whatsapp',
            default => 'email',
        };
    }

    /**
     * Absender-Guardrail (E-Mail): nur von einer verifizierten Domain senden.
     * Greift nur, wenn für die Verbindung überhaupt verifizierte Domains bekannt
     * sind. Liefert den Fehlertext oder null.
     */
    protected function senderDomainError(TeamConnectorProviderConnection $connection, string $sender): ?string
    {
        if ($this->typeForProvider($connection->provider) !== 'email') {
            return null;
        }

        $verified = $connection->domains()
            ->where('is_verified', true)
            ->pluck('domain')
            ->map(fn ($d) => strtolower((string) $d))
            ->all();

        if (empty($verified)) {
            return null;
        }

        $domain = strtolower((string) substr((string) strrchr($sender, '@'), 1));
        if ($domain === '' || !in_array($domain, $verified, true)) {
            return 'Absender-Domain ist in dieser Verbindung nicht verifiziert. Verifiziert: ' . implode(', ', $verified);
        }

        return null;
    }

    /**
     * Eindeutigkeit des Absenders je Team+Typ — nur unter lebenden Zeilen,
     * damit gelöschte (soft-deleted) Absenderadressen wieder frei sind.
     */
    protected function uniqueSenderRule(string $type, ?int $ignoreId)
    {
        $rule = Rule::unique('team_connector_channels', 'sender_identifier')
            ->where(fn ($q) => $q
                ->where('team_id', $this->currentTeamId())
                ->where('type', $type)
                ->whereNull('deleted_at'));

        return $ignoreId ? $rule->ignore($ignoreId) : $rule;
    }

    public function createChannel(): void
    {
        $this->validate([
            'providerConnectionId' => ['required', 'integer'],
            'channelName' => ['required', 'string', 'max:255'],
            'senderIdentifier' => ['required', 'string', 'max:255'],
        ]);

        $teamId = $this->currentTeamId();

        $connection = TeamConnectorProviderConnection::query()
            ->where('team_id', $teamId)
            ->find($this->providerConnectionId);
        if (!$connection) {
            $this->addError('providerConnectionId', 'Verbindung nicht gefunden.');

            return;
        }

        if ($error = $this->senderDomainError($connection, $this->senderIdentifier)) {
            $this->addError('senderIdentifier', $error);

            return;
        }

        $type = $this->typeForProvider($connection->provider);

        $this->validate([
            'senderIdentifier' => ['required', 'string', 'max:255', $this->uniqueSenderRule($type, null)],
        ]);

        TeamConnectorChannel::create([
            'provider_connection_id' => $connection->id,
            'team_id' => $teamId,
            'created_by_user_id' => Auth::id(),
            'type' => $type,
            'provider' => $connection->provider,
            'name' => $this->channelName,
            'sender_identifier' => $this->senderIdentifier,
            'visibility' => 'private',
            'is_active' => true,
        ]);

        $this->reset(['providerConnectionId', 'channelName', 'senderIdentifier', 'showCreate']);
    }

    public function toggleActive(int $id): void
    {
        $channel = $this->ownedChannel($id);
        if ($channel) {
            $channel->is_active = !$channel->is_active;
            $channel->save();
        }
    }

    public function deleteChannel(int $id): void
    {
        $channel = $this->ownedChannel($id);
        $channel?->delete();
    }

    // --- Bearbeiten (nur Owner) ------------------------------------------------

    public function openEditChannel(int $id): void
    {
        $channel = $this->ownedChannel($id);
        if (!$channel) {
            return;
        }

        $this->editChannelId = $id;
        $this->editChannelName = (string) $channel->name;
        $this->editSenderIdentifier = (string) $channel->sender_identifier;
        $this->showEditChannel = true;
    }

    public function closeEditChannel(): void
    {
        $this->reset(['showEditChannel', 'editChannelId', 'editChannelName', 'editSenderIdentifier']);
    }

    public function saveChannelEdit(): void
    {
        $channel = $this->ownedChannel($this->editChannelId);
        if (!$channel) {
            return;
        }

        $this->validate([
            'editChannelName' => ['required', 'string', 'max:255'],
            'editSenderIdentifier' => ['required', 'string', 'max:255', $this->uniqueSenderRule($channel->type, $channel->id)],
        ]);

        $connection = TeamConnectorProviderConnection::query()
            ->where('team_id', $this->currentTeamId())
            ->find($channel->provider_connection_id);

        if ($connection && $error = $this->senderDomainError($connection, $this->editSenderIdentifier)) {
            $this->addError('editSenderIdentifier', $error);

            return;
        }

        $channel->name = $this->editChannelName;
        $channel->sender_identifier = $this->editSenderIdentifier;
        $channel->save();

        $this->closeEditChannel();
    }

    // --- Bindungen (nur Owner) -------------------------------------------------

    public function openBindings(int $channelId): void
    {
        if (!$this->ownedChannel($channelId)) {
            return;
        }
        $this->bindingChannelId = $channelId;
        $this->showBindings = true;
        $this->reset(['consumerKey', 'contextType', 'contextId']);
    }

    public function closeBindings(): void
    {
        $this->reset(['showBindings', 'bindingChannelId', 'consumerKey', 'contextType', 'contextId']);
    }

    public function addBinding(): void
    {
        $this->validate([
            'consumerKey' => ['required', 'string', 'max:255'],
            'contextType' => ['nullable', 'string', 'max:255'],
            'contextId' => ['nullable', 'integer'],
        ]);

        $channel = $this->ownedChannel($this->bindingChannelId);
        if (!$channel) {
            return;
        }

        $channel->bindings()->create([
            'consumer_key' => $this->consumerKey,
            'context_type' => $this->contextType ?: null,
            'context_id' => $this->contextId ?: null,
            'is_active' => true,
        ]);

        $this->reset(['consumerKey', 'contextType', 'contextId']);
    }

    public function removeBinding(int $bindingId): void
    {
        $channel = $this->ownedChannel($this->bindingChannelId);
        if ($channel) {
            $channel->bindings()->whereKey($bindingId)->delete();
        }
    }

    // --- Teilen (nur Owner) ----------------------------------------------------

    public function openShares(int $channelId): void
    {
        if (!$this->ownedChannel($channelId)) {
            return;
        }
        $this->shareChannelId = $channelId;
        $this->showShares = true;
        $this->shareMode = 'team';
        $this->shareUserId = null;
    }

    public function closeShares(): void
    {
        $this->reset(['showShares', 'shareChannelId', 'shareUserId']);
        $this->shareMode = 'team';
    }

    public function addShare(): void
    {
        $channel = $this->ownedChannel($this->shareChannelId);
        if (!$channel) {
            return;
        }

        $teamId = $this->currentTeamId();
        $sharing = app(ChannelSharingService::class);

        if ($this->shareMode === 'user') {
            $this->validate(['shareUserId' => ['required', 'integer']]);
            $sharing->createShare(Auth::user(), $channel, $teamId, (int) $this->shareUserId);
        } else {
            $sharing->createShare(Auth::user(), $channel, $teamId, null);
        }

        $this->shareUserId = null;
        $this->shareMode = 'team';
    }

    public function removeShare(int $shareId): void
    {
        $channel = $this->ownedChannel($this->shareChannelId);
        if (!$channel) {
            return;
        }

        app(ChannelSharingService::class)->deleteShare(Auth::user(), $channel, $shareId);
    }

    // --- Helpers ---------------------------------------------------------------

    protected function currentTeamId(): int
    {
        return (int) (Auth::user()?->currentTeam?->id ?? 0);
    }

    /** Lädt einen Kanal nur, wenn der aktuelle User sein Owner ist. */
    protected function ownedChannel(?int $id): ?TeamConnectorChannel
    {
        if (!$id) {
            return null;
        }

        return TeamConnectorChannel::query()
            ->where('team_id', $this->currentTeamId())
            ->where('created_by_user_id', Auth::id())
            ->find($id);
    }

    public function render()
    {
        $user = Auth::user();
        $teamId = $this->currentTeamId();
        $sharing = app(ChannelSharingService::class);

        $query = TeamConnectorChannel::query()
            ->with(['bindings', 'shares.user', 'shares.team'])
            ->where('team_id', $teamId)
            ->orderBy('type');

        $sharing->visibleTo($query, $user, $teamId);

        $channels = $query->get();

        $connectionOptions = TeamConnectorProviderConnection::query()
            ->where('team_id', $teamId)
            ->orderBy('provider')
            ->get()
            ->map(fn (TeamConnectorProviderConnection $c) => [
                'value' => $c->id,
                'label' => $c->name . ' (' . $c->provider . ')',
            ])
            ->all();

        $bindingChannel = $this->bindingChannelId
            ? $channels->firstWhere('id', $this->bindingChannelId)
            : null;

        $shareChannel = $this->shareChannelId
            ? $channels->firstWhere('id', $this->shareChannelId)
            : null;

        // Team-Mitglieder für den Teilen-Dialog (ohne den Owner selbst).
        $memberOptions = [];
        if ($shareChannel && $user?->currentTeam) {
            $memberOptions = $user->currentTeam->users
                ->where('id', '!=', $shareChannel->created_by_user_id)
                ->map(fn ($u) => ['value' => $u->id, 'label' => $u->name ?: $u->email])
                ->values()
                ->all();
        }

        return view('team-connectors::livewire.channels.index', [
            'channels' => $channels,
            'connectionOptions' => $connectionOptions,
            'consumerKeys' => app(InboundConsumerRegistry::class)->keys(),
            'bindingChannel' => $bindingChannel,
            'shareChannel' => $shareChannel,
            'memberOptions' => $memberOptions,
            'sharing' => $sharing,
            'currentUserId' => (int) ($user?->id ?? 0),
        ])->layout('platform::layouts.app');
    }
}
