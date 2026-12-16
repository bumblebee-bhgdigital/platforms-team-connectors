<?php

namespace Platform\TeamConnectors\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Platform\Core\Models\Team;
use Platform\Core\Models\User;

/**
 * Technisches Protokoll der Kanal-Aktivität (Versand, Inbound, Fehler).
 *
 * Reines Append-Log — nur created_at, kein updated_at.
 */
class TeamConnectorLog extends Model
{
    public $timestamps = false;

    protected $table = 'team_connector_logs';

    protected $fillable = [
        'team_id',
        'channel_id',
        'channel_type',
        'event',
        'status',
        'summary',
        'details',
        'recipient',
        'external_id',
        'triggered_by_user_id',
        'source',
        'created_at',
    ];

    protected $casts = [
        'details' => 'array',
        'created_at' => 'datetime',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(TeamConnectorChannel::class, 'channel_id');
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by_user_id');
    }

    /**
     * Legt einen Log-Eintrag an.
     *
     * @param array<string,mixed> $details
     * @param array<string,mixed> $extra   weitere Spalten (team_id, channel_id, …)
     */
    public static function record(string $event, string $status, ?string $summary = null, array $details = [], array $extra = []): self
    {
        return static::create(array_merge([
            'event' => $event,
            'status' => $status,
            'summary' => $summary,
            'details' => $details ?: null,
            'created_at' => now(),
        ], $extra));
    }
}
