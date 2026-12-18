<?php

namespace Platform\TeamConnectors\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sende-/Empfangs-Domain einer Provider-Verbindung (v. a. Postmark).
 *
 * Dient als Absender-Guardrail (nur verifizierte Domains dürfen senden) und
 * als Status-Fläche. Wird beim „Verbindung testen" aus der Postmark-API
 * synchronisiert.
 */
class TeamConnectorProviderConnectionDomain extends Model
{
    protected $table = 'team_connector_provider_connection_domains';

    protected $fillable = [
        'provider_connection_id',
        'domain',
        'purpose',
        'is_primary',
        'is_verified',
        'verified_at',
        'last_checked_at',
        'last_error',
        'meta',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'last_checked_at' => 'datetime',
        'meta' => 'array',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(TeamConnectorProviderConnection::class, 'provider_connection_id');
    }
}
