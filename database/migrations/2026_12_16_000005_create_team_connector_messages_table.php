<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_connector_messages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('channel_id')
                ->constrained('team_connector_channels')
                ->cascadeOnDelete();

            $table->foreignId('team_id')
                ->constrained('teams')
                ->cascadeOnDelete();

            // Eingehende Nachrichten verweisen auf ihr Roh-Event.
            $table->foreignId('inbound_event_id')
                ->nullable()
                ->constrained('team_connector_inbound_events')
                ->nullOnDelete();

            $table->string('direction');              // inbound | outbound
            $table->string('external_id')->nullable(); // Provider-Message-ID
            $table->string('from_identifier')->nullable();
            $table->string('to_identifier')->nullable();
            $table->string('subject')->nullable();
            $table->longText('body')->nullable();

            $table->string('status')->nullable();     // sent, delivered, failed, received
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('received_at')->nullable();

            $table->foreignId('created_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->json('meta')->nullable();

            $table->timestamps();

            $table->index(['channel_id', 'direction'], 'tcm_channel_direction_idx');
            $table->index(['team_id'], 'tcm_team_idx');
            $table->index(['external_id'], 'tcm_external_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_connector_messages');
    }
};
