{{--
    Team Connectors — Verbindungen (nx)
    Provider-Zugänge des Teams: anlegen, testen (mit Postmark-Domain-Sync), löschen.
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
        @if($testMessage)
            <x-nx-callout :variant="$testVariant" :icon="$testVariant === 'success' ? 'heroicon-o-check-circle' : 'heroicon-o-x-circle'">
                {{ $testMessage }}
            </x-nx-callout>
        @endif

        <x-nx-section icon="heroicon-o-link" title="Verbindungen" :hint="$connections->count()"
                      description="Team-besessene Zugänge zu Postmark (E-Mail) und WhatsApp. Credentials verschlüsselt. „Testen“ prüft live und synct bei Postmark die Sende-Domains.">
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
                            :subtitle="ucfirst($connection->provider) . ($connection->provider === 'postmark' ? ' · ' . $connection->domains_count . ' Domain(s)' : '')"
                            :meta="$connection->channels_count . ' ' . ($connection->channels_count === 1 ? 'Kanal' : 'Kanäle')">
                            <x-slot name="trailing">
                                @if($connection->status === 'active')
                                    <x-nx-badge variant="success" dot>aktiv</x-nx-badge>
                                @elseif($connection->status === 'error')
                                    <x-nx-badge variant="danger" dot>Fehler</x-nx-badge>
                                @else
                                    <x-nx-badge variant="neutral" dot>ungeprüft</x-nx-badge>
                                @endif

                                <span class="flex items-center gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                                    <x-nx-button variant="ghost" size="sm" wire:click="openEdit({{ $connection->id }})" title="Bearbeiten">
                                        @svg('heroicon-o-pencil-square', 'w-4 h-4')
                                    </x-nx-button>
                                    <x-nx-button variant="ghost" size="sm" wire:click="test({{ $connection->id }})"
                                        wire:loading.attr="disabled" wire:target="test" title="Verbindung testen">
                                        @svg('heroicon-o-bolt', 'w-4 h-4')
                                    </x-nx-button>
                                    @if($connection->provider === 'postmark')
                                        <x-nx-button variant="ghost" size="sm" wire:click="openDomains({{ $connection->id }})" title="Domains">
                                            @svg('heroicon-o-globe-alt', 'w-4 h-4')
                                        </x-nx-button>
                                    @endif
                                    <x-nx-button variant="ghost" size="sm"
                                        wire:click="delete({{ $connection->id }})"
                                        wire:confirm="Verbindung „{{ $connection->name }}“ wirklich löschen? Zugehörige Kanäle werden mitgelöscht." title="Löschen">
                                        @svg('heroicon-o-trash', 'w-4 h-4')
                                    </x-nx-button>
                                </span>
                            </x-slot>
                        </x-nx-list-item>
                    @endforeach
                </x-nx-card>
            @endif
        </x-nx-section>

        {{-- Verbindung anlegen --}}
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
                        hint="Postmark → Server → API Tokens (für Versand)" />
                    <x-nx-input-text name="accountToken" label="Account-Token (optional)" type="password" wire:model="accountToken"
                        hint="Postmark → Account → API Tokens — nur für den Domain-Sync" />
                @elseif($provider === 'whatsapp')
                    <x-nx-input-text name="phoneNumberId" label="Phone Number ID" wire:model="phoneNumberId" required
                        hint="Meta → WhatsApp → API Setup" />
                    <x-nx-input-text name="accessToken" label="Access-Token" type="password" wire:model="accessToken" required />
                @endif

                <x-nx-callout variant="neutral" icon="heroicon-o-lock-closed">
                    Credentials werden verschlüsselt gespeichert und nicht wieder angezeigt. Nach dem
                    Anlegen die Verbindung einmal <strong>testen</strong>.
                </x-nx-callout>
            </div>
            <x-slot name="footer">
                <div class="flex justify-end gap-3">
                    <x-nx-button variant="ghost" wire:click="$set('showCreate', false)">Abbrechen</x-nx-button>
                    <x-nx-button variant="primary" wire:click="create">Speichern</x-nx-button>
                </div>
            </x-slot>
        </x-nx-modal>

        {{-- Domains --}}
        <x-nx-modal wire:model="showDomains" size="md">
            <x-slot name="header">Domains{{ $domainsConnection ? ' — ' . $domainsConnection->name : '' }}</x-slot>
            @if($domainsConnection)
                <div class="space-y-4">
                    <p class="text-sm text-[color:var(--nx-muted)]">
                        Verifizierte Sende-Domains dieser Verbindung. Ein E-Mail-Kanal darf nur von
                        einer verifizierten Domain senden. Domains werden beim Testen aus Postmark
                        synchronisiert (Account-Token nötig).
                    </p>

                    @if($domainsConnection->domains->isNotEmpty())
                        <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                            @foreach($domainsConnection->domains as $domain)
                                <x-nx-list-item icon="heroicon-o-globe-alt"
                                    :title="$domain->domain"
                                    :subtitle="$domain->purpose">
                                    <x-slot name="trailing">
                                        @if($domain->is_verified)
                                            <x-nx-badge variant="success" dot>verifiziert</x-nx-badge>
                                        @else
                                            <x-nx-badge variant="warning" dot>unverifiziert</x-nx-badge>
                                        @endif
                                    </x-slot>
                                </x-nx-list-item>
                            @endforeach
                        </x-nx-card>
                    @else
                        <x-nx-callout variant="neutral" icon="heroicon-o-globe-alt">
                            Noch keine Domains. Verbindung testen (mit Account-Token), um sie aus
                            Postmark zu synchronisieren.
                        </x-nx-callout>
                    @endif
                </div>
            @endif
            <x-slot name="footer">
                <div class="flex justify-end gap-3">
                    <x-nx-button variant="ghost" wire:click="closeDomains">Schließen</x-nx-button>
                </div>
            </x-slot>
        </x-nx-modal>

        {{-- Verbindung bearbeiten --}}
        <x-nx-modal wire:model="showEdit" size="md">
            <x-slot name="header">Verbindung bearbeiten</x-slot>
            <div class="space-y-4">
                <x-nx-input-text name="editName" label="Name" wire:model="editName" required />

                @if($editProvider === 'postmark')
                    <x-nx-input-text name="editServerToken" label="Server-Token" type="password" wire:model="editServerToken"
                        hint="Leer lassen = unverändert. Neu setzen, um z. B. auf einen anderen Postmark-Server zu wechseln." />
                    <x-nx-input-text name="editAccountToken" label="Account-Token" type="password" wire:model="editAccountToken"
                        hint="Leer lassen = unverändert. Nur für den Domain-Sync." />
                @elseif($editProvider === 'whatsapp')
                    <x-nx-input-text name="editPhoneNumberId" label="Phone Number ID" wire:model="editPhoneNumberId"
                        hint="Leer lassen = unverändert." />
                    <x-nx-input-text name="editAccessToken" label="Access-Token" type="password" wire:model="editAccessToken"
                        hint="Leer lassen = unverändert." />
                @endif

                <x-nx-callout variant="neutral" icon="heroicon-o-lock-closed">
                    Zugangsdaten werden nie angezeigt. Nur ausgefüllte Felder werden ersetzt;
                    ein geändertes Token setzt den Prüfstatus zurück (danach bitte testen).
                </x-nx-callout>
            </div>
            <x-slot name="footer">
                <div class="flex justify-end gap-3">
                    <x-nx-button variant="ghost" wire:click="closeEdit">Abbrechen</x-nx-button>
                    <x-nx-button variant="primary" wire:click="saveEdit">Speichern</x-nx-button>
                </div>
            </x-slot>
        </x-nx-modal>
    </x-ui-page-container>
</x-ui-page>
