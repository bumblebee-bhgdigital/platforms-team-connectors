<?php

namespace Platform\TeamConnectors\Http\Controllers\Webhooks;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Platform\TeamConnectors\Inbound\InboundPipeline;
use Platform\TeamConnectors\Models\TeamConnectorLog;
use Platform\TeamConnectors\Services\Postmark\PostmarkInboundIngestor;

/**
 * Empfängt Postmark-Inbound-Webhooks (eigene Route, kollisionsfrei zum CRM).
 */
class PostmarkInboundController
{
    public function __invoke(
        Request $request,
        PostmarkInboundIngestor $ingestor,
        InboundPipeline $pipeline,
    ): JsonResponse {
        $payload = $request->all();
        $contexts = $ingestor->ingest($payload);

        // Webhook-Treffer ohne passenden Kanal sichtbar machen (Diagnose:
        // Empfänger-Adresse matcht keinen aktiven E-Mail-Kanal).
        if (empty($contexts)) {
            TeamConnectorLog::record('inbound.unmatched', 'error', 'Inbound-Webhook ohne passenden Kanal', [
                'to' => $payload['OriginalRecipient'] ?? $payload['To'] ?? null,
                'from' => $payload['From'] ?? null,
                'subject' => $payload['Subject'] ?? null,
            ], [
                'channel_type' => 'email',
                'recipient' => is_string($payload['To'] ?? null) ? $payload['To'] : null,
                'external_id' => $payload['MessageID'] ?? null,
                'source' => 'postmark',
            ]);
        }

        foreach ($contexts as $context) {
            $pipeline->process($context);
        }

        return response()->json(['ok' => true]);
    }
}
