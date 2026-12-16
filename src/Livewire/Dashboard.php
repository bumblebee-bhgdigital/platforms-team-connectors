<?php

namespace Platform\TeamConnectors\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\TeamConnectors\Models\TeamConnectorChannel;
use Platform\TeamConnectors\Models\TeamConnectorMessage;
use Platform\TeamConnectors\Models\TeamConnectorProviderConnection;

/**
 * Übersicht des Moduls: Kennzahlen, Kanäle (mit Bindung) und letzte Nachrichten.
 */
class Dashboard extends Component
{
    public function render()
    {
        $teamId = (int) (Auth::user()?->currentTeam?->id ?? 0);

        $connections = TeamConnectorProviderConnection::query()
            ->where('team_id', $teamId)
            ->orderBy('provider')
            ->get();

        $channels = TeamConnectorChannel::query()
            ->with('bindings')
            ->where('team_id', $teamId)
            ->orderBy('type')
            ->get();

        $stats = [
            'connections' => $connections->count(),
            'channels' => $channels->where('is_active', true)->count(),
            'inbound' => TeamConnectorMessage::where('team_id', $teamId)->where('direction', 'inbound')->count(),
            'outbound' => TeamConnectorMessage::where('team_id', $teamId)->where('direction', 'outbound')->count(),
        ];

        $recentMessages = TeamConnectorMessage::query()
            ->where('team_id', $teamId)
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('team-connectors::livewire.dashboard', [
            'connections' => $connections,
            'channels' => $channels,
            'stats' => $stats,
            'recentMessages' => $recentMessages,
        ])->layout('platform::layouts.app');
    }
}
