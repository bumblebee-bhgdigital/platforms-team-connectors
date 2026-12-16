<?php

namespace Platform\TeamConnectors\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Roh-Inbound eines Providers, idempotent über den idempotency_key.
 *
 * Trägt das aufgelöste Bindungsziel (consumer_key/context) und das Ergebnis
 * der Enricher-Kette, sodass eine Verarbeitung nachvollziehbar und wiederholbar
 * ist.
 */
class TeamConnectorInboundEvent extends Model
{
    protected $table = 'team_connector_inbound_events';

    protected $fillable = [
        'channel_id',
        'provider',
        'channel_type',
        'external_id',
        'idempotency_key',
        'from_identifier',
        'to_identifier',
        'subject',
        'payload',
        'enrichment',
        'consumer_key',
        'context_type',
        'context_id',
        'processing_status',
        'processing_error',
        'event_timestamp',
    ];

    protected $casts = [
        'payload' => 'array',
        'enrichment' => 'array',
        'event_timestamp' => 'datetime',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(TeamConnectorChannel::class, 'channel_id');
    }
}
