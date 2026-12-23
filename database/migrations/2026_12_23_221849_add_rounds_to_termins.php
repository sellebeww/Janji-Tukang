<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Putaran naik setiap pihak lawan menjawab "belum sesuai". Hanya konfirmasi dan foto putaran berjalan yang dihitung.
        foreach (['termins', 'termin_photos', 'termin_confirmations'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->unsignedSmallInteger('round')->default(1));
        }
        Schema::table('termin_confirmations', function (Blueprint $table) {
            $table->string('decision', 10)->default('setuju')->after('verified_email'); // setuju | tolak
            $table->text('note')->nullable()->after('decision');
        });
        // Unik baru dibuat sebelum yang lama dilepas: foreign key termin_id di MySQL selalu butuh indeks.
        Schema::table('termin_confirmations', fn (Blueprint $table) => $table->unique(['termin_id', 'party', 'round']));
        Schema::table('termin_confirmations', fn (Blueprint $table) => $table->dropUnique(['termin_id', 'party']));
    }

    public function down(): void
    {
        // Sengaja gagal di sini bila sudah ada lebih dari satu putaran, supaya catatan tidak terbuang.
        Schema::table('termin_confirmations', fn (Blueprint $table) => $table->unique(['termin_id', 'party']));
        Schema::table('termin_confirmations', fn (Blueprint $table) => $table->dropUnique(['termin_id', 'party', 'round']));
        Schema::table('termin_confirmations', fn (Blueprint $table) => $table->dropColumn(['decision', 'note']));
        foreach (['termins', 'termin_photos', 'termin_confirmations'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('round'));
        }
    }
};
