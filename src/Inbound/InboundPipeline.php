<?php

namespace Platform\TeamConnectors\Inbound;

use Illuminate\Support\Facades\Log;
use Platform\TeamConnectors\Models\TeamConnectorChannel;
use Platform\TeamConnectors\Models\TeamConnectorInboundEvent;
use Platform\TeamConnectors\Models\TeamConnectorLog;
use Platform\TeamConnectors\Models\TeamConnectorMessage;
use Platform\TeamConnectors\Registry\InboundConsumerRegistry;
use Platform\TeamConnectors\Registry\InboundEnricherRegistry;
use Platform\TeamConnectors\Services\ThreadingService;

/**
 * Orchestriert den kompletten Inbound-Weg — der Kern deines Anliegens:
 *
 *   Ingest (Provider → InboundContext, außerhalb) →
 *   1. Idempotenz (Event dedupliziert) →
 *   2. Bindung auflösen (Kanal → Konsument) →
 *   3. Enrichment-Kette →
 *   4. normalisierte Nachricht ablegen →
 *   5. Trigger (Dispatch an den gebundenen Konsumenten).
 *
 * team-connectors kennt die Konsumenten/Enricher nicht — alles läuft über die
 * Registries.
 */
class InboundPipeline
{
    public function __construct(
        protected InboundEnricherRegistry $enrichers,
        protected InboundConsumerRegistry $consumers,
        protected ThreadingService $threading,
    ) {
    }

    public function process(InboundContext $ctx): ?TeamConnectorInboundEvent
    {
        $channel = $this->resolveChannel($ctx);

        // 1) Idempotenz — Bekanntes wird nicht erneut verarbeitet.
        $idempotencyKey = $ctx->externalId !== null
            ? $ctx->channelType . ':' . $ctx->externalId
            : null;

        if ($idempotencyKey !== null) {
            $existing = TeamConnectorInboundEvent::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        // 2) Thread auflösen (Korrelation) + Bindung (klebt am Thread).
        $thread = null;
        if ($channel) {
            [$thread, $isNew] = $this->threading->resolveInbound(
                $channel,
                $ctx->channelType,
                ['token' => $ctx->tokenCandidate, 'remote' => $ctx->from, 'subject' => $ctx->subject],
            );
            $ctx->attachThread($thread, $isNew);

            if ($thread->consumer_key !== null) {
                // Folgenachricht → an den am Thread verankerten Konsumenten/Kontext.
                $ctx->bindTo($thread->consumer_key, $thread->context_type, $thread->context_id);
            } else {
                // Neue Konversation → aktive Kanal-Bindung übernehmen und am Thread verankern.
                $binding = $channel->bindings()->where('is_active', true)->first();
                if ($binding) {
                    $ctx->bindTo($binding->consumer_key, $binding->context_type, $binding->context_id);
                    $this->threading->bindThread($thread, $binding->consumer_key, $binding->context_type, $binding->context_id);
                }
            }
        }

        $provider = $channel?->provider ?? $ctx->channelType;

        $event = TeamConnectorInboundEvent::create([
            'channel_id' => $channel?->id,
            'thread_id' => $thread?->id,
            'provider' => $provider,
            'channel_type' => $ctx->channelType,
            'external_id' => $ctx->externalId,
            'idempotency_key' => $idempotencyKey,
            'from_identifier' => $ctx->from,
            'to_identifier' => $ctx->to,
            'subject' => $ctx->subject,
            'payload' => $ctx->raw,
            'consumer_key' => $ctx->consumerKey,
            'context_type' => $ctx->contextType,
            'context_id' => $ctx->contextId,
            'processing_status' => 'processing',
            'event_timestamp' => now(),
        ]);

        // 3) Enrichment — ein Enricher darf die Bindung auch nachträglich setzen.
        $this->enrichers->run($ctx);
        $event->enrichment = $ctx->enrichment() ?: null;
        $event->consumer_key = $ctx->consumerKey;
        $event->context_type = $ctx->contextType;
        $event->context_id = $ctx->contextId;
        $event->save();

        // 4) Normalisierte Inbound-Nachricht.
        if ($channel) {
            TeamConnectorMessage::create([
                'channel_id' => $channel->id,
                'team_id' => $channel->team_id,
                'inbound_event_id' => $event->id,
                'thread_id' => $thread?->id,
                'direction' => 'inbound',
                'external_id' => $ctx->externalId,
                'from_identifier' => $ctx->from,
                'to_identifier' => $ctx->to,
                'subject' => $ctx->subject,
                'body' => $ctx->body,
                'status' => 'received',
                'received_at' => now(),
            ]);

            TeamConnectorLog::record('message.received', 'ok', 'Nachricht empfangen', [
                'from' => $ctx->from,
                'subject' => $ctx->subject,
                'consumer_key' => $ctx->consumerKey,
                'bound' => $ctx->isBound(),
                'thread_id' => $ctx->threadId,
                'thread_token' => $ctx->threadToken,
                'new_thread' => $ctx->isNewThread,
            ], [
                'team_id' => $channel->team_id,
                'channel_id' => $channel->id,
                'channel_type' => $ctx->channelType,
                'recipient' => $ctx->to,
                'external_id' => $ctx->externalId,
                'source' => $provider,
            ]);
        }

        // 5) Trigger — Dispatch an den gebundenen Konsumenten.
        try {
            $this->consumers->dispatch($ctx);
            $event->processing_status = 'processed';
            $event->save();
        } catch (\Throwable $e) {
            $event->processing_status = 'failed';
            $event->processing_error = $e->getMessage();
            $event->save();

            Log::error('TeamConnectors: Inbound-Dispatch fehlgeschlagen', [
                'event_id' => $event->id,
                'error' => $e->getMessage(),
            ]);

            TeamConnectorLog::record('trigger.failed', 'error', 'Inbound-Dispatch fehlgeschlagen', [
                'event_id' => $event->id,
                'consumer_key' => $ctx->consumerKey,
                'error' => $e->getMessage(),
            ], [
                'team_id' => $channel?->team_id,
                'channel_id' => $channel?->id,
                'channel_type' => $ctx->channelType,
                'external_id' => $ctx->externalId,
                'source' => $provider,
            ]);
        }

        return $event;
    }

    /**
     * Löst den Kanal aus der channelId auf (Form "type:id").
     */
    protected function resolveChannel(InboundContext $ctx): ?TeamConnectorChannel
    {
        $parts = explode(':', $ctx->channelId, 2);
        $id = isset($parts[1]) ? (int) $parts[1] : (int) $ctx->channelId;

        return $id > 0 ? TeamConnectorChannel::find($id) : null;
    }
}
