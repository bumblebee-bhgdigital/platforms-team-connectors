<?php

namespace Platform\TeamConnectors\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Platform\Core\Models\Team;

/**
 * Konversations-Thread eines Kanals — die stabile Korrelations-Einheit.
 *
 * Trägt ein Token (ULID), das ausgehend mitgeschleppt wird (Header/Body-Marker)
 * und eingehend wieder aufgelöst wird. Die Bindung an einen Konsumenten
 * (consumer_key + context) „klebt" am Thread, damit Folgenachrichten sticky zum
 * gleichen Konsumenten/Kontext laufen. team-connectors bleibt dabei agnostisch —
 * es weiß nicht, was ein „Ticket" ist.
 */
class TeamConnectorThread extends Model
{
    protected $table = 'team_connector_threads';

    protected $fillable = [
        'channel_id',
        'team_id',
        'channel_type',
        'token',
        'remote_identifier',
        'subject',
        'consumer_key',
        'context_type',
        'context_id',
        'status',
        'last_direction',
        'last_message_at',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'last_message_at' => 'datetime',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(TeamConnectorChannel::class, 'channel_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TeamConnectorMessage::class, 'thread_id');
    }

    public function isBound(): bool
    {
        return $this->consumer_key !== null;
    }
}
