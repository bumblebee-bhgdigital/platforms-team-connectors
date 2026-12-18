{{--
    Team Connectors — Aktivität / Log (nx)
    Technisches Protokoll: Versand, Empfang, nicht zugeordnete Webhooks, Fehler.
--}}

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Team Connectors" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Team Connectors', 'icon' => 'cube', 'route' => route('team-connectors.dashboard')],
            ['label' => 'Aktivität'],
        ]" />
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        <x-nx-section icon="heroicon-o-queue-list" title="Aktivität" :hint="$logs->count()"
                      description="Technisches Protokoll der Kanal-Aktivität — Versand, Empfang, nicht zugeordnete Webhooks und Fehler. Neueste zuerst.">

            <div class="flex items-center gap-2">
                <x-nx-button :variant="$statusFilter === 'all' ? 'secondary' : 'ghost'" size="sm" wire:click="setStatus('all')">
                    Alle
                </x-nx-button>
                <x-nx-button :variant="$statusFilter === 'ok' ? 'secondary' : 'ghost'" size="sm" wire:click="setStatus('ok')">
                    OK ({{ $okCount }})
                </x-nx-button>
                <x-nx-button :variant="$statusFilter === 'error' ? 'secondary' : 'ghost'" size="sm" wire:click="setStatus('error')">
                    Fehler ({{ $errorCount }})
                </x-nx-button>
            </div>

            @if($logs->isEmpty())
                <x-nx-card>
                    <x-nx-empty icon="heroicon-o-queue-list">
                        Noch keine Aktivität. Sobald über einen Kanal gesendet oder empfangen wird,
                        erscheinen hier die Einträge.
                    </x-nx-empty>
                </x-nx-card>
            @else
                <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                    @foreach($logs as $log)
                        @php
                            $icon = match ($log->event) {
                                'message.sent' => 'heroicon-o-paper-airplane',
                                'message.received' => 'heroicon-o-inbox-arrow-down',
                                'inbound.unmatched' => 'heroicon-o-question-mark-circle',
                                'trigger.failed' => 'heroicon-o-bolt-slash',
                                default => 'heroicon-o-queue-list',
                            };
                            $meta = [];
                            if ($log->channel) { $meta[] = $log->channel->name; }
                            if ($log->recipient) { $meta[] = $log->recipient; }
                            if ($log->source) { $meta[] = $log->source; }
                        @endphp
                        <x-nx-list-item
                            :icon="$icon"
                            :title="$log->summary ?: $log->event"
                            :subtitle="$log->event . ' · ' . ($log->created_at?->format('d.m.Y H:i:s') ?? '')">
                            <x-slot name="trailing">
                                @if(!empty($meta))
                                    <span class="text-xs text-[color:var(--nx-faint)]">{{ implode(' · ', $meta) }}</span>
                                @endif
                                @if($log->status === 'ok')
                                    <x-nx-badge variant="success" dot>ok</x-nx-badge>
                                @else
                                    <x-nx-badge variant="danger" dot>Fehler</x-nx-badge>
                                @endif
                            </x-slot>
                        </x-nx-list-item>
                    @endforeach
                </x-nx-card>
            @endif
        </x-nx-section>
    </x-ui-page-container>
</x-ui-page>
