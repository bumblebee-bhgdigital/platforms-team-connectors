<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_connector_channel_bindings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('channel_id')
                ->constrained('team_connector_channels')
                ->cascadeOnDelete();

            // Generische Bindung: an welchen Konsumenten ist der Kanal gebunden,
            // und optional an welches konkrete Objekt.
            $table->string('consumer_key');            // z. B. 'helpdesk'
            $table->string('context_type')->nullable(); // z. B. 'helpdesk_ticket'
            $table->unsignedBigInteger('context_id')->nullable();

            $table->boolean('is_active')->default(true);
            $table->json('meta')->nullable();

            $table->timestamps();

            $table->index(['channel_id', 'consumer_key'], 'tccb_channel_consumer_idx');
            $table->index(['consumer_key', 'context_type', 'context_id'], 'tccb_consumer_context_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_connector_channel_bindings');
    }
};
