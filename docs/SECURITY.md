# Keamanan tautan dan bukti foto

Ditinjau 2026-12-23. Pihak lawan tidak punya akun, jadi **siapa pun yang memegang tautan bisa bertindak sebagai pihak lawan**. Dokumen ini mencatat perlindungan yang ada, risiko yang tersisa, dan hal yang wajib diatur saat produksi.

## Tautan konfirmasi

| Hal | Perilaku | Kode |
|---|---|---|
| Token | 48 karakter alfanumerik acak (`Str::random`). Tabel token hanya menyimpan SHA-256. | `ConfirmationLink::issue` |
| Tanda tangan | URL ditandatangani dengan `APP_KEY`. Token benar tanpa tanda tangan ditolak (403). | `routes/web.php` |
| Kedaluwarsa | 7 hari (`JANJI_TOKEN_TTL_DAYS`), diperiksa di URL dan di database. | `ConfirmationLink::resolve` |
| Sekali pakai | `used_at` diisi dalam transaksi dengan lock. Melihat halaman tidak menghabiskan tautan. | `ConfirmationLink::consume` |
| Lingkup | Satu token untuk satu tujuan dan satu target. | `ConfirmationLink::resolve` |
| Pencabutan | Membuat tautan baru mematikan tautan lama untuk target yang sama. Salah kirim? Buat tautan baru. | `ConfirmationLink::issue` |
| Rate limit | Halaman konfirmasi 10/menit per IP (`JANJI_RATE_PER_MINUTE`), foto 60/menit. Tanda tangan salah ikut dihitung. | `AppServiceProvider`, `routes/web.php` |
| Aset | Semua CSS, font, dan JavaScript dilayani dari server sendiri. Tidak ada permintaan ke pihak ketiga. | `public/vendor` |
| Header | `no-store`, `no-referrer`, `noindex`, `X-Frame-Options: DENY`. | `KonfirmasiController::noStore` |
| Penyimpanan sementara | Sesi dan job notifikasi dienkripsi karena bisa memuat URL lengkap. | `config/session.php`, `SendNotification` |

## Unggahan foto

- Hanya pemilik kesepakatan yang bisa mengunggah, maksimal 20 kali per menit per pengguna.
- Hanya JPEG, PNG, dan WebP, diperiksa dari isi file. Maksimal 10 MB, 30 megapiksel, dan 10 foto per jenis per termin.
- Setiap foto digambar ulang menjadi JPEG baru. EXIF, GPS, dan muatan yang ditempelkan ke file tidak ikut tersimpan.
- Nama file dibuat server. Nama dari klien tidak dipakai.
- File ada di `storage/app/private`. Rute `/storage` bawaan Laravel untuk disk ini dimatikan, jadi foto hanya keluar lewat controller yang memeriksa hak akses.

## Otorisasi

- Kesepakatan, termin, foto, dan pengingat diperiksa lewat `AgreementPolicy`. Bukan pemilik mendapat 404.
- Pihak lawan hanya bisa membuka foto dari termin target tokennya, selama token berlaku dan belum dipakai.
- URL memakai ULID, bukan id berurutan.
- Login dibatasi 5 percobaan. Daftar, lupa kata sandi, ganti kata sandi lewat email, dan konfirmasi kata sandi dibatasi 6 kali per menit. Pembuatan draf 10 kali per menit.

## Risiko yang tersisa

1. **Pembuat kesepakatan mengetahui tautannya.** Ia secara teknis bisa membuka tautan itu dan menyetujui atas nama pihak lawan. IP dan user agent dicatat, tetapi itu bukan bukti identitas. Menutup celah ini butuh verifikasi nomor pihak lawan, misalnya OTP.
2. **Tautan yang diteruskan tetap berlaku** sampai dipakai, kedaluwarsa, atau dicabut.
3. **Token ada di path URL**, jadi bisa tercatat di access log web server atau proxy.

Pada 2026-12-23 paket diperbarui dan `composer audit` tidak melaporkan advisory. Jalankan ulang secara berkala.

## Wajib saat produksi

- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, dan `SESSION_SECURE_COOKIE=true`.
- Jaga `APP_KEY`. Bila bocor, tanda tangan URL bisa dipalsukan. Bila diganti, tautan yang beredar mati.
- Di belakang proxy, isi `TRUSTED_PROXIES` (`config/trustedproxy.php`) dengan IP proxy itu, atau `REMOTE_ADDR` bila aplikasi hanya bisa dicapai lewat proxy. Tanpa ini semua pengunjung berbagi satu jatah rate limit dan IP yang tercatat adalah IP proxy. Jangan isi `*`: IP pengunjung jadi bisa dipalsukan lewat `X-Forwarded-For`. `X-Forwarded-Host` sengaja tidak dipercaya.
- Samarkan path `/k/` di access log (contoh Nginx ada di README).
- Jangan pakai `JANJI_NOTIFIER=log`: driver itu menulis tautan lengkap dan nomor telepon ke log.
- Atur `upload_max_filesize` minimal 10M dan `post_max_size` sedikit lebih besar. Bila PHP memakai GD bawaan (bundled), siapkan `memory_limit` 256M, karena foto 30 megapiksel butuh sekitar 120 MB saat dibuka.

## Test

```bash
php artisan test tests/Feature/Keamanan
```

Test terkait lainnya ada di `tests/Feature/Fase2/KonfirmasiTest.php` dan `tests/Feature/Fase3/TerminTest.php`.
