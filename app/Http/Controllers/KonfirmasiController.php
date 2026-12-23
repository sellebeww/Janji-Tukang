<?php

namespace App\Http\Controllers;

use App\Exceptions\LinkException;
use App\Mail\JawabanPihakLawan;
use App\Models\Agreement;
use App\Models\AgreementVersion;
use App\Models\ConfirmationToken;
use App\Models\Termin;
use App\Models\TerminPhoto;
use App\Services\AgreementFlow;
use App\Services\ConfirmationLink;
use App\Services\TerminFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/** Halaman pihak lawan, tanpa login. Akses hanya lewat tautan bertanda tangan + baris token. */
class KonfirmasiController extends Controller
{
    private const MAX_CODES_PER_HOUR = 5;

    public function show(Request $request, string $token, ConfirmationLink $links)
    {
        if ($links->purposeOf($token) === ConfirmationLink::KONFIRMASI_TERMIN) {
            return $this->showTermin($request, $token, $links);
        }

        try {
            $t = $links->resolve($token, ConfirmationLink::KONFIRMASI_VERSI);
            $version = AgreementVersion::findOrFail($t->target_id);
            $agreement = Agreement::with('user')->findOrFail($version->agreement_id);
            if ($agreement->pendingVersion()?->id !== $version->id) {
                throw new LinkException('target');
            }
        } catch (LinkException $e) {
            return self::invalid($e);
        }

        return self::noStore(response()->view('konfirmasi.show', [
            's' => $agreement->summary($version),
            'version' => $version,
            'diff' => $version->kind === 'addendum' ? $version->diffFrom($agreement->effectiveVersion() ?? $agreement->versions()->where('number', '<', $version->number)->reorder('number', 'desc')->first()) : null,
            'base' => $agreement->effectiveVersion(),
            'party' => $agreement->counterpartyRole(),
            'url' => $request->fullUrl(), // sudah bertanda tangan; dipakai sebagai action form
            ...$this->identity($request, $token, $t, $agreement),
        ]));
    }

    public function store(Request $request, string $token, ConfirmationLink $links, AgreementFlow $flow, TerminFlow $terminFlow)
    {
        if ($links->purposeOf($token) === ConfirmationLink::KONFIRMASI_TERMIN) {
            return $this->storeTermin($request, $token, $links, $terminFlow);
        }

        $data = $request->validate([
            'decision' => ['required', 'in:setuju,tolak'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $decision = $data['decision'];

        try {
            $email = $this->verifyCounterparty($request, $links->resolve($token, ConfirmationLink::KONFIRMASI_VERSI), $links);
            $version = $links->consume($token, ConfirmationLink::KONFIRMASI_VERSI, function ($t) use ($flow, $data, $request, $email) {
                $flow->counterpartyDecides($t, $data['decision'], $request->ip(), $request->userAgent(), $data['note'] ?? null, $email);

                return AgreementVersion::findOrFail($t->target_id);
            });
        } catch (LinkException $e) {
            return self::invalid($e);
        }

        $agreement = $version->agreement;
        $this->notifyCreator($agreement, $decision === 'setuju' ? 'setuju' : 'meminta perubahan', route('agreements.show', $agreement));

        return self::noStore(response()->view('konfirmasi.selesai', ['decision' => $decision, 'addendum' => $version->kind === 'addendum']));
    }

    /** Dikirim setelah halaman tampil. Kegagalan email hanya dilaporkan ke log; jawaban sudah tersimpan. */
    private function notifyCreator(Agreement $agreement, string $answer, string $url): void
    {
        defer(fn () => Mail::to($agreement->user->email)
            ->send(new JawabanPihakLawan($agreement->counterparty_name, $agreement->title, $answer, $url)));
    }

    private function showTermin(Request $request, string $token, ConfirmationLink $links)
    {
        try {
            $t = $links->resolve($token, ConfirmationLink::KONFIRMASI_TERMIN);
            $termin = Termin::with(['agreement.user', 'photos', 'confirmations'])->findOrFail($t->target_id);
            if ($termin->status !== 'bukti_lengkap' || $termin->agreement->status !== 'aktif') {
                throw new LinkException('target');
            }
        } catch (LinkException $e) {
            return self::invalid($e);
        }

        // Foto lewat URL bertanda tangan milik token ini; tidak ada akses tanpa token yang masih berlaku.
        $photos = $termin->photos->map(fn (TerminPhoto $p) => [
            'kind' => $p->kind,
            'isNew' => $p->round > 1 && $p->round === $termin->round,
            'url' => URL::temporarySignedRoute('konfirmasi.foto', $t->expires_at, ['token' => $token, 'photo' => $p->ulid]),
        ]);

        return self::noStore(response()->view('konfirmasi.termin', [
            'termin' => $termin, 'photos' => $photos, 'url' => $request->fullUrl(),
            ...$this->identity($request, $token, $t, $termin->agreement),
        ]));
    }

    private function storeTermin(Request $request, string $token, ConfirmationLink $links, TerminFlow $flow)
    {
        $validator = validator($request->all(), [
            'decision' => ['required', 'in:setuju,tolak'],
            'note' => ['nullable', 'required_if:decision,tolak', 'string', 'max:1000'],
        ], ['note.required_if' => 'Tulis dulu apa yang belum sesuai.', 'note.max' => 'Catatan paling panjang 1.000 karakter.']);
        if ($validator->fails()) {
            // Referer dimatikan dan URL terakhir di sesi bisa berupa foto, jadi tujuan kembali disebut eksplisit.
            throw (new ValidationException($validator))->redirectTo($request->fullUrl());
        }
        $data = $validator->validated();

        try {
            $email = $this->verifyCounterparty($request, $links->resolve($token, ConfirmationLink::KONFIRMASI_TERMIN), $links);
            $termin = $links->consume($token, ConfirmationLink::KONFIRMASI_TERMIN, function ($t) use ($request, $flow, $email, $data) {
                $termin = Termin::with('agreement')->findOrFail($t->target_id);
                try {
                    $data['decision'] === 'setuju'
                        ? $flow->confirm($termin, $termin->agreement->counterpartyRole(), $request->ip(), $request->userAgent(), $email)
                        : $flow->dispute($termin, $data['note'], $request->ip(), $request->userAgent(), $email);
                } catch (ValidationException) { // termin tidak lagi bisa dijawab; used_at ikut dibatalkan
                    throw new LinkException('target');
                }

                return $termin;
            });
        } catch (LinkException $e) {
            return self::invalid($e);
        }

        $this->notifyCreator(
            $termin->agreement,
            "termin {$termin->position} ".($data['decision'] === 'setuju' ? 'sudah sesuai' : 'belum sesuai'),
            route('termin.show', $termin),
        );

        return self::noStore(response()->view('konfirmasi.selesai', ['decision' => $data['decision'], 'termin' => $termin]));
    }

    /** Kirim kode verifikasi ke email pihak lawan. Pembuat hanya tahu tautannya, bukan kodenya. */
    public function sendCode(Request $request, string $token, ConfirmationLink $links): RedirectResponse|Response
    {
        try {
            $t = $links->resolve($token, $links->purposeOf($token) ?? ConfirmationLink::KONFIRMASI_VERSI);
            $agreement = $this->agreementOf($t);
            $this->rejectCreator($request, $agreement);
        } catch (LinkException $e) {
            return self::invalid($e);
        }
        abort_unless($agreement->counterparty_email !== null, 404);

        $back = redirect()->to($this->signed('konfirmasi.show', $token, $t));
        // Per alamat, bukan per tautan: membatasi tebakan kode sekaligus mencegah email orang dibanjiri.
        $key = 'kode-email:'.hash('sha256', $agreement->counterparty_email);
        if (RateLimiter::tooManyAttempts($key, self::MAX_CODES_PER_HOUR)) {
            return $back->withErrors(['kode' => 'Terlalu banyak kode diminta. Coba lagi dalam '.ceil(RateLimiter::availableIn($key) / 60).' menit.']);
        }
        RateLimiter::hit($key, 3600);

        try {
            $links->sendCode($t, $agreement);
        } catch (TransportExceptionInterface $e) {
            report($e);

            return $back->withErrors(['kode' => 'Kode gagal dikirim. Coba lagi sebentar lagi.']);
        }

        return $back->with(['kode_terkirim' => true, 'status' => 'Kode dikirim. Cek kotak masuk dan folder spam.']);
    }

    private function agreementOf(ConfirmationToken $t): Agreement
    {
        return $t->purpose === ConfirmationLink::KONFIRMASI_TERMIN
            ? Termin::findOrFail($t->target_id)->agreement
            : AgreementVersion::findOrFail($t->target_id)->agreement;
    }

    private function isCreator(Request $request, Agreement $agreement): bool
    {
        return $request->user()?->id === $agreement->user_id;
    }

    private function rejectCreator(Request $request, Agreement $agreement): void
    {
        if ($this->isCreator($request, $agreement)) {
            throw new LinkException('pembuat');
        }
    }

    private function signed(string $route, string $token, ConfirmationToken $t): string
    {
        return URL::temporarySignedRoute($route, $t->expires_at, ['token' => $token]);
    }

    /** @return array{isCreator: bool, email: ?string, kodeUrl: string} data langkah verifikasi untuk halaman pihak lawan */
    private function identity(Request $request, string $token, ConfirmationToken $t, Agreement $agreement): array
    {
        return [
            'isCreator' => $this->isCreator($request, $agreement),
            'email' => $agreement->maskedCounterpartyEmail(),
            'kodeUrl' => $this->signed('konfirmasi.kode', $token, $t),
        ];
    }

    /** Email yang terbukti dikuasai pengirim, atau null bila kesepakatan ini tidak memakai verifikasi email. */
    private function verifyCounterparty(Request $request, ConfirmationToken $t, ConfirmationLink $links): ?string
    {
        $agreement = $this->agreementOf($t);
        $this->rejectCreator($request, $agreement);

        $email = $agreement->counterparty_email;
        if ($email !== null && ! $links->codeMatches($t, $email, trim((string) $request->string('kode')))) {
            // Referer dimatikan di halaman ini, jadi tujuan kembali disebut eksplisit.
            throw ValidationException::withMessages(['kode' => 'Kode salah atau sudah tidak berlaku. Setelah '.ConfirmationLink::MAX_CODE_ATTEMPTS.' kali salah, minta kode baru.'])
                ->redirectTo($request->fullUrl());
        }

        return $email;
    }

    public function foto(string $token, string $photo, ConfirmationLink $links)
    {
        try {
            $t = $links->resolve($token, ConfirmationLink::KONFIRMASI_TERMIN);
        } catch (LinkException) {
            abort(404);
        }
        $p = TerminPhoto::where('ulid', $photo)->where('termin_id', $t->target_id)->firstOrFail();

        return Storage::disk('local')->response($p->path, null, [
            'Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public static function invalid(LinkException $e): Response
    {
        $status = ['tidak_ditemukan' => 404, 'pembuat' => 403, 'tanda_tangan' => 403][$e->reason] ?? 410;

        return self::noStore(response()->view('konfirmasi.tidak-berlaku', ['reason' => $e->reason], $status));
    }

    // Token ada di URL: jangan di-cache, jangan bocor lewat Referer, jangan dibingkai situs lain (clickjacking).
    private static function noStore(Response $r): Response
    {
        return $r->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex', 'X-Frame-Options' => 'DENY']);
    }
}
