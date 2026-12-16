<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_connector_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('team_id')
                ->nullable()
                ->constrained('teams')
                ->nullOnDelete();

            $table->foreignId('channel_id')
                ->nullable()
                ->constrained('team_connector_channels')
                ->nullOnDelete();

            $table->string('channel_type')->nullable();
            $table->string('event');                  // z. B. 'message.sent', 'inbound.received'
            $table->string('status');                 // 'ok', 'error'
            $table->text('summary')->nullable();
            $table->json('details')->nullable();
            $table->string('recipient')->nullable();
            $table->string('external_id')->nullable();

            $table->foreignId('triggered_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('source')->nullable();

            // Nur created_at (reines Protokoll).
            $table->timestamp('created_at')->nullable();

            $table->index(['team_id', 'channel_type'], 'tcl_team_type_idx');
            $table->index(['event', 'status'], 'tcl_event_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_connector_logs');
    }
};
