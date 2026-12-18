<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Das Unique (type, sender_identifier) war doppelt problematisch: global über
 * alle Teams (zwei Teams könnten dieselbe Absenderadresse nicht nutzen) und
 * soft-delete-inkompatibel (ein gelöschter Kanal blockiert die Adresse weiter).
 *
 * Eindeutigkeit wird app-seitig je Team+Typ unter lebenden Zeilen erzwungen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_connector_channels', function (Blueprint $table) {
            $table->dropUnique('tcc_type_sender_uniq');
            $table->index(['team_id', 'type', 'sender_identifier'], 'tcc_team_type_sender_idx');
        });
    }

    public function down(): void
    {
        Schema::table('team_connector_channels', function (Blueprint $table) {
            $table->dropIndex('tcc_team_type_sender_idx');
            $table->unique(['type', 'sender_identifier'], 'tcc_type_sender_uniq');
        });
    }
};
