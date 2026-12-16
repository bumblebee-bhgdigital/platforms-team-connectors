<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_connector_channels', function (Blueprint $table) {
            $table->id();

            $table->foreignId('provider_connection_id')
                ->constrained('team_connector_provider_connections')
                ->cascadeOnDelete();

            // Denormalisiert fürs Team-Scoping der Abfragen.
            $table->foreignId('team_id')
                ->constrained('teams')
                ->cascadeOnDelete();

            $table->foreignId('created_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('type');               // ChannelType: email | whatsapp | sms
            $table->string('provider');           // konvenienter Spiegel von connection.provider
            $table->string('name');
            $table->string('sender_identifier')->nullable(); // E-Mail-Adresse / WhatsApp phone_number_id
            $table->string('visibility')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('meta')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['team_id', 'type'], 'tcc_team_type_idx');
            $table->index(['provider_connection_id'], 'tcc_connection_idx');
            $table->unique(['type', 'sender_identifier'], 'tcc_type_sender_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_connector_channels');
    }
};
