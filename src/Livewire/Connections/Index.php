<?php

namespace Platform\TeamConnectors\Livewire\Connections;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\TeamConnectors\Models\TeamConnectorProviderConnection;
use Platform\TeamConnectors\Services\ConnectionTestService;

/**
 * Verwaltung der Provider-Verbindungen eines Teams (anlegen, testen, löschen).
 *
 * Credentials werden verschlüsselt abgelegt (EncryptedJson) und nie wieder
 * angezeigt. „Testen" prüft live gegen die Anbieter-API und synct bei Postmark
 * (mit Account-Token) die Sende-Domains.
 */
class Index extends Component
{
    public bool $showCreate = false;

    public string $name = '';
    public string $provider = 'postmark';

    // Postmark
    public string $serverToken = '';
    public string $accountToken = ''; // optional, nur für Domain-Sync

    // WhatsApp
    public string $phoneNumberId = '';
    public string $accessToken = '';

    // Testergebnis (Callout)
    public ?string $testMessage = null;
    public string $testVariant = 'neutral';

    // Domains-Modal
    public bool $showDomains = false;
    public ?int $domainsConnectionId = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['required', 'in:postmark,whatsapp'],
            'serverToken' => ['required_if:provider,postmark'],
            'phoneNumberId' => ['required_if:provider,whatsapp'],
            'accessToken' => ['required_if:provider,whatsapp'],
        ];
    }

    public function create(): void
    {
        $this->validate();

        $team = Auth::user()?->currentTeam;
        if (!$team) {
            $this->addError('name', 'Kein Team-Kontext.');

            return;
        }

        $credentials = match ($this->provider) {
            'postmark' => array_filter([
                'server_token' => $this->serverToken,
                'account_token' => $this->accountToken ?: null,
            ], fn ($v) => $v !== null && $v !== ''),
            'whatsapp' => ['phone_number_id' => $this->phoneNumberId, 'access_token' => $this->accessToken],
            default => [],
        };

        TeamConnectorProviderConnection::create([
            'team_id' => $team->id,
            'created_by_user_id' => Auth::id(),
            'provider' => $this->provider,
            'name' => $this->name,
            'status' => 'draft',
            'credentials' => $credentials,
        ]);

        $this->reset(['name', 'serverToken', 'accountToken', 'phoneNumberId', 'accessToken', 'showCreate']);
        $this->provider = 'postmark';
    }

    public function test(int $id): void
    {
        $connection = $this->teamConnections()->find($id);
        if (!$connection) {
            return;
        }

        $result = app(ConnectionTestService::class)->test($connection);

        if ($result['ok']) {
            $parts = ['Verbindung „' . $connection->name . '" ist aktiv.'];
            if (($result['domain_sync'] ?? false)) {
                $parts[] = ($result['domains_synced'] ?? 0) . ' Domain(s) synchronisiert.';
            }
            $this->testMessage = implode(' ', $parts);
            $this->testVariant = 'success';
        } else {
            $this->testMessage = 'Test fehlgeschlagen: ' . ($result['error'] ?? 'unbekannt');
            $this->testVariant = 'danger';
        }
    }

    public function delete(int $id): void
    {
        $this->teamConnections()->whereKey($id)->delete();
    }

    public function openDomains(int $id): void
    {
        $this->domainsConnectionId = $id;
        $this->showDomains = true;
    }

    public function closeDomains(): void
    {
        $this->reset(['showDomains', 'domainsConnectionId']);
    }

    protected function teamConnections()
    {
        $teamId = (int) (Auth::user()?->currentTeam?->id ?? 0);

        return TeamConnectorProviderConnection::query()->where('team_id', $teamId);
    }

    public function render()
    {
        $connections = $this->teamConnections()
            ->withCount(['channels', 'domains'])
            ->orderBy('provider')
            ->get();

        $domainsConnection = $this->domainsConnectionId
            ? $connections->firstWhere('id', $this->domainsConnectionId)
            : null;
        $domainsConnection?->loadMissing('domains');

        return view('team-connectors::livewire.connections.index', [
            'connections' => $connections,
            'domainsConnection' => $domainsConnection,
        ])->layout('platform::layouts.app');
    }
}
