<?php

use App\Exceptions\AppendOnlyException;
use App\Mail\KodeKonfirmasi;
use App\Models\ConfirmationToken;
use App\Models\TerminConfirmation;
use App\Models\TerminPhoto;
use App\Models\User;
use App\Services\AgreementFlow;
use App\Services\ConfirmationLink;
use App\Services\TerminFlow;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

require_once __DIR__.'/Helpers.php';

beforeEach(fn () => Storage::fake('local'));

/** Termin dengan bukti lengkap yang sudah dikonfirmasi pembuat. Mengembalikan [pemilik, agreement, termin]; tidak ada yang masuk. */
function bsSiap(): array
{
    [$owner, $a, $t] = f3Aktif();
    f3Post($owner, $t, 'sebelum', f3Jpeg());
    f3Post($owner, $t, 'sesudah', f3Jpeg());
    app(TerminFlow::class)->confirm($t, 'pemilik', null, null);
    auth()->logout();

    return [$owner, $a, $t->fresh()];
}

function bsUrl(int $terminId): string
{
    return app(ConfirmationLink::class)->issue(ConfirmationLink::KONFIRMASI_TERMIN, $terminId);
}

function bsTolak(int $terminId, string $note = 'Nat masih retak'): void
{
    test()->post(bsUrl($terminId), ['decision' => 'tolak', 'note' => $note])->assertOk();
}

it('mencatat belum sesuai beserta catatan, IP, dan perangkat tanpa menutup termin', function () {
    [$owner, $a, $t] = bsSiap();
    $url = bsUrl($t->id);

    $this->get($url)->assertOk()->assertSee('Pekerjaan sudah sesuai')->assertSee('Belum sesuai');
    $this->withHeader('User-Agent', 'HP Pak Budi')->post($url, ['decision' => 'tolak', 'note' => 'Nat masih <b>retak</b>'])
        ->assertOk()->assertSee('belum sesuai')->assertDontSee('Konfirmasi Anda');

    $row = TerminConfirmation::where('decision', 'tolak')->sole();
    expect($row->only('party', 'note', 'ip', 'user_agent'))
        ->toBe(['party' => 'tukang', 'note' => 'Nat masih <b>retak</b>', 'ip' => '127.0.0.1', 'user_agent' => 'HP Pak Budi'])
        ->and($t->fresh()->status)->toBe('bukti_lengkap')
        ->and($a->fresh()->status)->toBe('aktif');

    $this->post($url, ['decision' => 'setuju'])->assertStatus(410); // tautan sekali pakai

    $this->actingAs($owner);
    $this->get(route('termin.show', $t))->assertSee('Belum sesuai')->assertSee('Nat masih <b>retak</b>');
    $this->get(route('agreements.show', $a))->assertSee('Belum sesuai');
    $this->get(route('agreements.index'))->assertSee('Belum sesuai')->assertSee(route('termin.show', $t));
    $this->getJson(route('agreements.timeline', $a))->assertJsonPath('termins.0.status', 'belum_sesuai')->assertJsonPath('termins.0.confirmed', []);

    $this->actingAs(User::factory()->create())->get(route('agreements.index'))->assertDontSee('Belum sesuai');
});

it('mewajibkan catatan dan kembali ke halaman tautan tanpa menghabiskannya', function (?string $note) {
    [, , $t] = bsSiap();
    $url = bsUrl($t->id);

    $this->post($url, ['decision' => 'tolak', 'note' => $note])->assertSessionHasErrors('note')->assertRedirect($url);

    expect(TerminConfirmation::where('decision', 'tolak')->exists())->toBeFalse()
        ->and(ConfirmationToken::latest('id')->first()->used_at)->toBeNull();
})->with(['kosong' => null, 'spasi saja' => '   ', 'terlalu panjang' => str_repeat('a', 1001)]);

it('membuka foto perbaikan tetapi mengunci foto yang sudah dipersoalkan', function () {
    [$owner, , $t] = bsSiap();
    f3Post($owner, $t, 'sesudah', f3Jpeg())->assertSessionHasErrors('foto');
    auth()->logout();
    bsTolak($t->id);
    $old = TerminPhoto::where('kind', 'sesudah')->sole();

    $this->actingAs($owner)->delete(route('foto.hapus', $old))->assertSessionHasErrors('foto');
    f3Post($owner, $t, 'sesudah', f3Jpeg())->assertSessionHasNoErrors();
    $new = TerminPhoto::latest('id')->first();
    $this->get(route('termin.show', $t))->assertSee(route('foto.hapus', $new))->assertDontSee('action="'.route('foto.hapus', $old).'"', false);
    $this->delete(route('foto.hapus', $new))->assertSessionHasNoErrors();

    expect(TerminPhoto::whereKey($old->id)->exists())->toBeTrue()->and($t->fresh()->status)->toBe('bukti_lengkap');
});

it('batas foto dihitung ulang setelah belum sesuai supaya perbaikan selalu bisa dibuktikan', function () {
    [$owner, , $t] = bsSiap();
    $row = TerminPhoto::where('kind', 'sesudah')->sole();
    foreach (range(2, TerminFlow::MAX_PHOTOS_PER_KIND) as $_) {
        $row->replicate(['ulid'])->fill(['created_at' => now()])->save();
    }
    bsTolak($t->id);

    f3Post($owner, $t, 'sesudah', f3Jpeg())->assertSessionHasNoErrors();
});

it('butuh konfirmasi baru dari kedua pihak setelah belum sesuai', function () {
    [$owner, , $t] = bsSiap();
    bsTolak($t->id);
    $url = bsUrl($t->id);

    $this->get($url)->assertOk()->assertSee('Nat masih retak');
    $this->post($url, ['decision' => 'setuju'])->assertOk();
    expect($t->fresh()->status)->toBe('bukti_lengkap'); // konfirmasi pembuat dari sebelum keberatan tidak dihitung

    $this->actingAs($owner)->post(route('termin.konfirmasi', $t))->assertSessionHasNoErrors();
    expect($t->fresh()->status)->toBe('selesai')->and(TerminConfirmation::count())->toBe(4);
    $this->get(route('termin.show', $t))->assertSee('Nat masih retak'); // catatan tidak hilang setelah selesai
    $this->get(route('agreements.index'))->assertDontSee('Belum sesuai');
});

it('bisa dijawab belum sesuai berkali-kali dan semua catatan tersimpan', function () {
    [$owner, , $t] = bsSiap();
    bsTolak($t->id, 'Nat masih retak');
    bsTolak($t->id, 'Lantai masih miring');

    $this->actingAs($owner)->get(route('termin.show', $t))->assertSeeInOrder(['Nat masih retak', 'Lantai masih miring']);
});

it('menolak belum sesuai setelah pihak lawan mengonfirmasi atau termin selesai', function () {
    [$owner, , $t] = f3Aktif();
    f3Post($owner, $t, 'sebelum', f3Jpeg());
    f3Post($owner, $t, 'sesudah', f3Jpeg());
    auth()->logout();
    $this->post(bsUrl($t->id), ['decision' => 'setuju'])->assertOk();

    $this->post(bsUrl($t->id), ['decision' => 'tolak', 'note' => 'Berubah pikiran'])->assertStatus(410);
    app(TerminFlow::class)->confirm($t, 'pemilik', null, null);
    $this->post(bsUrl($t->id), ['decision' => 'tolak', 'note' => 'Berubah pikiran'])->assertStatus(410);

    expect($t->fresh()->status)->toBe('selesai')->and(TerminConfirmation::where('decision', 'tolak')->exists())->toBeFalse();
});

it('pembuat tidak bisa mencatat belum sesuai atas nama pihak lawan', function () {
    [$owner, $a, $t] = bsSiap();
    $form = ['decision' => 'tolak', 'note' => 'Nat masih retak'];
    $this->actingAs($owner)->post(bsUrl($t->id), $form)->assertForbidden();
    auth()->logout();

    Mail::fake();
    $a->update(['counterparty_email' => 'budi@contoh.test']);
    $url = bsUrl($t->id);
    $this->post($url, $form)->assertSessionHasErrors('kode');
    expect(TerminConfirmation::where('decision', 'tolak')->exists())->toBeFalse();

    $this->post(URL::temporarySignedRoute('konfirmasi.kode', now()->addDay(), ['token' => basename(parse_url($url, PHP_URL_PATH))]));
    $this->post($url, $form + ['kode' => Mail::sent(KodeKonfirmasi::class)->last()->code])->assertOk();
    expect(TerminConfirmation::where('decision', 'tolak')->sole()->verified_email)->toBe('budi@contoh.test');
});

it('addendum bisa mengubah termin yang belum sesuai, tetapi tidak menghapusnya', function () {
    [, $a, $t] = bsSiap();
    $changed = $a->effectiveVersion()->installments;
    $changed[0]['amount'] -= 100000;
    $flow = app(TerminFlow::class);

    expect($flow->conflicts($a, $changed))->toHaveCount(1); // terkunci konfirmasi pembuat
    bsTolak($t->id);
    expect($flow->conflicts($a, $changed))->toBe([])
        ->and($flow->conflicts($a, []))->toHaveCount(1);

    $changed[1]['amount'] += 100000;
    $v = app(AgreementFlow::class)->propose($a, $a->scope, $a->total_amount, $changed, 'Potongan karena nat retak', null, null);
    $this->post(f2Url($v->id), ['decision' => 'setuju'])->assertOk();
    expect($t->fresh()->amount)->toBe(400000)->and($t->fresh()->round)->toBe(2);
});

it('catatan belum sesuai tidak bisa diubah atau dihapus', function () {
    [, , $t] = bsSiap();
    bsTolak($t->id);
    $row = TerminConfirmation::where('decision', 'tolak')->sole();

    expect(fn () => $row->update(['note' => 'x']))->toThrow(AppendOnlyException::class)
        ->and(fn () => $row->delete())->toThrow(AppendOnlyException::class);
});
