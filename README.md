<div align="center">

<img src="docs/banner.png" alt="Janji Tukang: dari obrolan di teras jadi kesepakatan yang tercatat" width="100%">

<br>

Catatan kesepakatan kerja renovasi kecil antara pemilik rumah dan tukang atau mandor: lingkup, harga, termin bayar, dan foto bukti pekerjaan. Semuanya tercatat berdua dan tidak bisa diubah diam-diam.

![Laravel](https://img.shields.io/badge/Laravel-13-111113?style=flat-square&logo=laravel&logoColor=F59E0B)
![PHP](https://img.shields.io/badge/PHP-8.4-111113?style=flat-square&logo=php&logoColor=F59E0B)
![MySQL](https://img.shields.io/badge/MySQL-111113?style=flat-square&logo=mysql&logoColor=F59E0B)
![Vite](https://img.shields.io/badge/Vite-8-111113?style=flat-square&logo=vite&logoColor=F59E0B)
![Tailwind](https://img.shields.io/badge/Tailwind-3-111113?style=flat-square&logo=tailwindcss&logoColor=F59E0B)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-111113?style=flat-square&logo=bootstrap&logoColor=F59E0B)
![Pest](https://img.shields.io/badge/Pest-181%20uji-F59E0B?style=flat-square&labelColor=111113)
![Pihak lawan](https://img.shields.io/badge/pihak%20lawan-tanpa%20akun-16A34A?style=flat-square&labelColor=111113)

**[Masalah](#masalah)** · **[Tampilan](#tampilan)** · **[Fitur](#fitur-utama)** · **[Alur](#alur)** · **[Demo lokal](#demo-lokal)** · **[Deploy](#deploy)** · **[Arsitektur](#arsitektur-singkat)** · **[Batasan](#batasan)**

</div>

---

## Masalah

Kesepakatan renovasi kecil biasanya lisan. Lingkup, harga, dan jadwal bayar jadi kabur, lalu berubah tanpa catatan. Ujungnya sengketa "dulu bilangnya apa".

Janji Tukang memberi kedua pihak satu catatan bersama. Pihak lawan **tidak perlu daftar akun**: cukup buka tautan dari WhatsApp.

> [!IMPORTANT]
> Ini catatan bersama dua pihak, bukan nasihat hukum. Aplikasi tidak memegang uang.

## Tampilan

Dirancang mobile-first karena pemakainya kebanyakan membuka dari ponsel. Palet diambil dari logo: **arang** `#111113` seperti lengan jaket, **amber** `#F59E0B` seperti helm proyek, **hijau** `#16A34A` seperti centang persetujuan, dan **krem** `#FAF7F2` seperti kertas kesepakatan.

<table>
<tr>
<td align="center" width="25%"><img src="docs/screenshots/00-landing.png" alt="Landing"><br><sub><b>Landing</b><br>cara kerja dalam tiga langkah</sub></td>
<td align="center" width="25%"><img src="docs/screenshots/07-login.png" alt="Masuk"><br><sub><b>Masuk</b></sub></td>
<td align="center" width="25%"><img src="docs/screenshots/01-daftar.png" alt="Daftar kesepakatan"><br><sub><b>Beranda</b><br>ringkasan dan status</sub></td>
<td align="center" width="25%"><img src="docs/screenshots/02-wizard.png" alt="Wizard"><br><sub><b>Wizard 3 langkah</b></sub></td>
</tr>
<tr>
<td align="center"><img src="docs/screenshots/03-kesepakatan.png" alt="Kesepakatan aktif"><br><sub><b>Kesepakatan aktif</b><br>termin dan bukti</sub></td>
<td align="center"><img src="docs/screenshots/04-termin-bukti.png" alt="Foto bukti"><br><sub><b>Foto sebelum dan sesudah</b></sub></td>
<td align="center"><img src="docs/screenshots/05-riwayat.png" alt="Riwayat versi"><br><sub><b>Riwayat versi</b><br>dan addendum</sub></td>
<td align="center"><img src="docs/screenshots/06-pihak-lawan.png" alt="Pihak lawan"><br><sub><b>Pihak lawan</b><br>tanpa akun</sub></td>
</tr>
</table>

## Fitur utama

- **Wizard 3 langkah**: lingkup, harga, termin. Atau tulis cerita bebas, lalu tinjau draf yang dihasilkan (mode `manual` atau `llm`).
- **Persetujuan lewat tautan WhatsApp**: pihak lawan menerima tautan bertanda tangan, tanpa akun, lalu menyetujui atau meminta perubahan disertai catatan. Tautan dipakai sekali dan punya masa berlaku.
- **Kode email untuk pihak lawan** (opsional): bila emailnya diisi, tautan saja tidak cukup. Pihak lawan memasukkan kode yang hanya dikirim ke emailnya, jadi pembuat tidak bisa menyetujui sendiri dengan tautan itu.
- **Versi append-only berantai hash**: versi lama tidak pernah disunting. Setiap perubahan adalah **addendum** (versi baru) yang juga perlu disetujui kedua pihak.
- **Termin dan bukti foto**: tiap termin butuh foto sebelum dan sesudah. Foto dibuat ulang tanpa EXIF (lokasi tidak bocor) dan terkunci setelah konfirmasi pertama.
- **Konfirmasi dua pihak**: termin selesai hanya bila pemilik dan tukang sama-sama konfirmasi. Waktu dan jejak tercatat di server.
- **Jawaban "belum sesuai"**: pihak lawan bisa menolak menutup termin dengan catatan wajib. Catatan dan foto yang dipersoalkan tersimpan permanen, pembuat menambah foto perbaikan, lalu kedua pihak konfirmasi lagi.
- **Pengingat jatuh tempo**: command harian menandai termin yang jatuh tempo, pembuat menekan tombol untuk mengirim pengingat lewat WhatsApp. Tidak ada kirim otomatis.
- **Cetak**: ringkasan kesepakatan dan riwayat konfirmasi bisa dicetak. Navigasi disembunyikan dan animasi dimatikan saat cetak.

## Alur

1. Pembuat (pemilik atau tukang) mengisi wizard, lalu mengajukan **versi 1**. Pembuat otomatis setuju.
2. Pihak lawan membuka tautan dan menyetujui atau meminta perubahan.
3. Bila kedua pihak setuju, kesepakatan **aktif** dan termin hidup dibuat.
4. Tiap termin: foto sebelum + sesudah, lalu konfirmasi kedua pihak, lalu selesai. Bila pihak lawan menjawab "belum sesuai", putaran konfirmasi diulang.
5. Perubahan = addendum. Versi berlaku adalah versi tertinggi yang disetujui kedua pihak. Addendum yang ditolak tidak menggeser versi berlaku, jadi kesepakatan tetap aktif.

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> menunggu_konfirmasi: ajukan versi 1
    menunggu_konfirmasi --> aktif: pihak lawan setuju
    menunggu_konfirmasi --> perlu_diubah: pihak lawan minta perubahan
    perlu_diubah --> menunggu_konfirmasi: versi baru diajukan
    aktif --> aktif: addendum disetujui atau ditolak
    aktif --> selesai: semua termin dikonfirmasi berdua
    selesai --> [*]
```

## Demo lokal

Prasyarat: PHP 8.4 (dengan `gd`, `exif`, `pdo_sqlite`), Composer, dan Node.js. Demo memakai SQLite, jadi MySQL tidak perlu disiapkan.

```bash
composer install
npm install && npm run build               # wajib: halaman login, daftar, dan profil memakai aset Vite
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed --class=DemoSeeder
php artisan serve
```

Buka `http://localhost:8000`, lalu masuk dengan `demo@janjitukang.test` / `password`. Semua data karangan, dan foto buktinya gambar yang dibuat kode.

| Kesepakatan contoh | Status | Yang bisa dicoba |
|---|---|---|
| Perbaikan talang bocor | draf | Melanjutkan wizard lalu mengajukan |
| Cat ulang pagar depan | menunggu konfirmasi | Menyetujui atau meminta perubahan sebagai tukang |
| Keramik kamar mandi | aktif | Termin selesai, termin dengan bukti lengkap, addendum yang menunggu, dan pengingat |

Seeder mencetak tiga tautan pihak lawan. Buka di jendela penyamaran, dengan host yang sama dengan `APP_URL` saat seeder dijalankan, karena tautan ditandatangani untuk host itu. Tiap tautan hanya bisa dipakai sekali untuk konfirmasi. Tautan baru bisa dibuat dari halaman kesepakatan atau termin.

Seeder tidak menambah data bila akun demo sudah ada. Untuk mengulang dari awal, jalankan `php artisan migrate:fresh --seed --seeder=DemoSeeder`. **Perintah itu menghapus seluruh isi database.**

### Pengembangan

Untuk memakai MySQL seperti di produksi, buat database `janji_tukang`, lalu atur `DB_*` di `.env`. Tes selalu butuh database MySQL `janji_tukang_test`.

```bash
npm run dev                                # Vite me-refresh otomatis
php artisan schedule:work                  # pengingat harian 07:00 (atau: php artisan janji:pengingat)
php artisan queue:work                     # hanya bila memakai driver sms / whatsapp_api
```

### Pengaturan

Ada di `config/janji.php`.

| Env | Bawaan | Fungsi |
|---|---|---|
| `JANJI_NOTIFIER` | `wa_link` | Cara kirim pesan: `wa_link`, `log`, `sms`, `whatsapp_api` |
| `JANJI_TOKEN_TTL_DAYS` | `7` | Masa berlaku tautan konfirmasi |
| `JANJI_RATE_PER_MINUTE` | `10` | Batas permintaan per menit |
| `JANJI_REMINDER_DAYS` | `2` | Berapa hari sebelum jatuh tempo pengingat muncul |
| `JANJI_DRAFTER` | `manual` | Pembuat draf dari cerita: `manual` atau `llm` |
| `TRUSTED_PROXIES` | kosong | Proxy yang dipercaya (`config/trustedproxy.php`). Isi `REMOTE_ADDR` hanya bila aplikasi selalu di belakang proxy |
| `ANTHROPIC_API_KEY`, `JANJI_LLM_MODEL` | kosong, `claude-sonnet-5-5` | Dipakai hanya bila `JANJI_DRAFTER=llm`. Tanpa kunci, draf jatuh ke `manual` |

Draf AI belum pernah diuji dengan kunci API sungguhan. Setelah mengisi kunci di `.env`, cek dengan perintah ini. Setiap panggilan ditagih ke akun Anthropic Anda.

```bash
php artisan tinker --execute 'dump((new App\Drafting\LlmDrafter)->draft("Pasang keramik kamar mandi 6 m2, total 3,5 juta, DP 1 juta."));'
```

## Deploy

Belum ada demo publik. Ganti `<domain-anda>` dengan domain milik Anda. Image Railway dibangun dan dijalankan di CI (lihat [Railway](#railway)), tetapi belum pernah dipasang di akun Railway sungguhan. Catatan Render disusun dari dokumentasi resminya.

> [!IMPORTANT]
> CI menjalankan `composer audit` dan `npm audit` di setiap push. Pastikan keduanya hijau sebelum membuka aplikasi ke publik, dan baca daftar wajib produksi di [docs/SECURITY.md](docs/SECURITY.md).

Yang dibutuhkan di semua tempat:

- PHP 8.4 dengan `gd`, `exif`, `mbstring`, dan `pdo_mysql`, ditambah MySQL.
- **Penyimpanan permanen untuk `storage/app/private`.** Foto bukti disimpan di sana. Tanpa disk permanen, foto hilang setiap deploy. Cadangkan folder ini bersama database.
- Satu proses penjadwal untuk pengingat harian. Queue worker hanya perlu bila memakai driver `sms` / `whatsapp_api`.
- `APP_KEY` yang tetap. Buat sekali dengan `php artisan key:generate --show`. Bila diganti, semua tautan yang beredar mati.

```ini
APP_NAME="Janji Tukang"
APP_ENV=production
APP_DEBUG=false
APP_KEY=                        # hasil key:generate --show, jangan di-commit
APP_URL=https://<domain-anda>
APP_LOCALE=id
DB_CONNECTION=mysql
SESSION_SECURE_COOKIE=true
MAIL_MAILER=smtp                # wajib: kode konfirmasi dan lupa kata sandi dikirim lewat email
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
```

### VPS (Nginx + PHP-FPM)

```bash
git clone https://github.com/sellebeww/Janji-Tukang.git /var/www/janji-tukang
cd /var/www/janji-tukang
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env            # lalu isi nilai di atas dan DB_*
php artisan key:generate        # hanya saat pemasangan pertama
php artisan migrate --force
php artisan optimize
sudo chown -R www-data:www-data storage bootstrap/cache
```

Konfigurasi Nginx. Sesuaikan lokasi socket PHP-FPM, lalu pasang HTTPS, misalnya dengan Certbot.

```nginx
# Path /k/ memuat token konfirmasi, jadi tidak ditulis ke access log.
map $request_uri $catat_akses {
    ~^/k/   0;
    default 1;
}

server {
    listen 80;
    server_name <domain-anda>;
    root /var/www/janji-tukang/public;
    index index.php;
    client_max_body_size 12M;
    access_log /var/log/nginx/janji-tukang.log combined if=$catat_akses;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
```

Di `php.ini` milik FPM, atur `upload_max_filesize = 10M`, `post_max_size = 12M`, dan `memory_limit = 256M`. Untuk penjadwal, tambahkan ke crontab `www-data`:

```cron
* * * * * cd /var/www/janji-tukang && php artisan schedule:run >> /dev/null 2>&1
```

Biarkan `TRUSTED_PROXIES` kosong bila Nginx menerima pengunjung langsung. Untuk memperbarui: `git pull`, lalu ulangi `composer install`, `npm ci && npm run build`, `migrate --force`, dan `optimize`.

### Railway

Railway membangun proyek Laravel dengan [Railpack](https://railpack.com/languages/php). Migrasi dan `optimize` dijalankan setiap kali aplikasi mulai.

Workflow [`railway-image.yml`](.github/workflows/railway-image.yml) membangun image dengan Railpack dan variabel di bawah, menjalankannya bersama MySQL, lalu memeriksa halaman, aset, ekstensi PHP, penyimpanan foto, dan jadwal pengingat. Domain, volume, dan proxy Railway sendiri belum diuji.

> [!WARNING]
> Paket Free, Trial, dan Hobby [memblokir SMTP](https://docs.railway.com/networking/outbound-networking). Di paket itu pakai layanan email dengan API HTTPS, misalnya Resend. Paketnya sudah terpasang: verifikasi domain pengirim di Resend, lalu isi `MAIL_MAILER=resend`, `RESEND_API_KEY`, dan `MAIL_FROM_ADDRESS` dengan alamat di domain itu. `MAIL_HOST` dan kawan-kawannya tidak perlu.

1. Buat proyek dari repo GitHub ini, lalu tambahkan layanan MySQL.
2. Di layanan aplikasi, isi variabel di atas, ditambah:

   ```ini
   DB_URL=${{MySQL.MYSQL_URL}}
   RAILPACK_PHP_EXTENSIONS=gd,exif
   LOG_CHANNEL=stderr
   TRUSTED_PROXIES=REMOTE_ADDR
   ```

   `MySQL` adalah nama layanan database. Sesuaikan bila namanya berbeda.
3. Pasang **volume** ke layanan aplikasi dengan mount path `/app/storage/app/private`.
4. Di **Settings > Networking**, buat domain, isi `APP_URL` dengan domain itu, lalu deploy ulang.
5. Buat layanan kedua dari repo yang sama untuk penjadwal. Pakai variabel yang sama dan start command `php artisan schedule:work`. Layanan ini tidak perlu domain atau volume.

Setelah jalan, setujui satu kesepakatan uji dan cek kolom `ip` di tabel `version_confirmations`. Bila isinya bukan IP Anda, rantai proxy lebih dari satu lapis dan `TRUSTED_PROXIES` perlu disesuaikan.

### Render

Render [tidak mendukung PHP secara native](https://render.com/docs/language-support), jadi butuh `Dockerfile`, yang belum ada di repo ini. MySQL juga harus dijalankan sebagai [private service](https://render.com/docs/deploy-mysql), dan [disk permanen](https://render.com/docs/disks) untuk foto hanya ada di layanan berbayar. Untuk proyek ini, VPS atau Railway lebih sederhana.

### Mengisi data demo di server

```bash
php artisan db:seed --class=DemoSeeder --force
```

Jalankan hanya di server khusus demo, bukan yang berisi data pengguna. Saat `APP_ENV=production`, seeder membuat kata sandi acak dan mencetaknya sekali di terminal. Di Railway, jalankan di dalam container (`railway ssh`) supaya foto masuk ke volume.

## Arsitektur singkat

Laravel 13, Blade, MySQL, Pest. Logika bisnis ada di `app/Services` (`AgreementFlow`, `TerminFlow`, `ConfirmationLink`, `ReminderService`). Pengiriman pesan lewat `ConfirmationNotifier` (`wa_link`, `log`, `sms`, `whatsapp_api`). Draf otomatis lewat `AgreementDrafter` (`manual`, `llm`).

```mermaid
erDiagram
    users ||--o{ agreements : membuat
    agreements ||--o{ agreement_versions : "append-only"
    agreement_versions ||--o{ version_confirmations : "pemilik/tukang"
    agreement_versions ||--o{ confirmation_tokens : tautan
    agreements ||--o{ termins : "salinan versi berlaku"
    termins ||--o{ termin_photos : bukti
    termins ||--o{ termin_confirmations : "pemilik/tukang"
    termins ||--o{ reminder_log : "unik per termin+jenis"
```

### Lapisan tampilan

| Bagian | Teknologi | Berkas |
|---|---|---|
| Halaman aplikasi dan pihak lawan | Blade + Bootstrap 5 (di-vendor di `public/vendor`) | `resources/views/layouts/janji.blade.php` |
| Login, daftar, profil | Blade + Tailwind via Vite (bawaan Breeze) | `layouts/guest.blade.php`, `layouts/app.blade.php` |
| Tema merek (warna, tombol, kartu, gerak) | CSS biasa tanpa build | `public/css/janji.css` |
| Timeline termin | React 18 UMD di-vendor, dengan fallback Blade tanpa JS | `public/js/timeline.js` |
| Teks Indonesia untuk login, validasi, dan email | Berkas bahasa Laravel | `lang/id.json`, `lang/id/` |
| Font Plus Jakarta Sans | WOFF2 di-vendor (lisensi OFL) | `public/vendor/plus-jakarta-sans/` |
| Logo | PNG | `public/img/` |

Gerak (muncul bertahap, tombol berputar saat kirim) otomatis mati bila pengguna memilih *reduced motion*.

## Menguji

```bash
php artisan test
```

181 tes memakai MySQL `janji_tukang_test`. Tidak ada tes yang memanggil layanan luar (HTTP difake). Vite dimatikan di `TestCase`, jadi tes tidak butuh `npm run build`. Itu juga berarti tes tidak memeriksa tampilan.

## Keputusan

Aturan yang tidak boleh dilanggar (I1 sampai I8) ada di [docs/SPEC.md](docs/SPEC.md). Keputusan lengkap di [docs/DECISIONS.md](docs/DECISIONS.md). Keamanan tautan dan foto: [docs/SECURITY.md](docs/SECURITY.md). Ringkas: versi append-only + hash; status versi diturunkan dari konfirmasi; versi berlaku = tertinggi yang disetujui kedua pihak; foto dibuat ulang tanpa EXIF; tautan hanya tampil sekali; pengingat tidak otomatis terkirim.

## Batasan

- Hash mendeteksi, tidak mencegah, perubahan lewat SQL mentah (tidak ada trigger DB).
- Kode versi adalah penanda integritas internal, bukan tanda tangan elektronik.
- Jawaban pihak lawan, termasuk "belum sesuai", dikabarkan ke email pembuat bila `MAIL_*` sudah diatur. Email yang gagal terkirim tidak dicoba ulang, jadi beranda dan halaman termin tetap acuannya.
- Pengingat butuh pembuat menekan tombol. Driver `sms`/`whatsapp_api` hanya kerangka, nonaktif, belum ada klien.
- Kode email membuktikan penguasaan alamat email, bukan identitas orangnya, dan email itu diisi pembuat. Tanpa email, identitas pihak lawan tidak diverifikasi dan riwayat menandainya. Lihat [docs/SECURITY.md](docs/SECURITY.md).
- Akun yang punya kesepakatan yang sudah diajukan tidak bisa dihapus, karena catatannya milik dua pihak.

## Author & License

Created by Vassel Goleyu. Copyright (c) 2026 Vassel Goleyu. All rights reserved. Lihat [LICENSE](LICENSE).
