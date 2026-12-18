<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_connector_threads', function (Blueprint $table) {
            $table->id();

            $table->foreignId('channel_id')
                ->constrained('team_connector_channels')
                ->cascadeOnDelete();

            $table->foreignId('team_id')
                ->constrained('teams')
                ->cascadeOnDelete();

            $table->string('channel_type');            // email | whatsapp | sms

            // Stabiles Korrelations-Token (ULID base32). Pro Kanal eindeutig.
            // E-Mail: über Header/Body-Marker mitgeschleppt.
            // WhatsApp: Thread je Gegenstelle, Token nur intern.
            $table->string('token');

            // Gegenstelle (Absenderadresse / Telefonnummer) — für WhatsApp zugleich
            // der Korrelationsschlüssel.
            $table->string('remote_identifier')->nullable();
            $table->string('subject')->nullable();

            // Generische Bindung an einen Konsumenten (z. B. Service Point).
            // Bleibt am Thread „kleben", damit Folgenachrichten sticky sind.
            $table->string('consumer_key')->nullable();
            $table->string('context_type')->nullable();
            $table->unsignedBigInteger('context_id')->nullable();

            $table->string('status')->default('open'); // open | closed
            $table->string('last_direction')->nullable(); // inbound | outbound
            $table->timestamp('last_message_at')->nullable();
            $table->json('meta')->nullable();

            $table->timestamps();

            $table->unique(['channel_id', 'token'], 'tct_channel_token_uniq');
            $table->index(['channel_id'], 'tct_channel_idx');
            $table->index(['channel_id', 'remote_identifier'], 'tct_channel_remote_idx');
            $table->index(['consumer_key', 'context_type', 'context_id'], 'tct_binding_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_connector_threads');
    }
};
