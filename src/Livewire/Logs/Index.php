<?php

namespace Platform\TeamConnectors\Livewire\Logs;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\TeamConnectors\Models\TeamConnectorLog;

/**
 * Aktivitäts-/Log-Ansicht: technisches Protokoll der Kanal-Aktivität
 * (Versand, Empfang, nicht zugeordnete Webhooks, Fehler) — neueste zuerst.
 *
 * Zeigt Logs des aktuellen Teams sowie nicht zugeordnete System-Einträge
 * (team_id NULL, z. B. Inbound-Webhooks ohne passenden Kanal).
 */
class Index extends Component
{
    public string $statusFilter = 'all'; // all | ok | error

    public function setStatus(string $status): void
    {
        $this->statusFilter = in_array($status, ['ok', 'error'], true) ? $status : 'all';
    }

    public function render()
    {
        $teamId = (int) (Auth::user()?->currentTeam?->id ?? 0);

        $query = TeamConnectorLog::query()
            ->with('channel')
            ->where(fn ($q) => $q->where('team_id', $teamId)->orWhereNull('team_id'))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        $logs = $query->limit(200)->get();

        return view('team-connectors::livewire.logs.index', [
            'logs' => $logs,
            'okCount' => TeamConnectorLog::query()
                ->where(fn ($q) => $q->where('team_id', $teamId)->orWhereNull('team_id'))
                ->where('status', 'ok')->count(),
            'errorCount' => TeamConnectorLog::query()
                ->where(fn ($q) => $q->where('team_id', $teamId)->orWhereNull('team_id'))
                ->where('status', 'error')->count(),
        ])->layout('platform::layouts.app');
    }
}
