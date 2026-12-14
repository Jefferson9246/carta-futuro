<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('letter_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->text('text'); // criptografado no model
            $table->string('outcome', 16)->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
        });

        // Carta escrita como resposta a outra (linha do tempo de cartas).
        Schema::table('letters', function (Blueprint $table) {
            $table->foreignUuid('parent_letter_id')->nullable()->after('user_id')
                ->constrained('letters')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_letter_id');
        });

        Schema::dropIfExists('letter_goals');
    }
};
