<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_connector_inbound_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('channel_id')
                ->nullable()
                ->constrained('team_connector_channels')
                ->nullOnDelete();

            $table->string('provider');               // 'postmark', 'whatsapp'
            $table->string('channel_type');           // email | whatsapp | sms
            $table->string('external_id')->nullable(); // Provider-Message-ID
            $table->string('idempotency_key')->nullable()->unique();

            $table->string('from_identifier')->nullable();
            $table->string('to_identifier')->nullable();
            $table->string('subject')->nullable();

            $table->json('payload');                  // rohes Webhook-Payload
            $table->json('enrichment')->nullable();   // Ergebnis der Enricher-Kette

            // Aufgelöste Bindung (Trigger-Ziel).
            $table->string('consumer_key')->nullable();
            $table->string('context_type')->nullable();
            $table->unsignedBigInteger('context_id')->nullable();

            $table->string('processing_status')->default('pending'); // pending, processing, processed, failed
            $table->text('processing_error')->nullable();

            $table->timestamp('event_timestamp')->nullable();
            $table->timestamps();

            $table->index(['provider', 'channel_type'], 'tcie_provider_type_idx');
            $table->index(['channel_id'], 'tcie_channel_idx');
            $table->index(['processing_status'], 'tcie_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_connector_inbound_events');
    }
};
