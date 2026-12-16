{{--
    Team Connectors — Verbindungen (nx)
    Provider-Zugänge des Teams. Credentials verschlüsselt. Keine inneren Sidebars.
--}}

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Team Connectors" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Team Connectors', 'icon' => 'cube', 'route' => route('team-connectors.dashboard')],
            ['label' => 'Verbindungen'],
        ]">
            <x-nx-button variant="primary" size="sm" wire:click="$set('showCreate', true)">
                @svg('heroicon-o-plus', 'w-4 h-4')
                <span>Verbindung</span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        <x-nx-section icon="heroicon-o-link" title="Verbindungen" :hint="$connections->count()"
                      description="Team-besessene Zugänge zu Postmark (E-Mail) und WhatsApp. Credentials werden verschlüsselt gespeichert und nie wieder angezeigt.">
            @if($connections->isEmpty())
                <x-nx-card>
                    <x-nx-empty icon="heroicon-o-link">
                        Noch keine Verbindung. Eine Verbindung ist der Zugang zu einem Provider —
                        darauf liegen später die Kanäle.
                        <x-slot name="action">
                            <x-nx-button variant="primary" size="sm" wire:click="$set('showCreate', true)">
                                @svg('heroicon-o-plus', 'w-4 h-4') Verbindung anlegen
                            </x-nx-button>
                        </x-slot>
                    </x-nx-empty>
                </x-nx-card>
            @else
                <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                    @foreach($connections as $connection)
                        <x-nx-list-item class="group"
                            :icon="$connection->provider === 'whatsapp' ? 'heroicon-o-chat-bubble-left-right' : 'heroicon-o-envelope'"
                            :title="$connection->name"
                            :subtitle="ucfirst($connection->provider)"
                            :meta="$connection->channels_count . ' ' . ($connection->channels_count === 1 ? 'Kanal' : 'Kanäle')">
                            <x-slot name="trailing">
                                @if($connection->status === 'active')
                                    <x-nx-badge variant="success" dot>aktiv</x-nx-badge>
                                @elseif($connection->status === 'error')
                                    <x-nx-badge variant="danger" dot>Fehler</x-nx-badge>
                                @else
                                    <x-nx-badge variant="neutral" dot>Entwurf</x-nx-badge>
                                @endif
                                <span class="opacity-0 transition-opacity group-hover:opacity-100">
                                    <x-nx-button variant="ghost" size="sm"
                                        wire:click="delete({{ $connection->id }})"
                                        wire:confirm="Verbindung „{{ $connection->name }}“ wirklich löschen? Zugehörige Kanäle werden mitgelöscht.">
                                        @svg('heroicon-o-trash', 'w-4 h-4')
                                    </x-nx-button>
                                </span>
                            </x-slot>
                        </x-nx-list-item>
                    @endforeach
                </x-nx-card>
            @endif
        </x-nx-section>

        <x-nx-modal wire:model="showCreate" size="md">
            <x-slot name="header">Verbindung anlegen</x-slot>
            <div class="space-y-4">
                <x-nx-input-text name="name" label="Name" wire:model="name" required
                    placeholder="z. B. Support-Postfach" hint="Nur zur Wiedererkennung" />

                <x-nx-input-select name="provider" label="Provider" wire:model.live="provider"
                    :options="[
                        ['value' => 'postmark', 'label' => 'Postmark — E-Mail'],
                        ['value' => 'whatsapp', 'label' => 'WhatsApp — Meta Cloud API'],
                    ]" />

                @if($provider === 'postmark')
                    <x-nx-input-text name="serverToken" label="Server-Token" type="password" wire:model="serverToken" required
                        hint="Postmark → Server → API Tokens" />
                @elseif($provider === 'whatsapp')
                    <x-nx-input-text name="phoneNumberId" label="Phone Number ID" wire:model="phoneNumberId" required
                        hint="Meta → WhatsApp → API Setup" />
                    <x-nx-input-text name="accessToken" label="Access-Token" type="password" wire:model="accessToken" required />
                @endif

                <x-nx-callout variant="neutral" icon="heroicon-o-lock-closed">
                    Credentials werden verschlüsselt gespeichert und nicht wieder angezeigt.
                </x-nx-callout>
            </div>
            <x-slot name="footer">
                <div class="flex justify-end gap-3">
                    <x-nx-button variant="ghost" wire:click="$set('showCreate', false)">Abbrechen</x-nx-button>
                    <x-nx-button variant="primary" wire:click="create">Speichern</x-nx-button>
                </div>
            </x-slot>
        </x-nx-modal>
    </x-ui-page-container>
</x-ui-page>
