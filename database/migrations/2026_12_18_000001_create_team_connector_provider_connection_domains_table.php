<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_connector_provider_connection_domains', function (Blueprint $table) {
            $table->id();

            $table->foreignId('provider_connection_id')
                ->constrained('team_connector_provider_connections')
                ->cascadeOnDelete();

            $table->string('domain');
            $table->string('purpose', 64)->default('sending'); // sending | inbound | tracking

            $table->boolean('is_primary')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->text('last_error')->nullable();
            $table->json('meta')->nullable();

            $table->timestamps();

            $table->unique(['provider_connection_id', 'domain', 'purpose'], 'tcpcd_connection_domain_purpose_uniq');
            $table->index(['domain', 'purpose'], 'tcpcd_domain_purpose_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_connector_provider_connection_domains');
    }
};
