<?php

use App\Models\Termin;
use App\Models\User;
use Illuminate\Http\UploadedFile;

require_once __DIR__.'/../Fase2/Helpers.php';

/** Kesepakatan aktif (kedua pihak setuju). Mengembalikan [pemilik, agreement, termin 1]. */
function f3Aktif(): array
{
    $owner = User::factory()->create();
    [$a, $v] = f2Submitted($owner);
    test()->post(f2Url($v->id), ['decision' => 'setuju'])->assertOk();

    return [$owner, $a->fresh(), $a->termins()->first()];
}

function f3Jpeg(int $w = 40, int $h = 20, ?string $exif = null): string
{
    $im = imagecreatetruecolor($w, $h);
    imagefill($im, 0, 0, imagecolorallocate($im, 200, 80, 40));
    ob_start();
    imagejpeg($im);
    $jpeg = ob_get_clean();

    return $exif ? substr($jpeg, 0, 2).$exif.substr($jpeg, 2) : $jpeg;
}

/** Segmen APP1 EXIF minimal: Orientation + GPS (6°12'30" S). Dirakit tangan agar tes tidak butuh alat luar. */
function f3Exif(int $orientation): string
{
    $ifd0 = pack('v', 2).pack('vvVv', 0x0112, 3, 1, $orientation)."\0\0".pack('vvVV', 0x8825, 4, 1, 38).pack('V', 0);
    $gps = pack('v', 2).pack('vvV', 1, 2, 2)."S\0\0\0".pack('vvVV', 2, 5, 3, 68).pack('V', 0);
    $tiff = 'II'.pack('v', 42).pack('V', 8).$ifd0.$gps.pack('V6', 6, 1, 12, 1, 30, 1);

    return "\xFF\xE1".pack('n', 8 + strlen($tiff))."Exif\0\0".$tiff;
}

function f3ReadExif(string $bytes): array|false
{
    $s = fopen('php://temp', 'r+');
    fwrite($s, $bytes);
    rewind($s);

    return @exif_read_data($s);
}

/** File sungguhan di disk (bukan UploadedFile::fake, yang menebak mime dari ekstensi). */
function f3Upload(string $bytes, string $name = 'foto.jpg'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'jt');
    file_put_contents($path, $bytes);

    return new UploadedFile($path, $name, null, null, true);
}

function f3Post(User $u, Termin $t, string $kind, string $bytes, string $name = 'foto.jpg')
{
    return test()->actingAs($u)->post(route('termin.foto.simpan', $t), ['jenis' => $kind, 'foto' => f3Upload($bytes, $name)]);
}
