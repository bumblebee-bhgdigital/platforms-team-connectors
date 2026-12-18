<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Das Unique (type, sender_identifier) war doppelt problematisch: global über
 * alle Teams (zwei Teams könnten dieselbe Absenderadresse nicht nutzen) und
 * soft-delete-inkompatibel (ein gelöschter Kanal blockiert die Adresse weiter).
 *
 * Eindeutigkeit wird app-seitig je Team+Typ unter lebenden Zeilen erzwungen.
 * Idempotent gegen Teil-Fehlschläge.
 */
return new class extends Migration
{
    protected string $table = 'team_connector_channels';

    public function up(): void
    {
        if ($this->hasIndex('tcc_type_sender_uniq')) {
            Schema::table($this->table, function (Blueprint $table) {
                $table->dropUnique('tcc_type_sender_uniq');
            });
        }

        if (!$this->hasIndex('tcc_team_type_sender_idx')) {
            Schema::table($this->table, function (Blueprint $table) {
                $table->index(['team_id', 'type', 'sender_identifier'], 'tcc_team_type_sender_idx');
            });
        }
    }

    public function down(): void
    {
        if ($this->hasIndex('tcc_team_type_sender_idx')) {
            Schema::table($this->table, function (Blueprint $table) {
                $table->dropIndex('tcc_team_type_sender_idx');
            });
        }

        if (!$this->hasIndex('tcc_type_sender_uniq')) {
            Schema::table($this->table, function (Blueprint $table) {
                $table->unique(['type', 'sender_identifier'], 'tcc_type_sender_uniq');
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
