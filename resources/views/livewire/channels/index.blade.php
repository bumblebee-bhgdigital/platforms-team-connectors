{{--
    Team Connectors — Kanäle (nx)
    Kanäle auf Verbindungen, an Konsumenten gebunden. Keine inneren Sidebars.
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
            <x-nx-button variant="primary" size="sm" wire:click="$set('showCreate', true)" :disabled="empty($connectionOptions)">
                @svg('heroicon-o-plus', 'w-4 h-4')
                <span>Kanal</span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        <x-nx-section icon="heroicon-o-signal" title="Kanäle" :hint="$channels->count()"
                      description="Ein Kanal liegt auf einer Verbindung und trägt einen Absender. Binde ihn an einen Konsumenten, damit eingehende Nachrichten dort landen.">
            @if($channels->isEmpty())
                <x-nx-card>
                    @if(empty($connectionOptions))
                        <x-nx-empty icon="heroicon-o-link">
                            Zuerst eine Verbindung — ein Kanal braucht einen Provider-Zugang.
                            <x-slot name="action">
                                <x-nx-button variant="primary" size="sm" :href="route('team-connectors.connections.index')">
                                    Zu den Verbindungen
                                </x-nx-button>
                            </x-slot>
                        </x-nx-empty>
                    @else
                        <x-nx-empty icon="heroicon-o-signal">
                            Noch kein Kanal. Lege einen Kanal auf einer Verbindung an.
                            <x-slot name="action">
                                <x-nx-button variant="primary" size="sm" wire:click="$set('showCreate', true)">
                                    @svg('heroicon-o-plus', 'w-4 h-4') Kanal anlegen
                                </x-nx-button>
                            </x-slot>
                        </x-nx-empty>
                    @endif
                </x-nx-card>
            @else
                <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                    @foreach($channels as $channel)
                        <x-nx-list-item class="group"
                            :icon="$channel->type === 'whatsapp' ? 'heroicon-o-chat-bubble-left-right' : 'heroicon-o-envelope'"
                            :title="$channel->name"
                            :subtitle="$channel->sender_identifier ?: 'kein Absender'">
                            <x-slot name="trailing">
                                @forelse($channel->bindings as $binding)
                                    <x-nx-badge variant="info" dot>{{ $binding->consumer_key }}</x-nx-badge>
                                @empty
                                    <span class="text-xs text-[color:var(--nx-faint)]">ungebunden</span>
                                @endforelse

                                @if($channel->created_by_user_id === $currentUserId)
                                    @if($channel->shares->isNotEmpty())
                                        <x-nx-badge variant="neutral" dot>geteilt · {{ $channel->shares->count() }}</x-nx-badge>
                                    @endif
                                @else
                                    <x-nx-badge variant="neutral" dot>geteilt</x-nx-badge>
                                @endif

                                @if($channel->is_active)
                                    <x-nx-badge variant="success" dot>aktiv</x-nx-badge>
                                @else
                                    <x-nx-badge variant="neutral" dot>inaktiv</x-nx-badge>
                                @endif

                                @if($channel->created_by_user_id === $currentUserId)
                                    <span class="flex items-center gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                                        <x-nx-button variant="ghost" size="sm" wire:click="openEditChannel({{ $channel->id }})" title="Bearbeiten">
                                            @svg('heroicon-o-pencil-square', 'w-4 h-4')
                                        </x-nx-button>
                                        <x-nx-button variant="ghost" size="sm" wire:click="openShares({{ $channel->id }})" title="Teilen">
                                            @svg('heroicon-o-user-plus', 'w-4 h-4')
                                        </x-nx-button>
                                        <x-nx-button variant="ghost" size="sm" wire:click="openBindings({{ $channel->id }})" title="Bindungen">
                                            @svg('heroicon-o-link', 'w-4 h-4')
                                        </x-nx-button>
                                        <x-nx-button variant="ghost" size="sm" wire:click="toggleActive({{ $channel->id }})" title="Aktiv/Inaktiv">
                                            @svg('heroicon-o-power', 'w-4 h-4')
                                        </x-nx-button>
                                        <x-nx-button variant="ghost" size="sm"
                                            wire:click="deleteChannel({{ $channel->id }})"
                                            wire:confirm="Kanal „{{ $channel->name }}“ wirklich löschen?" title="Löschen">
                                            @svg('heroicon-o-trash', 'w-4 h-4')
                                        </x-nx-button>
                                    </span>
                                @endif
                            </x-slot>
                        </x-nx-list-item>
                    @endforeach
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
                        :options="$connectionOptions" nullable nullLabel="– wählen –"
                        hint="Typ und Provider ergeben sich aus der Verbindung" />
                    <x-nx-input-text name="channelName" label="Name" wire:model="channelName" required
                        placeholder="z. B. Support" />
                    <x-nx-input-text name="senderIdentifier" label="Absender" wire:model="senderIdentifier" required
                        placeholder="E-Mail-Adresse oder phone_number_id"
                        hint="E-Mail: Absenderadresse · WhatsApp: phone_number_id" />
                @endif
            </div>
            <x-slot name="footer">
                <div class="flex justify-end gap-3">
                    <x-nx-button variant="ghost" wire:click="$set('showCreate', false)">Abbrechen</x-nx-button>
                    <x-nx-button variant="primary" wire:click="createChannel" :disabled="empty($connectionOptions)">Speichern</x-nx-button>
                </div>
            </x-slot>
        </x-nx-modal>

        {{-- Bindungen verwalten --}}
        <x-nx-modal wire:model="showBindings" size="md">
            <x-slot name="header">Bindungen{{ $bindingChannel ? ' — ' . $bindingChannel->name : '' }}</x-slot>
            @if($bindingChannel)
                <div class="space-y-5">
                    <p class="text-sm text-[color:var(--nx-muted)]">
                        Eine Bindung leitet eingehende Nachrichten dieses Kanals an einen Konsumenten
                        (z. B. ein Helpdesk) weiter.
                    </p>

                    @if($bindingChannel->bindings->isNotEmpty())
                        <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                            @foreach($bindingChannel->bindings as $binding)
                                <x-nx-list-item class="group"
                                    icon="heroicon-o-link"
                                    :title="$binding->consumer_key"
                                    :subtitle="$binding->context_type ? ($binding->context_type . ($binding->context_id ? ' #' . $binding->context_id : '')) : 'ohne Kontext'">
                                    <x-slot name="trailing">
                                        <span class="opacity-0 transition-opacity group-hover:opacity-100">
                                            <x-nx-button variant="ghost" size="sm" wire:click="removeBinding({{ $binding->id }})">
                                                @svg('heroicon-o-trash', 'w-4 h-4')
                                            </x-nx-button>
                                        </span>
                                    </x-slot>
                                </x-nx-list-item>
                            @endforeach
                        </x-nx-card>
                    @else
                        <x-nx-callout variant="neutral" icon="heroicon-o-link">
                            Noch keine Bindung — der Kanal ist ungebunden.
                        </x-nx-callout>
                    @endif

                    <div class="space-y-3 border-t border-[color:var(--nx-line)] pt-4">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-[color:var(--nx-faint)]">Bindung hinzufügen</h4>
                        <x-nx-input-text name="consumerKey" label="Consumer-Key" wire:model="consumerKey" required
                            placeholder="z. B. helpdesk"
                            hint="{{ !empty($consumerKeys) ? 'Registriert: ' . implode(', ', $consumerKeys) : 'noch kein Konsument registriert' }}" />
                        <div class="grid grid-cols-2 gap-3">
                            <x-nx-input-text name="contextType" label="Kontext-Typ" wire:model="contextType" placeholder="helpdesk_board" />
                            <x-nx-input-number name="contextId" label="Kontext-ID" wire:model="contextId" />
                        </div>
                        <x-nx-button variant="secondary" size="sm" wire:click="addBinding">Hinzufügen</x-nx-button>
                    </div>
                </div>
            @endif
            <x-slot name="footer">
                <div class="flex justify-end gap-3">
                    <x-nx-button variant="ghost" wire:click="closeBindings">Schließen</x-nx-button>
                </div>
            </x-slot>
        </x-nx-modal>

        {{-- Teilen --}}
        <x-nx-modal wire:model="showShares" size="md">
            <x-slot name="header">Teilen{{ $shareChannel ? ' — ' . $shareChannel->name : '' }}</x-slot>
            @if($shareChannel)
                <div class="space-y-5">
                    <p class="text-sm text-[color:var(--nx-muted)]">
                        Standardmäßig ist ein Kanal privat. Gib ihn für einzelne Personen oder das
                        ganze Team frei — Freigegebene dürfen den Kanal nutzen, sehen aber keine
                        Zugangsdaten.
                    </p>

                    @if($shareChannel->shares->isNotEmpty())
                        <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                            @foreach($shareChannel->shares as $share)
                                <x-nx-list-item class="group"
                                    :icon="$share->user_id === null ? 'heroicon-o-user-group' : 'heroicon-o-user'"
                                    :title="$sharing->describe($share)"
                                    :subtitle="$share->user?->email">
                                    <x-slot name="trailing">
                                        <span class="opacity-0 transition-opacity group-hover:opacity-100">
                                            <x-nx-button variant="ghost" size="sm" wire:click="removeShare({{ $share->id }})" title="Entfernen">
                                                @svg('heroicon-o-trash', 'w-4 h-4')
                                            </x-nx-button>
                                        </span>
                                    </x-slot>
                                </x-nx-list-item>
                            @endforeach
                        </x-nx-card>
                    @else
                        <x-nx-callout variant="neutral" icon="heroicon-o-lock-closed">
                            Noch nicht geteilt — der Kanal ist privat (nur du).
                        </x-nx-callout>
                    @endif

                    <div class="space-y-3 border-t border-[color:var(--nx-line)] pt-4">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-[color:var(--nx-faint)]">Freigabe hinzufügen</h4>
                        <x-nx-input-select name="shareMode" label="Mit wem" wire:model.live="shareMode"
                            :options="[
                                ['value' => 'team', 'label' => 'Ganzes Team'],
                                ['value' => 'user', 'label' => 'Bestimmte Person'],
                            ]" />
                        @if($shareMode === 'user')
                            <x-nx-input-select name="shareUserId" label="Person" wire:model="shareUserId"
                                :options="$memberOptions" nullable nullLabel="– wählen –"
                                hint="{{ empty($memberOptions) ? 'Keine weiteren Team-Mitglieder' : '' }}" />
                        @endif
                        <x-nx-button variant="secondary" size="sm" wire:click="addShare">Freigeben</x-nx-button>
                    </div>
                </div>
            @endif
            <x-slot name="footer">
                <div class="flex justify-end gap-3">
                    <x-nx-button variant="ghost" wire:click="closeShares">Schließen</x-nx-button>
                </div>
            </x-slot>
        </x-nx-modal>

        {{-- Kanal bearbeiten --}}
        <x-nx-modal wire:model="showEditChannel" size="md">
            <x-slot name="header">Kanal bearbeiten</x-slot>
            <div class="space-y-4">
                <x-nx-input-text name="editChannelName" label="Name" wire:model="editChannelName" required />
                <x-nx-input-text name="editSenderIdentifier" label="Absender" wire:model="editSenderIdentifier" required
                    hint="E-Mail: Absenderadresse · WhatsApp: phone_number_id" />
            </div>
            <x-slot name="footer">
                <div class="flex justify-end gap-3">
                    <x-nx-button variant="ghost" wire:click="closeEditChannel">Abbrechen</x-nx-button>
                    <x-nx-button variant="primary" wire:click="saveChannelEdit">Speichern</x-nx-button>
                </div>
            </x-slot>
        </x-nx-modal>
    </x-ui-page-container>
</x-ui-page>
