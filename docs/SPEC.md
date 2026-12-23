# Aturan yang tidak boleh dilanggar

Spec asli tidak pernah masuk ke repo dan tidak ada di riwayat git. Daftar ini disusun ulang pada 2026-12-23 dari kode, tes, dan [DECISIONS.md](DECISIONS.md) yang memakai nomor yang sama. Bila spec asli ditemukan, spec itu yang menang.

| No. | Aturan | Ditegakkan di | Diuji di |
|---|---|---|---|
| I1 | Uang selalu bilangan bulat rupiah. Desimal dan format ganjil ditolak, tidak ditebak. | `Rupiah::parse`, kolom `unsignedBigInteger` | `Invariants/VersionTest`, `Fase2/AlurPembuatTest` |
| I2 | Versi kesepakatan append-only dan berantai hash. Perubahan berarti versi baru dengan alasan. | `AgreementVersion`, `AgreementFlow::propose` | `Invariants/VersionTest`, `Fase4/AddendumTest` |
| I3 | Versi berlaku adalah nomor tertinggi yang disetujui pemilik dan tukang. Satu pihak saja tidak cukup. | `Agreement::effectiveVersion` | `Invariants/VersionTest`, `Fase4/AddendumTest` |
| I4 | Tautan konfirmasi: URL bertanda tangan ditambah baris di database, sekali pakai, untuk satu tujuan dan satu target. | `ConfirmationLink` | `Fase2/KonfirmasiTest` |
| I5 | Tidak diketahui. Nomor ini tidak dipakai di kode, tes, atau dokumen mana pun. | - | - |
| I6 | Foto bukti disimpan privat dan digambar ulang tanpa metadata. Waktunya waktu server. | `PhotoProcessor`, `TerminFlow::addPhoto` | `Fase3/TerminTest`, `Keamanan/TautanDanFotoTest` |
| I7 | Teks untuk pengguna tidak membuat klaim hukum: tidak menyebut catatan ini sah, mengikat, atau tanda tangan elektronik. | Semua view, teks bahasa, email, dan pesan WhatsApp | `Fase2/AlurPembuatTest` |
| I8 | Setiap keputusan pihak lawan mencatat waktu server, IP, dan user agent. | `AgreementFlow::record`, `TerminFlow::record` | `Fase2/KonfirmasiTest`, `Fase3/BelumSesuaiTest` |

Definisi I7 dan I8 diambil dari nama dan isi tesnya, jadi keduanya sudah dicakup sejak Fase 2. Catatan lama yang menyebut I7 tidak bisa dicocokkan sudah tidak berlaku.
