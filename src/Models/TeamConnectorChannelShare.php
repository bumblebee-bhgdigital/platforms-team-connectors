<?php

namespace Platform\TeamConnectors\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Platform\Core\Models\Team;
use Platform\Core\Models\User;

/**
 * Freigabe eines Kanals nach dem Wildcard-Konzept (aus integrations übernommen).
 *
 * Wildcard-Logik:
 *   team_id NULL → gilt für alle Teams
 *   user_id NULL → gilt für alle User (mit team_id gesetzt = ganzes Team)
 *   beides NULL  → öffentlich
 *
 * Beispiele:
 *   team=5, user=null  → alle User in Team 5 (ganzes Team)
 *   team=5, user=42    → nur User 42 in Team 5
 *   team=null, user=42 → User 42 in allen Teams
 */
class TeamConnectorChannelShare extends Model
{
    protected $table = 'team_connector_channel_shares';

    protected $fillable = [
        'channel_id',
        'team_id',
        'user_id',
        'created_by_user_id',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(TeamConnectorChannel::class, 'channel_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isAllTeams(): bool
    {
        return $this->team_id === null;
    }

    public function isAllUsers(): bool
    {
        return $this->user_id === null;
    }

    public function isPublic(): bool
    {
        return $this->team_id === null && $this->user_id === null;
    }
}
