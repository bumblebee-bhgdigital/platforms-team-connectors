<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Der Unique-Index (team_id, provider, name) ist mit SoftDeletes inkompatibel:
 * eine gelöschte Verbindung belegt den Namen weiter und blockiert die Wiederver-
 * wendung. Eindeutigkeit wird daher app-seitig erzwungen (nur lebende Zeilen).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_connector_provider_connections', function (Blueprint $table) {
            $table->dropUnique('tcpc_team_provider_name_uniq');
            $table->index(['team_id', 'provider'], 'tcpc_team_provider_idx');
        });
    }

    public function down(): void
    {
        Schema::table('team_connector_provider_connections', function (Blueprint $table) {
            $table->dropIndex('tcpc_team_provider_idx');
            $table->unique(['team_id', 'provider', 'name'], 'tcpc_team_provider_name_uniq');
        });
    }
};
