<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_connector_provider_connections', function (Blueprint $table) {
            $table->id();

            // Konkretes Team (keine Root-Auflösung).
            $table->foreignId('team_id')
                ->constrained('teams')
                ->cascadeOnDelete();

            $table->foreignId('created_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('provider');          // 'postmark', 'whatsapp'
            $table->string('name');
            $table->string('status')->default('draft'); // draft, active, error

            // Verschlüsselte Credentials (JSON) — wie user-connectors via EncryptedJson.
            $table->longText('credentials')->nullable();
            $table->string('credentials_hash')->nullable();

            $table->json('meta')->nullable();

            $table->timestamp('last_tested_at')->nullable();
            $table->text('last_error')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['team_id', 'provider', 'name'], 'tcpc_team_provider_name_uniq');
            $table->index(['team_id', 'provider'], 'tcpc_team_provider_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_connector_provider_connections');
    }
};
