<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_connector_messages', function (Blueprint $table) {
            $table->foreignId('thread_id')
                ->nullable()
                ->after('inbound_event_id')
                ->constrained('team_connector_threads')
                ->nullOnDelete();

            $table->index(['thread_id'], 'tcm_thread_idx');
        });

        Schema::table('team_connector_inbound_events', function (Blueprint $table) {
            $table->foreignId('thread_id')
                ->nullable()
                ->after('channel_id')
                ->constrained('team_connector_threads')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('team_connector_messages', function (Blueprint $table) {
            $table->dropIndex('tcm_thread_idx');
            $table->dropConstrainedForeignId('thread_id');
        });

        Schema::table('team_connector_inbound_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('thread_id');
        });
    }
};
