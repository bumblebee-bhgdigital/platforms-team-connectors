<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Der Unique-Index (team_id, provider, name) ist mit SoftDeletes inkompatibel:
 * eine gelöschte Verbindung belegt den Namen weiter und blockiert die Wiederver-
 * wendung. Eindeutigkeit wird daher app-seitig erzwungen (nur lebende Zeilen).
 *
 * Idempotent: Der (team_id, provider)-Index existiert bereits aus der Erst-
 * migration, daher wird KEIN neuer Index angelegt; der Unique wird nur gedroppt,
 * wenn er (noch) vorhanden ist (robust nach einem Teil-Fehlschlag).
 */
return new class extends Migration
{
    protected string $table = 'team_connector_provider_connections';

    public function up(): void
    {
        if ($this->hasIndex('tcpc_team_provider_name_uniq')) {
            Schema::table($this->table, function (Blueprint $table) {
                $table->dropUnique('tcpc_team_provider_name_uniq');
            });
        }
    }

    public function down(): void
    {
        if (!$this->hasIndex('tcpc_team_provider_name_uniq')) {
            Schema::table($this->table, function (Blueprint $table) {
                $table->unique(['team_id', 'provider', 'name'], 'tcpc_team_provider_name_uniq');
            });
        }
    }

    protected function hasIndex(string $name): bool
    {
        return collect(DB::select(
            'select 1 from information_schema.statistics where table_schema = database() and table_name = ? and index_name = ? limit 1',
            [$this->table, $name],
        ))->isNotEmpty();
    }
};
