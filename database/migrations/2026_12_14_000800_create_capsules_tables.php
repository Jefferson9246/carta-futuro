<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capsules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('organizer_email');
            $table->string('organizer_name', 100)->nullable();
            $table->string('title', 150);
            $table->text('description')->nullable();

            $table->timestamp('opens_at');
            $table->timestamp('contributions_close_at');
            $table->string('timezone', 64)->default('America/Sao_Paulo');

            $table->string('status', 32)->default('awaiting_confirmation');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('opened_at')->nullable();

            // Convite: feito para ser compartilhado, então fica em texto (o organizador precisa revê-lo).
            $table->string('invite_token', 64)->nullable()->unique();
            // Links pessoais do organizador: só o hash.
            $table->string('manage_token_hash', 64)->nullable()->unique();
            $table->string('open_token_hash', 64)->nullable()->unique();
            $table->timestamp('organizer_notified_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'opens_at']);
            $table->index('organizer_email');
        });

        Schema::create('capsule_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('capsule_id')->constrained()->cascadeOnDelete();
            $table->string('author_email');
            $table->string('author_name', 100);
            $table->longText('body'); // criptografado no model
            $table->timestamp('confirmed_at')->nullable();
            $table->string('open_token_hash', 64)->nullable()->unique();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->unique(['capsule_id', 'author_email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capsule_contributions');
        Schema::dropIfExists('capsules');
    }
};
