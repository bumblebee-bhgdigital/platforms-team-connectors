<?php

namespace Platform\TeamConnectors\Http\Controllers\Webhooks;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Platform\TeamConnectors\Inbound\InboundPipeline;
use Platform\TeamConnectors\Services\Whatsapp\WhatsAppInboundIngestor;

/**
 * Empfängt WhatsApp-Cloud-API-Webhooks.
 *
 * GET  = Verifizierung durch Meta (hub.mode/hub.verify_token/hub.challenge;
 *        PHP ersetzt Punkte in Query-Keys durch Unterstriche).
 * POST = eingehende Nachrichten/Status-Updates.
 */
class WhatsAppWebhookController
{
    public function handle(
        Request $request,
        WhatsAppInboundIngestor $ingestor,
        InboundPipeline $pipeline,
    ): JsonResponse|Response {
        if ($request->isMethod('get')) {
            return $this->verify($request);
        }

        foreach ($ingestor->ingest($request->all()) as $context) {
            $pipeline->process($context);
        }

        return response()->json(['ok' => true]);
    }

    protected function verify(Request $request): Response
    {
        $expected = config('team-connectors.whatsapp.verify_token');

        if (
            $request->query('hub_mode') === 'subscribe'
            && $expected
            && hash_equals((string) $expected, (string) $request->query('hub_verify_token'))
        ) {
            return response((string) $request->query('hub_challenge'), 200);
        }

        return response('Forbidden', 403);
    }
}
