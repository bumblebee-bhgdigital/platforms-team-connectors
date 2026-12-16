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

use Platform\TeamConnectors\Livewire\Dashboard;
use Platform\TeamConnectors\Livewire\Showcase;

/**
 * Dashboard Route
 *
 * Hauptübersicht des Moduls
 */
Route::get('/', Dashboard::class)->name('team-connectors.dashboard');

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
