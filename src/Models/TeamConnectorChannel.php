<?php

namespace Platform\TeamConnectors\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Platform\Core\Models\Team;
use Platform\Core\Models\User;

/**
 * Ein versendbarer Kanal auf einer Provider-Verbindung (eine Absenderadresse,
 * eine WhatsApp-Nummer …).
 */
class TeamConnectorChannel extends Model
{
    use SoftDeletes;

    protected $table = 'team_connector_channels';

    protected $fillable = [
        'provider_connection_id',
        'team_id',
        'created_by_user_id',
        'type',
        'provider',
        'name',
        'sender_identifier',
        'visibility',
        'is_active',
        'meta',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'meta' => 'array',
    ];

    public function providerConnection(): BelongsTo
    {
        return $this->belongsTo(TeamConnectorProviderConnection::class, 'provider_connection_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function bindings(): HasMany
    {
        return $this->hasMany(TeamConnectorChannelBinding::class, 'channel_id');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(TeamConnectorChannelShare::class, 'channel_id');
    }

    /**
     * Eigentümer ist der Ersteller — er hat immer vollen Zugriff und verwaltet
     * die Freigaben.
     */
    public function isOwner(User $user): bool
    {
        return $this->created_by_user_id !== null
            && (int) $this->created_by_user_id === (int) $user->id;
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TeamConnectorMessage::class, 'channel_id');
    }

    public function threads(): HasMany
    {
        return $this->hasMany(TeamConnectorThread::class, 'channel_id');
    }
}
