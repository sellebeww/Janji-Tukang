<?php

use App\Mail\JawabanPihakLawan;
use App\Models\User;
use App\Services\ConfirmationLink;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../Fase3/Helpers.php';

beforeEach(fn () => Storage::fake('local'));

it('mengabari pembuat lewat email saat pihak lawan menjawab kesepakatan', function (string $decision, string $text) {
    Mail::fake();
    [$a, $v] = f2Submitted($owner = User::factory()->create());

    $this->post(f2Url($v->id), ['decision' => $decision])->assertOk();

    Mail::assertSentCount(1);
    Mail::assertSent(JawabanPihakLawan::class, fn ($m) => $m->hasTo($owner->email)
        && str_contains($m->render(), $text) && str_contains($m->render(), route('agreements.show', $a)));
})->with([['setuju', 'setuju'], ['tolak', 'meminta perubahan']]);

it('mengabari pembuat saat pihak lawan menjawab termin, tanpa isi catatan', function (string $decision, string $text) {
    [$owner, , $t] = f3Aktif();
    f3Post($owner, $t, 'sebelum', f3Jpeg());
    f3Post($owner, $t, 'sesudah', f3Jpeg());
    auth()->logout();
    Mail::fake();
    $url = app(ConfirmationLink::class)->issue(ConfirmationLink::KONFIRMASI_TERMIN, $t->id);

    $this->post($url, ['decision' => $decision, 'note' => 'Nat retak'])->assertOk();
    $this->post($url, ['decision' => $decision, 'note' => 'Nat retak'])->assertStatus(410);

    Mail::assertSentCount(1); // jawaban yang ditolak tidak mengirim email
    Mail::assertSent(JawabanPihakLawan::class, fn ($m) => $m->hasTo($owner->email) && str_contains($m->render(), $text)
        && str_contains($m->render(), route('termin.show', $t)) && ! str_contains($m->render(), 'Nat retak'));
})->with([['setuju', 'sudah sesuai'], ['tolak', 'belum sesuai']]);

it('jawaban tetap tercatat walau email gagal dikirim', function () {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
    [$a, $v] = f2Submitted();

    $this->post(f2Url($v->id), ['decision' => 'setuju'])->assertOk()->assertSee('sudah dicatat');

    expect($a->fresh()->status)->toBe('aktif');
});
