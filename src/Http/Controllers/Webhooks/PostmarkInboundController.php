<?php

namespace Platform\TeamConnectors\Http\Controllers\Webhooks;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Platform\TeamConnectors\Inbound\InboundPipeline;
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
        foreach ($ingestor->ingest($request->all()) as $context) {
            $pipeline->process($context);
        }

        return response()->json(['ok' => true]);
    }
}
