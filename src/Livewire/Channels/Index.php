<?php

namespace Platform\TeamConnectors\Livewire\Channels;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\TeamConnectors\Models\TeamConnectorChannel;
use Platform\TeamConnectors\Models\TeamConnectorProviderConnection;
use Platform\TeamConnectors\Registry\InboundConsumerRegistry;

/**
 * Verwaltung der Kanäle eines Teams und ihrer generischen Bindungen.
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

    protected function typeForProvider(string $provider): string
    {
        return match ($provider) {
            'whatsapp' => 'whatsapp',
            default => 'email',
        };
    }

    public function createChannel(): void
    {
        $this->validate([
            'providerConnectionId' => ['required', 'integer'],
            'channelName' => ['required', 'string', 'max:255'],
            'senderIdentifier' => ['required', 'string', 'max:255'],
        ]);

        $teamId = (int) (Auth::user()?->currentTeam?->id ?? 0);

        $connection = TeamConnectorProviderConnection::query()
            ->where('team_id', $teamId)
            ->find($this->providerConnectionId);
        if (!$connection) {
            $this->addError('providerConnectionId', 'Verbindung nicht gefunden.');

            return;
        }

        // Absender-Guardrail (E-Mail): nur von einer verifizierten Domain senden.
        // Greift nur, wenn für die Verbindung überhaupt verifizierte Domains bekannt sind.
        if ($this->typeForProvider($connection->provider) === 'email') {
            $verified = $connection->domains()
                ->where('is_verified', true)
                ->pluck('domain')
                ->map(fn ($d) => strtolower((string) $d))
                ->all();

            if (!empty($verified)) {
                $senderDomain = strtolower((string) substr((string) strrchr($this->senderIdentifier, '@'), 1));
                if ($senderDomain === '' || !in_array($senderDomain, $verified, true)) {
                    $this->addError('senderIdentifier', 'Absender-Domain ist in dieser Verbindung nicht verifiziert. Verifiziert: ' . implode(', ', $verified));

                    return;
                }
            }
        }

        TeamConnectorChannel::create([
            'provider_connection_id' => $connection->id,
            'team_id' => $teamId,
            'created_by_user_id' => Auth::id(),
            'type' => $this->typeForProvider($connection->provider),
            'provider' => $connection->provider,
            'name' => $this->channelName,
            'sender_identifier' => $this->senderIdentifier,
            'is_active' => true,
        ]);

        $this->reset(['providerConnectionId', 'channelName', 'senderIdentifier', 'showCreate']);
    }

    public function toggleActive(int $id): void
    {
        $channel = $this->teamChannels()->find($id);
        if ($channel) {
            $channel->is_active = !$channel->is_active;
            $channel->save();
        }
    }

    public function deleteChannel(int $id): void
    {
        $this->teamChannels()->whereKey($id)->delete();
    }

    public function openBindings(int $channelId): void
    {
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

        $channel = $this->teamChannels()->find($this->bindingChannelId);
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
        $channel = $this->teamChannels()->find($this->bindingChannelId);
        if ($channel) {
            $channel->bindings()->whereKey($bindingId)->delete();
        }
    }

    protected function teamChannels()
    {
        $teamId = (int) (Auth::user()?->currentTeam?->id ?? 0);

        return TeamConnectorChannel::query()->where('team_id', $teamId);
    }

    public function render()
    {
        $teamId = (int) (Auth::user()?->currentTeam?->id ?? 0);

        $channels = TeamConnectorChannel::query()
            ->with('bindings')
            ->where('team_id', $teamId)
            ->orderBy('type')
            ->get();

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

        return view('team-connectors::livewire.channels.index', [
            'channels' => $channels,
            'connectionOptions' => $connectionOptions,
            'consumerKeys' => app(InboundConsumerRegistry::class)->keys(),
            'bindingChannel' => $bindingChannel,
        ])->layout('platform::layouts.app');
    }
}
