<?php

use App\Jobs\SendNotification;
use App\Models\ConfirmationToken;
use App\Models\Termin;
use App\Models\TerminConfirmation;
use App\Models\TerminPhoto;
use App\Models\User;
use App\Models\VersionConfirmation;
use App\Services\ConfirmationLink;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

require_once __DIR__.'/../Fase3/Helpers.php';

beforeEach(fn () => Storage::fake('local'));

function keamananToken(string $url): string
{
    return basename(parse_url($url, PHP_URL_PATH));
}

/** Termin dengan bukti lengkap. Mengembalikan [pemilik, termin, URL tautan termin]. */
function keamananTerminSiap(): array
{
    [$owner, , $termin] = f3Aktif();
    f3Post($owner, $termin, 'sebelum', f3Jpeg());
    f3Post($owner, $termin, 'sesudah', f3Jpeg());
    auth()->logout();

    return [$owner, $termin, app(ConfirmationLink::class)->issue(ConfirmationLink::KONFIRMASI_TERMIN, $termin->id)];
}

function keamananUrlFoto(string $token): string
{
    return URL::temporarySignedRoute('konfirmasi.foto', now()->addHour(), ['token' => $token, 'photo' => TerminPhoto::first()->ulid]);
}

/** PNG kecil yang mengaku berukuran sangat besar (bom dekompresi). */
function keamananBomPng(int $side): string
{
    $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

    return "\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', $side, $side, 8, 2, 0, 0, 0))
        .$chunk('IDAT', gzcompress(str_repeat("\0", 1000))).$chunk('IEND', '');
}

it('menerbitkan token acak 48 karakter dengan masa berlaku dari konfigurasi', function () {
    $this->freezeSecond();
    [, $v] = f2Submitted();
    $first = keamananToken(f2Url($v->id));
    $second = keamananToken(f2Url($v->id));

    expect($first)->toMatch('/^[A-Za-z0-9]{48}$/')->not->toBe($second)
        ->and(ConfirmationToken::latest('id')->first()->expires_at->equalTo(now()->addDays(config('janji.token_ttl_days'))))->toBeTrue();
});

it('menolak halaman dan keputusan tanpa tanda tangan walau tokennya benar', function () {
    [$a, $v] = f2Submitted();
    $path = '/k/'.keamananToken(f2Url($v->id));

    $this->get('/k')->assertNotFound();
    $this->get($path)->assertForbidden();
    $this->post($path, ['decision' => 'setuju'])->assertForbidden();

    expect($a->fresh()->status)->toBe('menunggu_konfirmasi')->and(VersionConfirmation::where('party', 'tukang')->count())->toBe(0);
});

it('menolak keputusan dengan token yang tidak dikenal walau tanda tangannya valid', function () {
    [$a] = f2Submitted();
    $url = URL::temporarySignedRoute('konfirmasi.show', now()->addHour(), ['token' => str_repeat('x', 48)]);

    $this->post($url, ['decision' => 'setuju'])->assertNotFound();

    expect($a->fresh()->status)->toBe('menunggu_konfirmasi');
});

it('menolak foto tanpa tanda tangan, dengan token salah, token versi, atau token kedaluwarsa', function () {
    [, $termin, $url] = keamananTerminSiap();
    $token = keamananToken($url);
    $photo = TerminPhoto::first()->ulid;

    $this->get(keamananUrlFoto($token))->assertOk();

    $this->get("/k/{$token}/foto/{$photo}")->assertForbidden();
    $this->get(keamananUrlFoto(str_repeat('x', 48)))->assertNotFound();
    $this->get(keamananUrlFoto(keamananToken(f2Url($termin->agreement_version_id))))->assertNotFound();

    ConfirmationToken::where('token_hash', hash('sha256', $token))->update(['expires_at' => now()->subMinute()]);
    $this->get(keamananUrlFoto($token))->assertNotFound();
});

it('tautan baru mencabut tautan lama untuk target yang sama saja', function () {
    [, $termin, $old] = keamananTerminSiap();
    $links = app(ConfirmationLink::class);
    $otherTermin = Termin::where('id', '!=', $termin->id)->firstOrFail();
    $links->issue(ConfirmationLink::KONFIRMASI_TERMIN, $otherTermin->id);
    $new = $links->issue(ConfirmationLink::KONFIRMASI_TERMIN, $termin->id);

    $this->get($old)->assertStatus(410);
    $this->post($old, ['decision' => 'setuju'])->assertStatus(410);
    $this->get(keamananUrlFoto(keamananToken($old)))->assertNotFound();
    $this->get($new)->assertOk();

    expect(TerminConfirmation::count())->toBe(0)
        ->and(ConfirmationToken::where('target_id', $otherTermin->id)->where('purpose', ConfirmationLink::KONFIRMASI_TERMIN)->sole()->expires_at->isFuture())->toBeTrue();
});

it('termin hanya ditutup oleh keputusan setuju', function () {
    [, , $url] = keamananTerminSiap();

    $this->post($url, ['decision' => 'selesai'])->assertSessionHasErrors('decision');
    $this->post($url, ['decision' => 'tolak'])->assertSessionHasErrors('note');
    $this->post($url)->assertSessionHasErrors('decision');

    expect(TerminConfirmation::count())->toBe(0);
});

it('halaman pihak lawan tidak bisa dibingkai, di-cache, atau membocorkan token lewat Referer', function () {
    [, $v] = f2Submitted();

    $this->get(f2Url($v->id))->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('token mentah tidak tersimpan terbuka di sesi atau antrean', function () {
    expect(config('session.encrypt'))->toBeTrue()
        ->and(is_subclass_of(SendNotification::class, ShouldBeEncrypted::class))->toBeTrue();
});

it('menolak unggahan berbahaya tanpa menyimpan apa pun', function (Closure $bytes, string $name) {
    [$owner, , $termin] = f3Aktif();

    f3Post($owner, $termin, 'sebelum', $bytes(), $name)->assertSessionHasErrors('foto');

    expect(TerminPhoto::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'SVG berisi skrip' => [fn () => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'foto.jpg'],
    'HTML' => [fn () => '<!doctype html><script>alert(1)</script>', 'foto.png'],
    'gambar bernama .php' => [fn () => f3Jpeg(), 'shell.php'],
    'bom piksel PNG' => [fn () => keamananBomPng(50000), 'foto.png'],
    'lebih dari 10 MB' => [fn () => f3Jpeg().str_repeat("\0", 10 * 1024 * 1024), 'foto.jpg'],
]);

it('membuang muatan PHP dari foto poliglot dan mengabaikan nama file klien', function () {
    [$owner, , $termin] = f3Aktif();

    f3Post($owner, $termin, 'sebelum', f3Jpeg().'<?php system($_GET["c"]); ?>', '../../public/foto.jpg')->assertSessionHasNoErrors();

    $photo = TerminPhoto::sole();
    expect($photo->path)->toBe("termin/{$termin->ulid}/{$photo->ulid}.jpg")
        ->and(Storage::disk('local')->allFiles())->toBe([$photo->path])
        ->and(Storage::disk('local')->get($photo->path))->not->toContain('<?php');
});

it('membatasi laju unggahan per pengguna', function () {
    [$owner, , $termin] = f3Aktif();

    foreach (range(1, 20) as $_) {
        f3Post($owner, $termin, 'sebelum', 'bukan foto')->assertSessionHasErrors('foto');
    }
    f3Post($owner, $termin, 'sebelum', 'bukan foto')->assertStatus(429);
});

it('disk privat tidak punya rute publik bawaan', function () {
    expect(config('filesystems.disks.local.root'))->toBe(storage_path('app/private'))
        ->and(Route::has('storage.local'))->toBeFalse()
        ->and(Route::has('storage.local.upload'))->toBeFalse();
});

it('membatasi pendaftaran, lupa kata sandi, dan pembuatan draf', function (string $url, int $max, bool $login) {
    if ($login) {
        $this->actingAs(User::factory()->create());
    }
    foreach (range(1, $max) as $_) {
        expect($this->post($url)->status())->not->toBe(429);
    }
    $this->post($url)->assertStatus(429);
})->with([['/register', 6, false], ['/forgot-password', 6, false], ['/reset-password', 6, false], ['/kesepakatan/draf', 10, true]]);

it('halaman tidak memuat aset dari pihak ketiga', function (string $url) {
    expect($this->get($url)->assertOk()->getContent())->not->toMatch('~<(?:link|script)[^>]+(?:bunny|jsdelivr)~');
})->with(['/', '/login', '/privasi']);

it('menampilkan form dan pesan galat dalam bahasa Indonesia', function () {
    $this->get('/login')->assertSee('Kata sandi')->assertDontSee('Forgot your password?');
    $this->from('/register')->followingRedirects()->post('/register', [])->assertSee('Nama wajib diisi.');
});
