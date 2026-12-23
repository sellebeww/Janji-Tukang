{{-- Langkah verifikasi email pihak lawan. $email (disamarkan), $kodeUrl, $formId --}}
<section class="card card-body mt-3">
    <h2 class="h6">Pastikan ini benar Anda</h2>
    <p class="small mb-2">Kode 6 angka dikirim ke <strong>{{ $email }}</strong>. Jangan berikan kode itu ke siapa pun, termasuk pembuat kesepakatan.</p>
    <form method="POST" action="{{ $kodeUrl }}">@csrf
        <button class="btn btn-outline-primary w-100">{{ session('kode_terkirim') ? 'Kirim ulang kode' : 'Kirim kode ke email saya' }}</button>
    </form>
    <label class="form-label mt-3" for="kode">Kode dari email</label>
    <input class="form-control" id="kode" name="kode" form="{{ $formId }}" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required>
</section>
