<?php

namespace Platform\TeamConnectors\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Platform\Core\Models\Team;
use Platform\Core\Models\User;

/**
 * Normalisierte Nachricht (ein- oder ausgehend) auf einem Kanal.
 */
class TeamConnectorMessage extends Model
{
    protected $table = 'team_connector_messages';

    protected $fillable = [
        'channel_id',
        'team_id',
        'inbound_event_id',
        'thread_id',
        'direction',
        'external_id',
        'from_identifier',
        'to_identifier',
        'subject',
        'body',
        'status',
        'sent_at',
        'received_at',
        'created_by_user_id',
        'meta',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'received_at' => 'datetime',
        'meta' => 'array',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(TeamConnectorChannel::class, 'channel_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function inboundEvent(): BelongsTo
    {
        return $this->belongsTo(TeamConnectorInboundEvent::class, 'inbound_event_id');
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(TeamConnectorThread::class, 'thread_id');
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
