<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_connector_channel_shares', function (Blueprint $table) {
            $table->id();

            $table->foreignId('channel_id')
                ->constrained('team_connector_channels')
                ->cascadeOnDelete();

            // Wildcard-Konzept (aus integrations übernommen, hier auf Kanal-Ebene):
            //   team_id NULL = gilt für alle Teams
            //   user_id NULL = gilt für alle User (mit team_id gesetzt = ganzes Team)
            //   beides NULL  = öffentlich
            $table->foreignId('team_id')
                ->nullable()
                ->constrained('teams')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnDelete();

            // Wer die Freigabe erteilt hat (immer der Owner des Kanals).
            $table->foreignId('created_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Pro Kanal nur eine Regel je Team+User-Kombination. NULL-Werte behandeln
            // die meisten DBs als unterschiedlich — Dedup zusätzlich via updateOrCreate.
            $table->unique(['channel_id', 'team_id', 'user_id'], 'tccs_channel_team_user_uniq');

            $table->index(['channel_id'], 'tccs_channel_idx');
            $table->index(['user_id'], 'tccs_user_idx');
            $table->index(['team_id'], 'tccs_team_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_connector_channel_shares');
    }
};
