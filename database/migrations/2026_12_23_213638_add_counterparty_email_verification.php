<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agreements', function (Blueprint $table) {
            $table->string('counterparty_email')->nullable()->after('counterparty_phone');
        });
        Schema::table('confirmation_tokens', function (Blueprint $table) {
            $table->string('otp_hash')->nullable(); // kode mentah tidak pernah disimpan
            $table->timestamp('otp_expires_at')->nullable();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
        });
        foreach (['version_confirmations', 'termin_confirmations'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('verified_email')->nullable()->after('party'); // null = identitas tidak diverifikasi
            });
        }
    }

    public function down(): void
    {
        foreach (['version_confirmations', 'termin_confirmations'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('verified_email'));
        }
        Schema::table('confirmation_tokens', fn (Blueprint $table) => $table->dropColumn(['otp_hash', 'otp_expires_at', 'otp_attempts']));
        Schema::table('agreements', fn (Blueprint $table) => $table->dropColumn('counterparty_email'));
    }
};
