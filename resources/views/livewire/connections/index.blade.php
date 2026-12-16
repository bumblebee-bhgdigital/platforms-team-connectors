{{--
    Team Connectors — Verbindungen (nx-Design-System)
    Provider-Verbindungen des Teams anlegen/löschen. Credentials verschlüsselt.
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
        <x-nx-section icon="heroicon-o-link" title="Provider-Verbindungen" :hint="$connections->count()"
                      description="Team-besessene Zugänge zu Postmark und WhatsApp. Credentials werden verschlüsselt gespeichert.">
            @if($connections->isEmpty())
                <x-nx-card>
                    <x-nx-empty icon="heroicon-o-link">
                        Noch keine Verbindungen.
                        <x-slot name="action">
                            <x-nx-button variant="secondary" size="sm" wire:click="$set('showCreate', true)">
                                Verbindung anlegen
                            </x-nx-button>
                        </x-slot>
                    </x-nx-empty>
                </x-nx-card>
            @else
                <x-nx-card flush>
                    <x-nx-table>
                        <x-nx-table-header>
                            <x-nx-table-header-cell>Name</x-nx-table-header-cell>
                            <x-nx-table-header-cell>Provider</x-nx-table-header-cell>
                            <x-nx-table-header-cell>Kanäle</x-nx-table-header-cell>
                            <x-nx-table-header-cell>Status</x-nx-table-header-cell>
                            <x-nx-table-header-cell align="right">Aktion</x-nx-table-header-cell>
                        </x-nx-table-header>
                        <x-nx-table-body>
                            @foreach($connections as $connection)
                                <x-nx-table-row>
                                    <x-nx-table-cell>{{ $connection->name }}</x-nx-table-cell>
                                    <x-nx-table-cell>{{ $connection->provider }}</x-nx-table-cell>
                                    <x-nx-table-cell>{{ $connection->channels_count }}</x-nx-table-cell>
                                    <x-nx-table-cell><x-nx-badge variant="neutral" dot>{{ $connection->status }}</x-nx-badge></x-nx-table-cell>
                                    <x-nx-table-cell align="right">
                                        <x-nx-button variant="ghost" size="sm"
                                            wire:click="delete({{ $connection->id }})"
                                            wire:confirm="Verbindung „{{ $connection->name }}“ wirklich löschen?">
                                            @svg('heroicon-o-trash', 'w-4 h-4')
                                        </x-nx-button>
                                    </x-nx-table-cell>
                                </x-nx-table-row>
                            @endforeach
                        </x-nx-table-body>
                    </x-nx-table>
                </x-nx-card>
            @endif
        </x-nx-section>

        <x-nx-modal wire:model="showCreate" size="md">
            <x-slot name="header">Verbindung anlegen</x-slot>
            <div class="space-y-4">
                <x-nx-input-text name="name" label="Name" wire:model="name" required />

                <x-nx-input-select name="provider" label="Provider" wire:model.live="provider"
                    :options="[
                        ['value' => 'postmark', 'label' => 'Postmark (E-Mail)'],
                        ['value' => 'whatsapp', 'label' => 'WhatsApp (Meta Cloud API)'],
                    ]" />

                @if($provider === 'postmark')
                    <x-nx-input-text name="serverToken" label="Server-Token" type="password" wire:model="serverToken" required />
                @elseif($provider === 'whatsapp')
                    <x-nx-input-text name="phoneNumberId" label="Phone Number ID" wire:model="phoneNumberId" required />
                    <x-nx-input-text name="accessToken" label="Access-Token" type="password" wire:model="accessToken" required />
                @endif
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
