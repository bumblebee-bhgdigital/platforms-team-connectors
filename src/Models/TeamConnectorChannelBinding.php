<?php

namespace Platform\TeamConnectors\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Generische Bindung eines Kanals an einen Konsumenten (z. B. "helpdesk") und
 * optional an ein konkretes Objekt (context_type/context_id).
 *
 * team-connectors kennt die Konsumenten nicht — die Bindung referenziert sie
 * nur über den consumer_key.
 */
class TeamConnectorChannelBinding extends Model
{
    protected $table = 'team_connector_channel_bindings';

    protected $fillable = [
        'channel_id',
        'consumer_key',
        'context_type',
        'context_id',
        'is_active',
        'meta',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'meta' => 'array',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(TeamConnectorChannel::class, 'channel_id');
    }
}
