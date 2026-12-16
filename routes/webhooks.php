<?php

/**
 * Team Connectors Webhook-Routes
 *
 * Eigene Routen unter /team-connectors/webhooks/* — bewusst getrennt von den
 * CRM-Comms-Webhooks, damit beide Stacks parallel laufen können. Unauthentifiziert
 * und CSRF-frei (Provider senden direkt); die Middleware wird im ServiceProvider
 * gesetzt.
 */

use Illuminate\Support\Facades\Route;
use Platform\TeamConnectors\Http\Controllers\Webhooks\PostmarkInboundController;
use Platform\TeamConnectors\Http\Controllers\Webhooks\WhatsAppWebhookController;

Route::post('/postmark/inbound', PostmarkInboundController::class)
    ->name('team-connectors.webhooks.postmark.inbound');

Route::match(['get', 'post'], '/whatsapp', [WhatsAppWebhookController::class, 'handle'])
    ->name('team-connectors.webhooks.whatsapp');
