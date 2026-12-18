<?php

/**
 * Team Connectors Web Routes
 * 
 * Diese Datei definiert alle Web-Routes für das Modul.
 * 
 * WICHTIG FÜR LLMs:
 * - Routes werden automatisch mit dem Modul-Prefix versehen (aus Config)
 * - Middleware wird automatisch hinzugefügt (web, auth, etc.)
 * - Route-Namen sollten mit dem Modul-Prefix beginnen
 * 
 * BEISPIEL:
 * Route::get('/', Dashboard::class)->name('team-connectors.dashboard');
 * 
 * Wird zu: /team-connectors/ (wenn prefix = 'team-connectors')
 * 
 * @see Platform\Core\Routing\ModuleRouter für Details
 */

use Platform\TeamConnectors\Livewire\Channels\Index as ChannelsIndex;
use Platform\TeamConnectors\Livewire\Connections\Index as ConnectionsIndex;
use Platform\TeamConnectors\Livewire\Dashboard;
use Platform\TeamConnectors\Livewire\Logs\Index as LogsIndex;
use Platform\TeamConnectors\Livewire\Showcase;

/**
 * Dashboard Route
 *
 * Hauptübersicht des Moduls
 */
Route::get('/', Dashboard::class)->name('team-connectors.dashboard');

/**
 * Verbindungen — Provider-Zugänge verwalten
 */
Route::get('/connections', ConnectionsIndex::class)->name('team-connectors.connections.index');

/**
 * Kanäle — Sendekanäle und ihre Bindungen verwalten
 */
Route::get('/channels', ChannelsIndex::class)->name('team-connectors.channels.index');

/**
 * Aktivität / Log — technisches Protokoll (Versand, Empfang, Fehler)
 */
Route::get('/logs', LogsIndex::class)->name('team-connectors.logs.index');

/**
 * nx-Showcase Route
 *
 * Lebendes Verzeichnis aller x-nx-* Komponenten (Design-Referenz).
 */
Route::get('/showcase', Showcase::class)->name('team-connectors.showcase');

/**
 * Weitere Routes hinzufügen:
 *
 * Route::get('/entities', Entity\Index::class)->name('team-connectors.entities.index');
 * Route::get('/entities/{entity}', Entity\Show::class)->name('team-connectors.entities.show');
 */
