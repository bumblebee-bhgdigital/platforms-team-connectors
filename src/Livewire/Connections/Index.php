<?php

namespace Platform\TeamConnectors\Livewire\Connections;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\TeamConnectors\Models\TeamConnectorProviderConnection;

/**
 * Verwaltung der Provider-Verbindungen eines Teams (anlegen, löschen).
 *
 * Credentials werden verschlüsselt abgelegt (EncryptedJson) und nie wieder
 * angezeigt.
 */
class Index extends Component
{
    public bool $showCreate = false;

    public string $name = '';
    public string $provider = 'postmark';

    // Postmark
    public string $serverToken = '';

    // WhatsApp
    public string $phoneNumberId = '';
    public string $accessToken = '';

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
            'postmark' => ['server_token' => $this->serverToken],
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

        $this->reset(['name', 'serverToken', 'phoneNumberId', 'accessToken', 'showCreate']);
        $this->provider = 'postmark';
    }

    public function delete(int $id): void
    {
        $teamId = (int) (Auth::user()?->currentTeam?->id ?? 0);

        TeamConnectorProviderConnection::query()
            ->where('team_id', $teamId)
            ->whereKey($id)
            ->delete();
    }

    public function render()
    {
        $teamId = (int) (Auth::user()?->currentTeam?->id ?? 0);

        $connections = TeamConnectorProviderConnection::query()
            ->where('team_id', $teamId)
            ->withCount('channels')
            ->orderBy('provider')
            ->get();

        return view('team-connectors::livewire.connections.index', [
            'connections' => $connections,
        ])->layout('platform::layouts.app');
    }
}
