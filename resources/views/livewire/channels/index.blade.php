{{--
    Team Connectors — Kanäle (nx-Design-System)
    Kanäle anlegen/aktivieren/löschen und generisch an Konsumenten binden.
--}}

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Team Connectors" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Team Connectors', 'icon' => 'cube', 'route' => route('team-connectors.dashboard')],
            ['label' => 'Kanäle'],
        ]">
            <x-nx-button variant="primary" size="sm" wire:click="$set('showCreate', true)">
                @svg('heroicon-o-plus', 'w-4 h-4')
                <span>Kanal</span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        <x-nx-section icon="heroicon-o-signal" title="Kanäle" :hint="$channels->count()"
                      description="Team-besessene Kanäle auf einer Verbindung. Jeder Kanal kann an einen Konsumenten gebunden werden (Inbound-Trigger).">
            @if($channels->isEmpty())
                <x-nx-card>
                    <x-nx-empty icon="heroicon-o-signal">
                        Noch keine Kanäle. Lege zuerst eine Verbindung an, dann hier einen Kanal.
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
                            <x-nx-table-header-cell>Bindungen</x-nx-table-header-cell>
                            <x-nx-table-header-cell>Status</x-nx-table-header-cell>
                            <x-nx-table-header-cell align="right">Aktion</x-nx-table-header-cell>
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
                                    <x-nx-table-cell align="right">
                                        <div class="flex items-center justify-end gap-1">
                                            <x-nx-button variant="ghost" size="sm" wire:click="openBindings({{ $channel->id }})">
                                                @svg('heroicon-o-link', 'w-4 h-4')
                                            </x-nx-button>
                                            <x-nx-button variant="ghost" size="sm" wire:click="toggleActive({{ $channel->id }})">
                                                @svg('heroicon-o-power', 'w-4 h-4')
                                            </x-nx-button>
                                            <x-nx-button variant="ghost" size="sm"
                                                wire:click="deleteChannel({{ $channel->id }})"
                                                wire:confirm="Kanal „{{ $channel->name }}“ wirklich löschen?">
                                                @svg('heroicon-o-trash', 'w-4 h-4')
                                            </x-nx-button>
                                        </div>
                                    </x-nx-table-cell>
                                </x-nx-table-row>
                            @endforeach
                        </x-nx-table-body>
                    </x-nx-table>
                </x-nx-card>
            @endif
        </x-nx-section>

        {{-- Kanal anlegen --}}
        <x-nx-modal wire:model="showCreate" size="md">
            <x-slot name="header">Kanal anlegen</x-slot>
            <div class="space-y-4">
                @if(empty($connectionOptions))
                    <x-nx-callout variant="warning" icon="heroicon-o-exclamation-triangle" title="Keine Verbindung">
                        Lege zuerst eine Provider-Verbindung an.
                    </x-nx-callout>
                @else
                    <x-nx-input-select name="providerConnectionId" label="Verbindung" wire:model="providerConnectionId"
                        :options="$connectionOptions" nullable nullLabel="– wählen –" />
                    <x-nx-input-text name="channelName" label="Name" wire:model="channelName" required />
                    <x-nx-input-text name="senderIdentifier" label="Absender (E-Mail / phone_number_id)" wire:model="senderIdentifier" required />
                @endif
            </div>
            <x-slot name="footer">
                <div class="flex justify-end gap-3">
                    <x-nx-button variant="ghost" wire:click="$set('showCreate', false)">Abbrechen</x-nx-button>
                    <x-nx-button variant="primary" wire:click="createChannel" @if(empty($connectionOptions)) disabled @endif>Speichern</x-nx-button>
                </div>
            </x-slot>
        </x-nx-modal>

        {{-- Bindungen verwalten --}}
        <x-nx-modal wire:model="showBindings" size="md">
            <x-slot name="header">Bindungen{{ $bindingChannel ? ' — ' . $bindingChannel->name : '' }}</x-slot>
            @if($bindingChannel)
                <div class="space-y-5">
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-[color:var(--nx-faint)] mb-2">Aktuelle Bindungen</h4>
                        @forelse($bindingChannel->bindings as $binding)
                            <div class="flex items-center justify-between py-1.5 text-sm">
                                <span class="text-[color:var(--nx-text)]">
                                    {{ $binding->consumer_key }}
                                    @if($binding->context_type)
                                        <span class="text-[color:var(--nx-faint)]">· {{ $binding->context_type }}{{ $binding->context_id ? ' #' . $binding->context_id : '' }}</span>
                                    @endif
                                </span>
                                <x-nx-button variant="ghost" size="sm" wire:click="removeBinding({{ $binding->id }})">
                                    @svg('heroicon-o-trash', 'w-4 h-4')
                                </x-nx-button>
                            </div>
                        @empty
                            <div class="text-sm text-[color:var(--nx-muted)]">Noch keine Bindung.</div>
                        @endforelse
                    </div>

                    <div class="space-y-3 border-t border-[color:var(--nx-line)] pt-4">
                        <x-nx-input-text name="consumerKey" label="Consumer-Key" wire:model="consumerKey" required
                            hint="{{ !empty($consumerKeys) ? 'Registriert: ' . implode(', ', $consumerKeys) : 'noch keine registriert' }}" />
                        <x-nx-input-text name="contextType" label="Kontext-Typ (optional)" wire:model="contextType" placeholder="z. B. helpdesk_ticket" />
                        <x-nx-input-text name="contextId" label="Kontext-ID (optional)" type="number" wire:model="contextId" />
                        <x-nx-button variant="secondary" size="sm" wire:click="addBinding">Bindung hinzufügen</x-nx-button>
                    </div>
                </div>
            @endif
            <x-slot name="footer">
                <div class="flex justify-end gap-3">
                    <x-nx-button variant="ghost" wire:click="closeBindings">Schließen</x-nx-button>
                </div>
            </x-slot>
        </x-nx-modal>
    </x-ui-page-container>
</x-ui-page>
