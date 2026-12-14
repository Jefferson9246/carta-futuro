<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            // Selada: nem o autor relê ou edita até a entrega.
            $table->boolean('is_sealed')->default(false)->after('body');

            // Link secreto de leitura enviado na entrega (guardamos só o hash).
            $table->string('open_token_hash', 64)->nullable()->unique()->after('manage_token_hash');
            $table->timestamp('opened_at')->nullable()->after('delivered_at');
        });
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->dropUnique(['open_token_hash']);
            $table->dropColumn(['is_sealed', 'open_token_hash', 'opened_at']);
        });
    }
};
