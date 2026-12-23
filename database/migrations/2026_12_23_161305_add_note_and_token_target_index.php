<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('version_confirmations', function (Blueprint $table) {
            $table->text('note')->nullable()->after('decision'); // catatan pihak lawan saat meminta perubahan
        });

        // Menerbitkan tautan mencabut tautan lama per tujuan+target; tanpa indeks MySQL mengunci seluruh tabel.
        Schema::table('confirmation_tokens', function (Blueprint $table) {
            $table->index(['purpose', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::table('confirmation_tokens', fn (Blueprint $table) => $table->dropIndex(['purpose', 'target_id']));
        Schema::table('version_confirmations', fn (Blueprint $table) => $table->dropColumn('note'));
    }
};
