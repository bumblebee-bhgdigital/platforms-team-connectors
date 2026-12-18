<?php

/**
 * Team Connectors Configuration
 * 
 * Diese Config-Datei definiert die Konfiguration für das Modul.
 * 
 * WICHTIG FÜR LLMs:
 * - Ersetze "team-connectors" durch deinen Modul-Namen
 * - Ersetze "TeamConnectors" durch deinen Modul-Namen (PascalCase)
 * - Alle Routes müssen mit dem Modul-Prefix beginnen
 * 
 * @see Platform\Core\PlatformCore::registerModule() für Details zur Modul-Registrierung
 */

return [
    /**
     * Routing-Konfiguration
     * 
     * 'mode': 'path' = /team-connectors/... (Standard)
     *         'subdomain' = team-connectors.domain.com/... (Alternative)
     * 'prefix': URL-Präfix für alle Routes
     */
    'routing' => [
        'mode' => env('TEAM_CONNECTORS_MODE', 'path'),
        'prefix' => 'team-connectors',
    ],
    
    /**
     * Guard für Authentication
     * Standard: 'web'
     */
    'guard' => 'web',

    /**
     * WhatsApp Cloud API
     *
     * verify_token: Abgleichwert für die GET-Verifizierung des Meta-Webhooks
     * (/team-connectors/webhooks/whatsapp).
     */
    'whatsapp' => [
        'verify_token' => env('TEAM_CONNECTORS_WHATSAPP_VERIFY_TOKEN'),
    ],

    /**
     * Navigation-Konfiguration
     * 
     * Definiert, wie das Modul in der Hauptnavigation erscheint.
     * 'route': Route-Name für den Link
     * 'icon': Heroicon-Name (ohne heroicon-o- Präfix)
     * 'order': Sortier-Reihenfolge (niedrigere Zahlen = weiter oben)
     */
    'navigation' => [
        'route' => 'team-connectors.dashboard',
        'icon'  => 'heroicon-o-cube',
        'order' => 100, // Hohe Zahl = weiter unten in der Navigation
    ],

    /**
     * Sidebar-Konfiguration
     * 
     * Definiert die Sidebar-Struktur für das Modul.
     * 
     * Struktur:
     * - 'group': Gruppenname (optional)
     * - 'items': Array von Sidebar-Items
     *   - 'label': Anzeige-Text
     *   - 'route': Route-Name
     *   - 'icon': Heroicon-Name
     * 
     * Alternative: 'dynamic' für dynamische Listen (z.B. aus Datenbank)
     *   - 'model': Model-Klasse
     *   - 'team_based': true/false (nach Team filtern)
     *   - 'order_by': Sortier-Feld
     *   - 'route': Basis-Route (wird mit ID erweitert)
     *   - 'icon': Icon für alle Items
     *   - 'label_key': Feldname für Label
     */
    'sidebar' => [
        [
            'group' => 'Allgemein',
            'items' => [
                [
                    'label' => 'Dashboard',
                    'route' => 'team-connectors.dashboard',
                    'icon'  => 'heroicon-o-home',
                ],
                [
                    'label' => 'Verbindungen',
                    'route' => 'team-connectors.connections.index',
                    'icon'  => 'heroicon-o-link',
                ],
                [
                    'label' => 'Kanäle',
                    'route' => 'team-connectors.channels.index',
                    'icon'  => 'heroicon-o-signal',
                ],
                [
                    'label' => 'Aktivität',
                    'route' => 'team-connectors.logs.index',
                    'icon'  => 'heroicon-o-queue-list',
                ],
                [
                    'label' => 'nx-Showcase',
                    'route' => 'team-connectors.showcase',
                    'icon'  => 'heroicon-o-swatch',
                ],
            ],
        ],
    ],
];
