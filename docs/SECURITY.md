# Keamanan tautan dan bukti foto

Ditinjau 2026-12-23. Pihak lawan tidak punya akun, jadi **bila email pihak lawan tidak diisi, siapa pun yang memegang tautan bisa bertindak sebagai pihak lawan**. Bila diisi, tautan saja tidak cukup. Dokumen ini mencatat perlindungan yang ada, risiko yang tersisa, dan hal yang wajib diatur saat produksi.

## Tautan konfirmasi

| Hal | Perilaku | Kode |
|---|---|---|
| Token | 48 karakter alfanumerik acak (`Str::random`). Tabel token hanya menyimpan SHA-256. | `ConfirmationLink::issue` |
| Tanda tangan | URL ditandatangani dengan `APP_KEY`. Token benar tanpa tanda tangan ditolak (403). | `routes/web.php` |
| Kedaluwarsa | 7 hari (`JANJI_TOKEN_TTL_DAYS`), diperiksa di URL dan di database. Keduanya menampilkan halaman "Tautan ini sudah kedaluwarsa" (410). | `ConfirmationLink::resolve`, `bootstrap/app.php` |
| Sekali pakai | `used_at` diisi dalam transaksi dengan lock. Melihat halaman tidak menghabiskan tautan. | `ConfirmationLink::consume` |
| Lingkup | Satu token untuk satu tujuan dan satu target. | `ConfirmationLink::resolve` |
| Pencabutan | Membuat tautan baru mematikan tautan lama untuk target yang sama. Salah kirim? Buat tautan baru. | `ConfirmationLink::issue` |
| Rate limit | Halaman konfirmasi 10/menit per IP (`JANJI_RATE_PER_MINUTE`), foto 60/menit. Tanda tangan salah ikut dihitung. | `AppServiceProvider`, `routes/web.php` |
| Aset | Semua CSS, font, dan JavaScript dilayani dari server sendiri. Tidak ada permintaan ke pihak ketiga. | `public/vendor` |
| Header | `no-store`, `no-referrer`, `noindex`, `X-Frame-Options: DENY`. | `KonfirmasiController::noStore` |
| Penyimpanan sementara | Sesi dan job notifikasi dienkripsi karena bisa memuat URL lengkap. | `config/session.php`, `SendNotification` |

## Verifikasi pihak lawan

| Hal | Perilaku | Kode |
|---|---|---|
| Pembuat menjawab sendiri | Akun pembuat yang sedang masuk ditolak (403) saat menjawab atau meminta kode. | `KonfirmasiController::rejectCreator` |
| Kode email | Bila email pihak lawan diisi, setuju, menolak, menutup termin, dan menjawab "belum sesuai" butuh kode 6 angka yang hanya dikirim ke email itu. Pembuat tidak pernah melihat kodenya. | `ConfirmationLink::sendCode` |
| Batas tebakan | Kode berlaku 10 menit dan mati setelah 5 kali salah. Maksimal 5 kode per jam per alamat email. | `ConfirmationLink::codeMatches` |
| Penyimpanan | Hanya hash bcrypt. Hash mengikat kode ke alamat email, jadi mengganti email mematikan kode lama. | `confirmation_tokens.otp_hash` |
| Penguncian email | Email bisa diperbaiki sampai kedua pihak setuju pertama kali, lalu terkunci. Email pembuat sendiri ditolak. | `AgreementFlow::setCounterpartyEmail` |
| Catatan | Email yang diverifikasi tersimpan di konfirmasi. Tanpa email, riwayat menampilkan "Identitas tidak diverifikasi". | `verified_email` |

## Unggahan foto

- Hanya pemilik kesepakatan yang bisa mengunggah, maksimal 20 kali per menit per pengguna.
- Hanya JPEG, PNG, dan WebP, diperiksa dari isi file. Maksimal 10 MB, 30 megapiksel, dan 10 foto per jenis per termin.
- Setiap foto digambar ulang menjadi JPEG baru. EXIF, GPS, dan muatan yang ditempelkan ke file tidak ikut tersimpan.
- Nama file dibuat server. Nama dari klien tidak dipakai.
- Foto yang sudah dijawab "belum sesuai" tidak bisa dihapus pembuat, supaya bukti yang dipersoalkan tetap ada.
- File ada di `storage/app/private`. Rute `/storage` bawaan Laravel untuk disk ini dimatikan, jadi foto hanya keluar lewat controller yang memeriksa hak akses.

## Otorisasi

- Kesepakatan, termin, foto, dan pengingat diperiksa lewat `AgreementPolicy`. Bukan pemilik mendapat 404.
- Pihak lawan hanya bisa membuka foto dari termin target tokennya, selama token berlaku dan belum dipakai.
- URL memakai ULID, bukan id berurutan.
- Login dibatasi 5 percobaan. Daftar, lupa kata sandi, ganti kata sandi lewat email, dan konfirmasi kata sandi dibatasi 6 kali per menit. Pembuatan draf 10 kali per menit.

## Risiko yang tersisa

1. **Email diisi oleh pembuat.** Kode membuktikan bahwa penjawab menguasai email itu, bukan siapa orangnya. Pembuat yang memakai email kedua miliknya masih bisa menyetujui sendiri, tetapi alamat itu tercatat permanen dan bisa ditunjukkan saat ada sengketa. OTP lewat SMS punya batasan yang sama, karena nomornya juga diisi pembuat.
2. **Email pihak lawan boleh kosong**, karena tidak semua tukang memakai email. Untuk kesepakatan seperti itu, pembuat yang keluar dari akunnya masih bisa membuka tautan dan menjawab sendiri. Riwayat menandainya.
3. **Tautan yang diteruskan tetap berlaku** sampai dipakai, kedaluwarsa, atau dicabut.
4. **Token ada di path URL**, jadi bisa tercatat di access log web server atau proxy.

Pada 2026-12-23 paket diperbarui dan `composer audit` tidak melaporkan advisory. `composer audit` dan `npm audit` dijalankan CI di setiap push.

## Wajib saat produksi

- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, dan `SESSION_SECURE_COOKIE=true`.
- Jaga `APP_KEY`. Bila bocor, tanda tangan URL bisa dipalsukan. Bila diganti, tautan yang beredar mati.
- Di belakang proxy, isi `TRUSTED_PROXIES` (`config/trustedproxy.php`) dengan IP proxy itu, atau `REMOTE_ADDR` bila aplikasi hanya bisa dicapai lewat proxy. Tanpa ini semua pengunjung berbagi satu jatah rate limit dan IP yang tercatat adalah IP proxy. Jangan isi `*`: IP pengunjung jadi bisa dipalsukan lewat `X-Forwarded-For`. `X-Forwarded-Host` sengaja tidak dipercaya.
- Atur pengirim email sungguhan (`MAIL_*`). Dengan `MAIL_MAILER=log`, kode konfirmasi dan tautan lupa kata sandi hanya masuk log dan tidak pernah sampai.
- Samarkan path `/k/` di access log (contoh Nginx ada di README).
- Jangan pakai `JANJI_NOTIFIER=log`: driver itu menulis tautan lengkap dan nomor telepon ke log.
- Atur `upload_max_filesize` minimal 10M dan `post_max_size` sedikit lebih besar. Bila PHP memakai GD bawaan (bundled), siapkan `memory_limit` 256M, karena foto 30 megapiksel butuh sekitar 120 MB saat dibuka.

## Test

```bash
php artisan test tests/Feature/Keamanan
```

Test terkait lainnya ada di `tests/Feature/Fase2/KonfirmasiTest.php` dan `tests/Feature/Fase3/TerminTest.php`.
