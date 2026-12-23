<?php

namespace Database\Seeders;

use App\Models\Agreement;
use App\Models\Termin;
use App\Models\User;
use App\Services\AgreementFlow;
use App\Services\ConfirmationLink;
use App\Services\ReminderService;
use App\Services\TerminFlow;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data demo sintetis: nama, pekerjaan, dan harga karangan, foto digambar dengan GD.
 * Semua lewat service yang sama dengan aplikasi supaya hash versi dan status selalu sah.
 */
class DemoSeeder extends Seeder
{
    private const EMAIL = 'demo@janjitukang.test';

    /** Bukan awalan seluler Indonesia (08xx selalu 081 ke atas), jadi tidak menyasar nomor orang sungguhan. */
    private const PHONE = '080000000000';

    public function run(AgreementFlow $flow, TerminFlow $termins, ConfirmationLink $links, ReminderService $reminders): void
    {
        if (User::where('email', self::EMAIL)->exists()) {
            $this->command?->warn('Data demo sudah ada, tidak ada yang ditambahkan. Tautan baru bisa dibuat dari halaman kesepakatan.');

            return;
        }

        // Kata sandi "password" tertulis di README, jadi tidak boleh dipakai di server publik.
        $password = app()->isProduction() ? Str::password(16, symbols: false) : 'password';

        [$versionLink, $addendumLink, $terminLink] = DB::transaction(function () use ($flow, $termins, $links, $reminders, $password) {
            $user = User::create(['name' => 'Bu Rina', 'email' => self::EMAIL, 'password' => $password]);

            $this->agreement($user, 'Perbaikan talang bocor', 'Pak Joko', "Ganti talang depan sepanjang 4 m.\nTambal sambungan yang bocor.", [
                ['Lunas setelah selesai', 750000, 10],
            ]);

            $waiting = $this->agreement($user, 'Cat ulang pagar depan', 'Pak Agus', "Kerok cat lama.\nCat ulang dua lapis, warna abu-abu.", [
                ['Uang muka', 400000, 5],
                ['Pelunasan', 800000, 12],
            ]);
            $versionLink = $links->issue(ConfirmationLink::KONFIRMASI_VERSI, $flow->submit($waiting, null, null)->id);

            $active = $this->agreement($user, 'Keramik kamar mandi', 'Pak Budi', "Bongkar keramik lama.\nPasang keramik 40x40 seluas 6 m2.", [
                ['Bongkar keramik lama', 1000000, 0],
                ['Pasang keramik lantai', 1500000, 1],
                ['Nat dan pembersihan', 1000000, 14],
            ]);
            $this->approve($flow, $links, $flow->submit($active, null, null)->id);

            [$first, $second] = $active->termins()->get()->all();
            $this->addPhotos($termins, $first, $user);
            $termins->confirm($first, 'pemilik', null, null);
            $termins->confirm($first, 'tukang', null, null);
            $this->addPhotos($termins, $second, $user);
            $terminLink = $links->issue(ConfirmationLink::KONFIRMASI_TERMIN, $second->id);

            $installments = $active->installments;
            $installments[2]['amount'] += 500000;
            $addendum = $flow->propose($active, $active->scope."\nPasang rak sudut keramik.", 4000000, $installments, 'Tambah rak sudut di area pancuran.', null, null);
            $addendumLink = $links->issue(ConfirmationLink::KONFIRMASI_VERSI, $addendum->id);

            $reminders->mark();

            return [$versionLink, $addendumLink, $terminLink];
        });

        $this->command?->info('Masuk: '.self::EMAIL.' / '.$password);
        $this->command?->info('Tautan pihak lawan, kesepakatan baru: '.$versionLink);
        $this->command?->info('Tautan pihak lawan, addendum: '.$addendumLink);
        $this->command?->info('Tautan pihak lawan, termin: '.$terminLink);
    }

    /** @param list<array{string, int, int}> $rows judul, nominal, jatuh tempo (hari dari sekarang) */
    private function agreement(User $user, string $title, string $counterparty, string $scope, array $rows): Agreement
    {
        return Agreement::create([
            'user_id' => $user->id, 'creator_role' => 'pemilik', 'title' => $title,
            'counterparty_name' => $counterparty, 'counterparty_phone' => self::PHONE,
            'scope' => $scope,
            'total_amount' => array_sum(array_column($rows, 1)),
            'installments' => array_map(fn (array $row) => [
                'title' => $row[0], 'amount' => $row[1], 'due_date' => today()->addDays($row[2])->toDateString(),
            ], $rows),
        ])->refresh();
    }

    private function approve(AgreementFlow $flow, ConfirmationLink $links, int $versionId): void
    {
        $token = basename(parse_url($links->issue(ConfirmationLink::KONFIRMASI_VERSI, $versionId), PHP_URL_PATH));
        $links->consume($token, ConfirmationLink::KONFIRMASI_VERSI, fn ($t) => $flow->counterpartyDecides($t, 'setuju', null, null));
    }

    private function addPhotos(TerminFlow $flow, Termin $termin, User $user): void
    {
        foreach (['sebelum', 'sesudah'] as $kind) {
            $flow->addPhoto($termin, $kind, UploadedFile::fake()->createWithContent("{$kind}.png", $this->drawTiles($kind)), $user);
        }
    }

    /** Gambar lantai keramik: "sebelum" kusam dan retak, "sesudah" rapi. */
    private function drawTiles(string $kind): string
    {
        $done = $kind === 'sesudah';
        $img = imagecreatetruecolor(800, 600);
        imagefill($img, 0, 0, $done ? 0xFAF7F2 : 0x57534E);
        for ($x = 0; $x < 800; $x += 100) {
            for ($y = 0; $y < 600; $y += 100) {
                $shade = ($x * 7 + $y * 3) % 24;
                $base = $done ? 200 + $shade : 125 + $shade;
                imagefilledrectangle($img, $x + 4, $y + 4, $x + 95, $y + 95, imagecolorallocate($img, $base, $base - 6, $base - 18));
                if (! $done && ($x + $y) % 300 === 0) {
                    imageline($img, $x + 10, $y + 4, $x + 55, $y + 50, 0x292524);
                    imageline($img, $x + 55, $y + 50, $x + 40, $y + 95, 0x292524);
                }
            }
        }
        imagefilledrectangle($img, 0, 560, 800, 600, 0x111113);
        imagestring($img, 5, 16, 572, 'GAMBAR CONTOH: '.$kind, 0xF59E0B);

        ob_start();
        imagepng($img);

        return ob_get_clean();
    }
}
