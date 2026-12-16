{{--
    Team Connectors — Dashboard (nx)
    Übersicht team-besessener Kommunikationskanäle. Keine inneren Sidebars (Konvention).
--}}

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Team Connectors" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Team Connectors', 'icon' => 'cube'],
        ]">
            <x-nx-dropdown label="Neu">
                <x-nx-dropdown-item :href="route('team-connectors.connections.index')">
                    @svg('heroicon-o-link', 'w-4 h-4') Verbindung
                </x-nx-dropdown-item>
                <x-nx-dropdown-item :href="route('team-connectors.channels.index')">
                    @svg('heroicon-o-signal', 'w-4 h-4') Kanal
                </x-nx-dropdown-item>
            </x-nx-dropdown>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-8">
        @if($connections->isEmpty() && $channels->isEmpty())
            {{-- Onboarding --}}
            <x-nx-card>
                <x-nx-empty icon="heroicon-o-inbox-stack">
                    <span class="font-medium text-[color:var(--nx-text)]">Noch nichts eingerichtet.</span>
                    So geht's: zuerst eine <strong>Verbindung</strong> zu einem Provider (Postmark, WhatsApp),
                    dann einen <strong>Kanal</strong> darauf, und den Kanal an einen Konsumenten <strong>binden</strong>.
                    <x-slot name="action">
                        <x-nx-button variant="primary" size="sm" :href="route('team-connectors.connections.index')">
                            @svg('heroicon-o-link', 'w-4 h-4') Erste Verbindung anlegen
                        </x-nx-button>
                    </x-slot>
                </x-nx-empty>
            </x-nx-card>
        @else
            <x-nx-stat-grid :cols="4">
                <x-nx-stat label="Verbindungen" :value="$stats['connections']" icon="heroicon-o-link"
                           :href="route('team-connectors.connections.index')" />
                <x-nx-stat label="Aktive Kanäle" :value="$stats['channels']" icon="heroicon-o-signal"
                           accent="var(--nx-success)" :href="route('team-connectors.channels.index')" />
                <x-nx-stat label="Eingehend" :value="$stats['inbound']" icon="heroicon-o-arrow-down-tray" />
                <x-nx-stat label="Ausgehend" :value="$stats['outbound']" icon="heroicon-o-arrow-up-tray" />
            </x-nx-stat-grid>

            <x-nx-section icon="heroicon-o-signal" title="Kanäle" :hint="$channels->count()"
                          description="Team-besessene Kanäle mit Absender und Bindung an einen Konsumenten.">
                <x-slot name="action">
                    <x-nx-button variant="ghost" size="sm" :href="route('team-connectors.channels.index')">Alle</x-nx-button>
                </x-slot>

                @if($channels->isEmpty())
                    <x-nx-card>
                        <x-nx-empty icon="heroicon-o-signal">
                            Verbindung steht — jetzt den ersten Kanal anlegen.
                            <x-slot name="action">
                                <x-nx-button variant="secondary" size="sm" :href="route('team-connectors.channels.index')">
                                    Kanal anlegen
                                </x-nx-button>
                            </x-slot>
                        </x-nx-empty>
                    </x-nx-card>
                @else
                    <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                        @foreach($channels as $channel)
                            <x-nx-list-item
                                :icon="$channel->type === 'whatsapp' ? 'heroicon-o-chat-bubble-left-right' : 'heroicon-o-envelope'"
                                :title="$channel->name"
                                :subtitle="$channel->sender_identifier ?: '—'"
                                :href="route('team-connectors.channels.index')">
                                <x-slot name="trailing">
                                    @foreach($channel->bindings as $binding)
                                        <x-nx-badge variant="info" dot>{{ $binding->consumer_key }}</x-nx-badge>
                                    @endforeach
                                    @if($channel->is_active)
                                        <x-nx-badge variant="success" dot>aktiv</x-nx-badge>
                                    @else
                                        <x-nx-badge variant="neutral" dot>inaktiv</x-nx-badge>
                                    @endif
                                </x-slot>
                            </x-nx-list-item>
                        @endforeach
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
                                :icon="$message->direction === 'inbound' ? 'heroicon-o-arrow-down-tray' : 'heroicon-o-arrow-up-tray'"
                                :title="$message->subject ?: ($message->body ? \Illuminate\Support\Str::limit(strip_tags($message->body), 60) : '(ohne Betreff)')"
                                :subtitle="$message->direction === 'inbound' ? ('von ' . ($message->from_identifier ?? '—')) : ('an ' . ($message->to_identifier ?? '—'))"
                                :meta="optional($message->sent_at ?? $message->received_at)->diffForHumans()" />
                        @endforeach
                    </x-nx-card>
                @endif
            </x-nx-section>
        @endif
    </x-ui-page-container>
</x-ui-page>
