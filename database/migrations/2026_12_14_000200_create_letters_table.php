<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // Remetente (sempre precisa de um e-mail confirmado)
            $table->string('sender_email');
            $table->string('sender_name')->nullable();

            // Destinatário (o próprio autor ou outra pessoa)
            $table->string('recipient_email');
            $table->string('recipient_name')->nullable();
            $table->boolean('is_to_self')->default(true);

            // Conteúdo: assunto e corpo são criptografados no model
            $table->text('subject');
            $table->longText('body');

            // Entrega
            $table->timestamp('deliver_at');
            $table->string('timezone', 64)->default('America/Sao_Paulo');
            $table->string('status', 32)->default('awaiting_confirmation');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('failure_reason')->nullable();

            // Mural público
            $table->string('visibility', 32)->default('private');
            $table->string('moderation_status', 32)->nullable();
            $table->timestamp('moderated_at')->nullable();

            // Link secreto de gerenciamento para visitantes (guardamos só o hash)
            $table->string('manage_token_hash', 64)->nullable()->unique();

            $table->timestamps();

            $table->index(['status', 'deliver_at']);
            $table->index('sender_email');
            $table->index(['visibility', 'moderation_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letters');
    }
};
