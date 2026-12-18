<?php

namespace Platform\TeamConnectors\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Platform\Core\Casts\EncryptedJson;
use Platform\Core\Models\Team;
use Platform\Core\Models\User;
use Platform\Core\Traits\Encryptable;

/**
 * Team-besessene Provider-Verbindung (Postmark, WhatsApp …).
 *
 * Credentials liegen verschlüsselt (EncryptedJson), Zuordnung auf das konkrete
 * Team (keine Root-Auflösung).
 */
class TeamConnectorProviderConnection extends Model
{
    use SoftDeletes;
    use Encryptable;

    protected $table = 'team_connector_provider_connections';

    protected $fillable = [
        'team_id',
        'created_by_user_id',
        'provider',
        'name',
        'status',
        'credentials',
        'credentials_hash',
        'meta',
        'last_tested_at',
        'last_error',
    ];

    protected $casts = [
        'meta' => 'array',
        'credentials' => EncryptedJson::class,
        'last_tested_at' => 'datetime',
    ];

    protected array $encryptable = [
        'credentials' => 'json',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function channels(): HasMany
    {
        return $this->hasMany(TeamConnectorChannel::class, 'provider_connection_id');
    }

    public function domains(): HasMany
    {
        return $this->hasMany(TeamConnectorProviderConnectionDomain::class, 'provider_connection_id');
    }
}
