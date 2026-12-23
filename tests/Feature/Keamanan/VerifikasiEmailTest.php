<?php

use App\Mail\KodeKonfirmasi;
use App\Models\Agreement;
use App\Models\ConfirmationToken;
use App\Models\User;
use App\Models\VersionConfirmation;
use App\Services\ConfirmationLink;
use App\Services\TerminFlow;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

require_once __DIR__.'/../Fase3/Helpers.php';

beforeEach(fn () => Mail::fake());

/** Kesepakatan yang menunggu dan memakai email pihak lawan. Mengembalikan [pemilik, agreement, URL tautan]. */
function emailMenunggu(string $email = 'budi@contoh.test'): array
{
    [$a, $v] = f2Submitted($owner = User::factory()->create());
    $a->update(['counterparty_email' => $email]);

    return [$owner, $a, f2Url($v->id)];
}

function emailKodeUrl(string $url): string
{
    return URL::temporarySignedRoute('konfirmasi.kode', now()->addDay(), ['token' => basename(parse_url($url, PHP_URL_PATH))]);
}

/** Minta kode dan baca dari email yang terkirim, seperti yang dilakukan pihak lawan. */
function emailMintaKode(string $url): string
{
    test()->post(emailKodeUrl($url))->assertRedirectContains('/k/')->assertSessionHasNoErrors();

    return Mail::sent(KodeKonfirmasi::class)->last()->code;
}

it('pembuat yang sedang masuk tidak bisa menjawab tautannya sendiri', function () {
    [$a, $v] = f2Submitted($owner = User::factory()->create());
    $url = f2Url($v->id);

    $this->actingAs($owner)->get($url)->assertOk()->assertSee('Hanya pihak lawan')->assertDontSee('Saya setuju');
    $this->actingAs($owner)->post($url, ['decision' => 'setuju'])->assertForbidden();

    expect($a->fresh()->status)->toBe('menunggu_konfirmasi')->and(ConfirmationToken::first()->used_at)->toBeNull();
});

it('memegang tautan saja tidak cukup bila email pihak lawan diisi', function (string $decision) {
    [, $a, $url] = emailMenunggu();

    $this->post($url, ['decision' => $decision])->assertSessionHasErrors('kode')->assertRedirect($url);
    $this->post($url, ['decision' => $decision, 'kode' => '000000'])->assertSessionHasErrors('kode');

    expect($a->fresh()->status)->toBe('menunggu_konfirmasi')->and(ConfirmationToken::first()->used_at)->toBeNull();
})->with(['setuju', 'tolak']);

it('kode dari email meloloskan keputusan dan emailnya tercatat', function () {
    [$owner, $a, $url] = emailMenunggu();

    $this->get($url)->assertOk()->assertSee('b***@contoh.test')->assertDontSee('budi@contoh.test');
    $code = emailMintaKode($url);
    Mail::assertSent(KodeKonfirmasi::class, fn ($m) => $m->hasTo('budi@contoh.test') && str_contains($m->render(), $code));
    expect(json_encode(ConfirmationToken::first()->getAttributes()))->not->toContain($code);

    $this->post($url, ['decision' => 'setuju', 'kode' => $code])->assertOk();

    expect($a->fresh()->status)->toBe('aktif')
        ->and(VersionConfirmation::where('party', 'tukang')->value('verified_email'))->toBe('budi@contoh.test');
    $this->actingAs($owner)->get(route('agreements.show', $a))->assertSee('Kode email dimasukkan: budi@contoh.test');
});

it('persetujuan tanpa email ditandai tidak diverifikasi', function () {
    [$owner, $a] = f3Aktif();

    $this->actingAs($owner)->get(route('agreements.riwayat', $a))->assertSee('Identitas tidak diverifikasi');
});

it('kode mati setelah 5 kali salah, setelah kedaluwarsa, dan setelah email diganti', function (Closure $sabotase) {
    [, $a, $url] = emailMenunggu();
    $code = emailMintaKode($url);
    $sabotase($url, $a, $code);

    $this->post($url, ['decision' => 'setuju', 'kode' => $code])->assertSessionHasErrors('kode');
    expect($a->fresh()->status)->toBe('menunggu_konfirmasi');
})->with([
    'salah 5 kali' => [function (string $url, Agreement $a, string $code) {
        foreach (range(1, 5) as $_) {
            test()->post($url, ['decision' => 'setuju', 'kode' => $code === '111111' ? '222222' : '111111']);
        }
    }],
    'kedaluwarsa' => [fn () => test()->travel(11)->minutes()],
    'email diganti' => [fn (string $url, Agreement $a) => $a->update(['counterparty_email' => 'lain@contoh.test'])],
]);

it('membatasi permintaan kode per alamat email', function () {
    [, , $url] = emailMenunggu();
    config(['janji.rate_per_minute' => 100]);

    foreach (range(1, 5) as $_) {
        emailMintaKode($url);
    }
    $this->post(emailKodeUrl($url))->assertSessionHasErrors('kode');
    Mail::assertSentCount(5);
});

it('pembuat tidak bisa meminta kode, dan tautan tanpa email tidak punya kode', function () {
    [$owner, , $url] = emailMenunggu();
    [, $v] = f2Submitted();

    $this->post(emailKodeUrl(f2Url($v->id)))->assertNotFound();
    $this->actingAs($owner)->post(emailKodeUrl($url))->assertForbidden();
    Mail::assertNothingSent();
});

it('menolak email pembuat sendiri dan menyimpan email pihak lawan dari wizard', function () {
    $owner = User::factory()->create(['email' => 'rina@contoh.test']);
    $form = ['creator_role' => 'pemilik', 'title' => 'Cat', 'counterparty_name' => 'Pak Budi', 'scope' => 'x'];

    $this->actingAs($owner)->post('/kesepakatan', $form + ['counterparty_email' => 'Rina@Contoh.test'])->assertSessionHasErrors('counterparty_email');
    $this->actingAs($owner)->post('/kesepakatan', $form + ['counterparty_email' => 'budi@contoh.test'])->assertSessionHasNoErrors();

    expect(Agreement::sole()->counterparty_email)->toBe('budi@contoh.test');
});

it('email bisa diperbaiki sebelum disetujui berdua, lalu terkunci', function () {
    [$owner, $a, $url] = emailMenunggu('salah@contoh.test');

    $this->actingAs(User::factory()->create())->put(route('agreements.email', $a), ['counterparty_email' => 'x@contoh.test'])->assertNotFound();
    $this->actingAs($owner)->put(route('agreements.email', $a), ['counterparty_email' => 'budi@contoh.test'])->assertSessionHasNoErrors();
    auth()->logout();
    $this->post($url, ['decision' => 'setuju', 'kode' => emailMintaKode($url)])->assertOk();

    $this->actingAs($owner)->put(route('agreements.email', $a), ['counterparty_email' => ''])->assertSessionHasErrors('counterparty_email');
    expect($a->fresh()->counterparty_email)->toBe('budi@contoh.test');
});

it('penutupan termin juga butuh kode', function () {
    Storage::fake('local');
    [$owner, $a, $t] = f3Aktif();
    $a->update(['counterparty_email' => 'budi@contoh.test']);
    f3Post($owner, $t, 'sebelum', f3Jpeg());
    f3Post($owner, $t, 'sesudah', f3Jpeg());
    app(TerminFlow::class)->confirm($t, 'pemilik', null, null);
    $url = app(ConfirmationLink::class)->issue(ConfirmationLink::KONFIRMASI_TERMIN, $t->id);
    auth()->logout();

    $this->get($url)->assertOk()->assertSee('Kode dari email');
    $this->post($url, ['decision' => 'setuju'])->assertSessionHasErrors('kode');
    $this->post($url, ['decision' => 'setuju', 'kode' => emailMintaKode($url)])->assertOk();

    expect($t->fresh()->status)->toBe('selesai')
        ->and($t->confirmations()->where('party', 'tukang')->value('verified_email'))->toBe('budi@contoh.test');
    $this->actingAs($owner)->get(route('termin.show', $t))->assertSee('Kode email dimasukkan: budi@contoh.test');
});
