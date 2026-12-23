<?php

namespace App\Services;

use App\Exceptions\LinkException;
use App\Mail\KodeKonfirmasi;
use App\Models\Agreement;
use App\Models\ConfirmationToken;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/** I4: signed URL + baris DB. Satu tautan = satu tujuan + satu target. */
class ConfirmationLink
{
    public const KONFIRMASI_VERSI = 'konfirmasi_versi';

    public const KONFIRMASI_TERMIN = 'konfirmasi_termin';

    public const CODE_TTL_MINUTES = 10;

    public const MAX_CODE_ATTEMPTS = 5;

    /** Terbitkan tautan dan cabut tautan lama untuk target yang sama. URL lengkap hanya ada di nilai kembalian ini. */
    public function issue(string $purpose, int $targetId): string
    {
        $raw = Str::random(48);
        $expires = now()->addDays(config('janji.token_ttl_days'));

        ConfirmationToken::where('purpose', $purpose)->where('target_id', $targetId)
            ->whereNull('used_at')->where('expires_at', '>', now())
            ->update(['expires_at' => now()->subSecond()]);

        ConfirmationToken::create([
            'token_hash' => hash('sha256', $raw),
            'purpose' => $purpose,
            'target_id' => $targetId,
            'expires_at' => $expires,
        ]);

        return URL::temporarySignedRoute('konfirmasi.show', $expires, ['token' => $raw]);
    }

    /** Kirim kode baru ke email pihak lawan. Hash mengikat kode ke email, jadi kode lama mati bila email diganti. */
    public function sendCode(ConfirmationToken $token, Agreement $agreement): void
    {
        $code = (string) random_int(100000, 999999);

        $token->update([
            'otp_hash' => Hash::make($code.'|'.$agreement->counterparty_email),
            'otp_expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
            'otp_attempts' => 0,
        ]);

        Mail::to($agreement->counterparty_email)
            ->send(new KodeKonfirmasi($code, $agreement->title, $agreement->user->name, self::CODE_TTL_MINUTES));
    }

    /** Percobaan dihitung sebelum kode dicek, di luar transaksi consume, supaya kode salah tetap tercatat. */
    public function codeMatches(ConfirmationToken $token, string $email, string $code): bool
    {
        $counted = ConfirmationToken::whereKey($token->id)
            ->whereNotNull('otp_hash')
            ->where('otp_expires_at', '>', now())
            ->where('otp_attempts', '<', self::MAX_CODE_ATTEMPTS)
            ->increment('otp_attempts');

        return $counted === 1 && Hash::check($code.'|'.$email, $token->refresh()->otp_hash);
    }

    /** Tujuan token (untuk memilih halaman). Tidak memvalidasi apa pun; validasi tetap di resolve/consume. */
    public function purposeOf(string $raw): ?string
    {
        return ConfirmationToken::where('token_hash', hash('sha256', $raw))->value('purpose');
    }

    /** Cek tautan tanpa menghabiskannya (melihat ringkasan boleh berulang). */
    public function resolve(string $raw, string $purpose, ?int $targetId = null, bool $lock = false): ConfirmationToken
    {
        $query = ConfirmationToken::where('token_hash', hash('sha256', $raw));
        $token = ($lock ? $query->lockForUpdate() : $query)->first()
            ?? throw new LinkException('tidak_ditemukan');

        if ($token->purpose !== $purpose) {
            throw new LinkException('tujuan');
        }
        if ($targetId !== null && $token->target_id !== $targetId) {
            throw new LinkException('target');
        }
        if ($token->used_at) {
            throw new LinkException('dipakai');
        }
        if ($token->expires_at->isPast()) {
            throw new LinkException('kedaluwarsa');
        }

        return $token;
    }

    /**
     * Pakai tautan satu kali. $work berjalan di transaksi yang sama dengan penandaan used_at;
     * bila $work melempar exception, used_at ikut dibatalkan.
     */
    public function consume(string $raw, string $purpose, Closure $work, ?int $targetId = null): mixed
    {
        return DB::transaction(function () use ($raw, $purpose, $work, $targetId) {
            $token = $this->resolve($raw, $purpose, $targetId, lock: true);

            $claimed = ConfirmationToken::whereKey($token->id)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->update(['used_at' => now()]);

            if ($claimed !== 1) {
                throw new LinkException('dipakai');
            }

            return $work($token);
        });
    }
}
