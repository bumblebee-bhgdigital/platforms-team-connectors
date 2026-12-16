{{--
    Team Connectors — Dashboard (nx-Design-System)
    Übersicht team-besessener Kommunikationskanäle: Kennzahlen, Kanäle, letzte Nachrichten.
--}}

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Team Connectors" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Team Connectors', 'icon' => 'cube'],
        ]">
            <x-nx-button variant="primary" size="sm" :href="route('team-connectors.connections.index')">
                @svg('heroicon-o-plus', 'w-4 h-4')
                <span>Verbindung</span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        <x-nx-stat-grid :cols="4">
            <x-nx-stat label="Verbindungen" :value="$stats['connections']" icon="heroicon-o-link" />
            <x-nx-stat label="Aktive Kanäle" :value="$stats['channels']" icon="heroicon-o-signal" accent="var(--nx-success)" />
            <x-nx-stat label="Eingehend" :value="$stats['inbound']" icon="heroicon-o-arrow-down-tray" />
            <x-nx-stat label="Ausgehend" :value="$stats['outbound']" icon="heroicon-o-arrow-up-tray" />
        </x-nx-stat-grid>

        <x-nx-section icon="heroicon-o-signal" title="Kanäle" :hint="$channels->count()"
                      description="Team-besessene Kanäle mit Absender und Bindung an einen Konsumenten.">
            @if($channels->isEmpty())
                <x-nx-card>
                    <x-nx-empty icon="heroicon-o-signal">
                        Noch keine Kanäle. Lege zuerst eine Verbindung an.
                        <x-slot name="action">
                            <x-nx-button variant="secondary" size="sm" :href="route('team-connectors.connections.index')">
                                Zu den Verbindungen
                            </x-nx-button>
                        </x-slot>
                    </x-nx-empty>
                </x-nx-card>
            @else
                <x-nx-card flush>
                    <x-nx-table>
                        <x-nx-table-header>
                            <x-nx-table-header-cell>Name</x-nx-table-header-cell>
                            <x-nx-table-header-cell>Typ</x-nx-table-header-cell>
                            <x-nx-table-header-cell>Absender</x-nx-table-header-cell>
                            <x-nx-table-header-cell>Bindung</x-nx-table-header-cell>
                            <x-nx-table-header-cell>Status</x-nx-table-header-cell>
                        </x-nx-table-header>
                        <x-nx-table-body>
                            @foreach($channels as $channel)
                                <x-nx-table-row>
                                    <x-nx-table-cell>{{ $channel->name }}</x-nx-table-cell>
                                    <x-nx-table-cell>{{ $channel->type }}</x-nx-table-cell>
                                    <x-nx-table-cell>{{ $channel->sender_identifier ?: '—' }}</x-nx-table-cell>
                                    <x-nx-table-cell>
                                        @forelse($channel->bindings as $binding)
                                            <x-nx-badge variant="info" dot>{{ $binding->consumer_key }}</x-nx-badge>
                                        @empty
                                            <span class="text-[color:var(--nx-faint)]">—</span>
                                        @endforelse
                                    </x-nx-table-cell>
                                    <x-nx-table-cell>
                                        @if($channel->is_active)
                                            <x-nx-badge variant="success" dot>aktiv</x-nx-badge>
                                        @else
                                            <x-nx-badge variant="neutral" dot>inaktiv</x-nx-badge>
                                        @endif
                                    </x-nx-table-cell>
                                </x-nx-table-row>
                            @endforeach
                        </x-nx-table-body>
                    </x-nx-table>
                </x-nx-card>
            @endif
        </x-nx-section>

        <x-nx-section icon="heroicon-o-chat-bubble-left-right" title="Letzte Nachrichten" :hint="$recentMessages->count()">
            @if($recentMessages->isEmpty())
                <x-nx-card>
                    <x-nx-empty icon="heroicon-o-chat-bubble-left-right">Noch keine Nachrichten.</x-nx-empty>
                </x-nx-card>
            @else
                <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                    @foreach($recentMessages as $message)
                        <x-nx-list-item
                            icon="{{ $message->direction === 'inbound' ? 'heroicon-o-arrow-down-tray' : 'heroicon-o-arrow-up-tray' }}"
                            :title="$message->subject ?: ($message->body ? \Illuminate\Support\Str::limit(strip_tags($message->body), 60) : '(ohne Betreff)')"
                            subtitle="{{ $message->direction === 'inbound' ? ('von ' . ($message->from_identifier ?? '—')) : ('an ' . ($message->to_identifier ?? '—')) }}"
                            :meta="optional($message->sent_at ?? $message->received_at)->diffForHumans()" />
                    @endforeach
                </x-nx-card>
            @endif
        </x-nx-section>
    </x-ui-page-container>

    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Verbindungen" width="w-80" :defaultOpen="true">
            <div class="p-6 space-y-6">
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-[color:var(--nx-faint)] mb-3">Verbindungen</h3>
                    @forelse($connections as $connection)
                        <div class="flex items-center justify-between py-1.5 text-sm">
                            <span class="text-[color:var(--nx-text)]">{{ $connection->name }}</span>
                            <span class="text-[color:var(--nx-faint)]">{{ $connection->provider }}</span>
                        </div>
                    @empty
                        <div class="text-sm text-[color:var(--nx-muted)]">Noch keine Verbindungen.</div>
                    @endforelse
                </div>
            </div>
        </x-ui-page-sidebar>
    </x-slot>

    <x-slot name="activity">
        <x-ui-page-sidebar title="Aktivitäten" width="w-80" :defaultOpen="false" storeKey="activityOpen" side="right">
            <div class="p-6 space-y-6">
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-[color:var(--nx-faint)] mb-3">Letzte Aktivitäten</h3>
                    <div class="text-sm text-[color:var(--nx-muted)]">Noch keine Aktivitäten.</div>
                </div>
            </div>
        </x-ui-page-sidebar>
    </x-slot>
</x-ui-page>
