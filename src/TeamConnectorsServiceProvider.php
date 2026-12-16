<?php

/**
 * Team Connectors Service Provider
 * 
 * Dieser Service Provider ist das Herzstück jedes Platform-Moduls.
 * 
 * WICHTIG FÜR LLMs:
 * - Dieser Service Provider folgt dem exakten Muster von HCM und Planner
 * - Alle wichtigen Schritte sind kommentiert
 * - Config wird in register() geladen (Laravel Best Practice)
 * - Modul-Registrierung erfolgt in boot()
 * 
 * ANPASSUNGEN FÜR NEUES MODUL:
 * 1. Ersetze "TeamConnectors" durch deinen Modul-Namen (PascalCase)
 * 2. Ersetze "team-connectors" durch deinen Modul-Namen (kebab-case)
 * 3. Passe Namespaces an
 * 4. Füge Commands/Tools hinzu falls nötig
 * 
 * @see Platform\Core\PlatformCore für Modul-Registrierung
 * @see Platform\Core\Routing\ModuleRouter für Route-Registrierung
 */

namespace Platform\TeamConnectors;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Platform\Core\PlatformCore;
use Platform\Core\Routing\ModuleRouter;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class TeamConnectorsServiceProvider extends ServiceProvider
{
    /**
     * Register Services
     * 
     * Wird VOR boot() aufgerufen.
     * Hier sollten nur leichte Registrierungen erfolgen.
     * 
     * LARAVEL BEST PRACTICE:
     * - Config sollte hier geladen werden (mergeConfigFrom)
     * - Commands können hier registriert werden
     */
    public function register(): void
    {
        /**
         * Config laden
         * 
         * mergeConfigFrom lädt die Config aus dem Package-Verzeichnis
         * und merged sie mit der Config aus config/ (falls vorhanden).
         * 
         * WICHTIG: Muss in register() sein, nicht in boot()!
         */
        $this->mergeConfigFrom(__DIR__.'/../config/team-connectors.php', 'team-connectors');

        /**
         * Registries als Singletons binden
         *
         * Die Seams, über die sich Provider und Konsumenten einhängen.
         * Ersetzen die frühere shared/comms-Schicht — team-connectors
         * besitzt sie jetzt selbst.
         */
        $this->app->singleton(\Platform\TeamConnectors\Registry\ChannelProviderRegistry::class);
        $this->app->singleton(\Platform\TeamConnectors\Registry\ContextPresenterRegistry::class);
        $this->app->singleton(\Platform\TeamConnectors\Registry\InboundEnricherRegistry::class);
        $this->app->singleton(\Platform\TeamConnectors\Registry\InboundConsumerRegistry::class);
        $this->app->singleton(\Platform\TeamConnectors\Services\OutboundChannelRegistry::class);

        /**
         * Commands registrieren (optional)
         * 
         * Falls dein Modul Artisan Commands hat:
         * 
         * if ($this->app->runningInConsole()) {
         *     $this->commands([
         *         \Platform\TeamConnectors\Console\Commands\YourCommand::class,
         *     ]);
         * }
         */
    }

    /**
     * Boot Services
     * 
     * Wird NACH register() aufgerufen.
     * Hier erfolgt die eigentliche Modul-Registrierung.
     * 
     * REIHENFOLGE IST WICHTIG:
     * 1. Config prüfen (bereits in register() geladen)
     * 2. Modul bei PlatformCore registrieren
     * 3. Routes laden (nur wenn Modul registriert)
     * 4. Migrationen, Views, Livewire registrieren
     */
    public function boot(): void
    {
        /**
         * SCHRITT 1: Modul-Registrierung prüfen
         * 
         * Prüft ob:
         * - Config vorhanden ist
         * - modules-Tabelle existiert (für Datenbank-Registrierung)
         * 
         * Nur wenn beide Bedingungen erfüllt, wird das Modul registriert.
         */
        if (
            config()->has('team-connectors.routing') &&
            config()->has('team-connectors.navigation') &&
            PlatformCore::modulesTableExists()
        ) {
            /**
             * Modul bei PlatformCore registrieren
             * 
             * Dies registriert das Modul in:
             * - Der Modul-Registry (für Navigation, Sidebar)
             * - Der Datenbank (modules-Tabelle)
             * 
             * Die Config wird automatisch aus config/team-connectors.php geladen.
             */
            PlatformCore::registerModule([
                'key'        => 'team-connectors', // Eindeutiger Schlüssel
                'title'      => 'Team Connectors', // Anzeige-Name
                'group'      => 'dev',
                'routing'    => config('team-connectors.routing'),
                'guard'      => config('team-connectors.guard'),
                'navigation' => config('team-connectors.navigation'),
                'sidebar'    => config('team-connectors.sidebar'),
            ]);
        }

        /**
         * SCHRITT 2: Routes laden
         * 
         * Routes werden nur geladen, wenn das Modul erfolgreich registriert wurde.
         * 
         * ModuleRouter::group() erstellt automatisch:
         * - Route-Prefix (aus Config)
         * - Middleware (web, auth, etc.)
         * - Domain-Handling (für Subdomain-Modus)
         */
        if (PlatformCore::getModule('team-connectors')) {
            /**
             * Web-Routes (authentifiziert)
             * 
             * Standard: requireAuth = true
             * Für öffentliche Routes: requireAuth = false
             */
            ModuleRouter::group('team-connectors', function () {
                $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
            });

            /**
             * API-Routes (optional)
             *
             * Falls dein Modul API-Endpoints hat:
             *
             * ModuleRouter::apiGroup('team-connectors', function () {
             *     $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
             * });
             */
        }

        /**
         * Webhook-Routes (immer verfügbar, unauthentifiziert, CSRF-frei)
         *
         * Provider senden direkt; daher unabhängig von der Modul-Aktivierung
         * und ohne Auth/CSRF. Eigener Prefix /team-connectors/webhooks —
         * kollisionsfrei zu den CRM-Comms-Webhooks.
         */
        \Illuminate\Support\Facades\Route::prefix('team-connectors/webhooks')
            ->middleware(['web'])
            ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
            ->group(function () {
                require __DIR__ . '/../routes/webhooks.php';
            });

        /**
         * SCHRITT 3: Migrationen laden
         * 
         * Lädt alle Migrationen aus database/migrations/
         * Wird automatisch bei `php artisan migrate` ausgeführt.
         */
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        /**
         * SCHRITT 4: Config veröffentlichen
         * 
         * Ermöglicht es, die Config in config/team-connectors.php zu überschreiben.
         * 
         * Publizieren mit:
         * php artisan vendor:publish --tag=config --provider="Platform\TeamConnectors\TeamConnectorsServiceProvider"
         * 
         * WICHTIG: mergeConfigFrom funktioniert auch OHNE Publizierung!
         */
        $this->publishes([
            __DIR__.'/../config/team-connectors.php' => config_path('team-connectors.php'),
        ], 'config');

        /**
         * SCHRITT 5: Views laden
         * 
         * Registriert Views unter dem Namespace 'team-connectors'
         * 
         * Verwendung in Views:
         * @return view('team-connectors::livewire.dashboard')
         */
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'team-connectors');
        
        /**
         * SCHRITT 6: Livewire Components registrieren
         * 
         * Registriert alle Livewire-Komponenten automatisch.
         * 
         * Pattern:
         * - Datei: src/Livewire/Dashboard.php
         * - Alias: team-connectors.dashboard
         * 
         * Verwendung:
         * <livewire:team-connectors.dashboard />
         */
        $this->registerLivewireComponents();

        /**
         * SCHRITT 7: Sende-Services (Outbound-Provider) registrieren
         *
         * Hängt die Provider in die OutboundChannelRegistry. Weitere Provider
         * (SMS …) kommen hier dazu.
         */
        $this->registerOutboundServices();

        /**
         * SCHRITT 8: Eingebaute Inbound-Enricher registrieren
         */
        $this->registerInboundEnrichers();

        /**
         * SCHRITT 9: LLM-Tools registrieren
         */
        $this->registerTools();
    }

    /**
     * Registriert die eingebauten, generischen Inbound-Enricher.
     */
    protected function registerInboundEnrichers(): void
    {
        $this->app->make(\Platform\TeamConnectors\Registry\InboundEnricherRegistry::class)
            ->add(\Platform\TeamConnectors\Inbound\Enrichers\ContactResolverEnricher::class, 100);
    }

    /**
     * Registriert die ausgehenden Provider-Services in der OutboundChannelRegistry.
     */
    protected function registerOutboundServices(): void
    {
        $registry = $this->app->make(\Platform\TeamConnectors\Services\OutboundChannelRegistry::class);
        $registry->register('postmark', \Platform\TeamConnectors\Services\Postmark\PostmarkChannelService::class);
        $registry->register('whatsapp', \Platform\TeamConnectors\Services\Whatsapp\WhatsAppChannelService::class);
    }

    /**
     * Registriert die team-connectors-Tools in der Core-ToolRegistry.
     */
    protected function registerTools(): void
    {
        try {
            $registry = resolve(\Platform\Core\Tools\ToolRegistry::class);

            $registry->register(new \Platform\TeamConnectors\Tools\ListConnectionsTool());
            $registry->register(new \Platform\TeamConnectors\Tools\ListChannelsTool());
            $registry->register(new \Platform\TeamConnectors\Tools\SendMessageTool());
            $registry->register(new \Platform\TeamConnectors\Tools\ListMessagesTool());
        } catch (\Throwable $e) {
            \Log::warning('TeamConnectors: Tool-Registrierung fehlgeschlagen', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Registriert alle Livewire-Komponenten automatisch
     * 
     * Scant das src/Livewire/ Verzeichnis rekursiv und registriert
     * alle PHP-Dateien als Livewire-Komponenten.
     * 
     * NAMING CONVENTION:
     * - Datei: src/Livewire/Dashboard.php
     * - Namespace: Platform\TeamConnectors\Livewire\Dashboard
     * - Alias: team-connectors.dashboard
     * 
     * - Datei: src/Livewire/Entity/Index.php
     * - Namespace: Platform\TeamConnectors\Livewire\Entity\Index
     * - Alias: team-connectors.entity.index
     * 
     * @return void
     */
    protected function registerLivewireComponents(): void
    {
        $basePath = __DIR__ . '/Livewire';
        $baseNamespace = 'Platform\\TeamConnectors\\Livewire';
        $prefix = 'team-connectors';

        // Prüfe ob Verzeichnis existiert
        if (!is_dir($basePath)) {
            return;
        }

        // Rekursiv alle PHP-Dateien durchsuchen
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($basePath)
        );

        foreach ($iterator as $file) {
            // Nur PHP-Dateien verarbeiten
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            // Relativen Pfad extrahieren
            $relativePath = str_replace($basePath . DIRECTORY_SEPARATOR, '', $file->getPathname());
            
            // Klassenpfad generieren (z.B. Entity\Index -> Entity\Index)
            $classPath = str_replace(['/', '.php'], ['\\', ''], $relativePath);
            $class = $baseNamespace . '\\' . $classPath;

            // Prüfe ob Klasse existiert
            if (!class_exists($class)) {
                continue;
            }

            // Alias generieren (z.B. Entity\Index -> entity.index)
            $aliasPath = str_replace(['\\', '/'], '.', Str::kebab(str_replace('.php', '', $relativePath)));
            $alias = $prefix . '.' . $aliasPath;

            // Livewire-Komponente registrieren
            Livewire::component($alias, $class);
        }
    }
}
