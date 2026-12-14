<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Data surpresa: o autor escolhe um intervalo (datas locais) e o dia é sorteado.
        Schema::table('letters', function (Blueprint $table) {
            $table->boolean('is_surprise_date')->default(false)->after('deliver_at');
            $table->date('surprise_from')->nullable()->after('is_surprise_date');
            $table->date('surprise_until')->nullable()->after('surprise_from');
        });

        // Anexos passam a ter tipo: imagem ou mensagem de voz.
        Schema::table('letter_attachments', function (Blueprint $table) {
            $table->string('kind', 16)->default('image')->after('letter_id');
        });
    }

    public function down(): void
    {
        Schema::table('letter_attachments', function (Blueprint $table) {
            $table->dropColumn('kind');
        });

        Schema::table('letters', function (Blueprint $table) {
            $table->dropColumn(['is_surprise_date', 'surprise_from', 'surprise_until']);
        });
    }
};
