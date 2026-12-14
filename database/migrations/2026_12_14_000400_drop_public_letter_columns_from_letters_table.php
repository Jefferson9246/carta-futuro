<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * O mural de cartas públicas saiu do produto: as cartas são sempre privadas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->dropIndex(['visibility', 'moderation_status']);
            $table->dropColumn(['visibility', 'moderation_status', 'moderated_at']);
        });
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->string('visibility', 32)->default('private');
            $table->string('moderation_status', 32)->nullable();
            $table->timestamp('moderated_at')->nullable();
            $table->index(['visibility', 'moderation_status']);
        });
    }
};
