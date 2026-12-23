@extends('layouts.janji')
@section('title', $s['title'])
@section('content')
@php $label = ['draft' => 'Draf', 'menunggu_konfirmasi' => 'Menunggu konfirmasi pihak lawan', 'aktif' => 'Aktif: kedua pihak sudah setuju', 'perlu_diubah' => 'Pihak lawan meminta perubahan', 'selesai' => 'Selesai: semua termin sudah dikonfirmasi kedua pihak']; @endphp
<p class="badge text-bg-secondary no-print">{{ $label[$agreement->status] ?? $agreement->status }}</p>
@include('partials.errors')
@include('partials.summary')

@if ($agreement->isDraft())
    <div class="no-print d-grid gap-2 mt-3">
        <form method="POST" action="{{ route('agreements.submit', $agreement) }}">@csrf
            <button class="btn btn-primary btn-lg w-100">Ajukan ke pihak lawan</button>
        </form>
        <a class="btn btn-outline-secondary" href="{{ route('wizard.lingkup', $agreement) }}">Ubah isian</a>
    </div>
@endif

@if (in_array($agreement->status, ['aktif', 'selesai']) && $pending && $pending->number > 1)
    <div class="mt-3">
        <h2 class="h6">Usulan perubahan menunggu pihak lawan</h2>
        <p class="small">Versi {{ $pending->number }} (kode {{ $pending->code() }}). Sebelum pihak lawan setuju, versi {{ $s['version_no'] }} tetap berlaku.</p>
        @include('partials.perubahan', ['diff' => $pendingDiff, 'reason' => $pending->reason, 'versus' => 'versi '.$s['version_no'].' yang berlaku'])
    </div>
@endif

@if ($emailEditable)
    <form method="POST" action="{{ route('agreements.email', $agreement) }}" class="card card-body mt-3 no-print">
        @csrf @method('PUT')
    <div class="mb-3">
        <label class="form-label" for="counterparty_email">Email pihak lawan (boleh kosong, disarankan)</label>
        <input class="form-control" type="email" id="counterparty_email" name="counterparty_email" maxlength="255" value="{{ old('counterparty_email', $agreement->counterparty_email) }}" aria-describedby="counterparty-email-help">
        <div class="form-text" id="counterparty-email-help">Bila diisi, pihak lawan harus memasukkan kode yang dikirim ke email ini sebelum setuju. Tanpa email, catatan ditandai "identitas tidak diverifikasi".</div>
    </div>
        <button class="btn btn-outline-secondary">Simpan email</button>
    </form>
@elseif ($agreement->isDraft() && $agreement->counterparty_email)
    <p class="small text-muted mt-2">Kode konfirmasi akan dikirim ke {{ $agreement->counterparty_email }}.</p>
@endif

@if ($pending && $agreement->status !== 'draft')
    <div class="no-print mt-3">
        @if (session('tautan'))
            <div class="card card-body border-success mb-2">
                <p class="mb-2">Tautan hanya tampil sekali. Kirim sekarang:</p>
                @if (session('wa'))
                    <a class="btn btn-success btn-lg mb-2" href="{{ session('wa') }}" target="_blank" rel="noopener">Kirim lewat WhatsApp</a>
                @endif
                <input class="form-control" readonly value="{{ session('tautan') }}" onfocus="this.select()" aria-label="Tautan konfirmasi">
            </div>
        @endif
        <form method="POST" action="{{ route('agreements.link', $agreement) }}">@csrf
            <button class="btn btn-outline-primary w-100">Buat tautan konfirmasi baru</button>
        </form>
    </div>
@endif

@if (in_array($agreement->status, ['aktif', 'perlu_diubah']))
    <a class="btn btn-outline-primary w-100 mt-3 no-print" href="{{ route('addendum.create', $agreement) }}">Ubah kesepakatan</a>
@endif
@unless ($agreement->isDraft())
    <a class="btn btn-link w-100 no-print" href="{{ route('agreements.riwayat', $agreement) }}">Riwayat versi</a>
@endunless

@if (in_array($agreement->status, ['aktif', 'selesai']))
    <h2 class="h6 mt-4">Termin dan bukti pekerjaan</h2>
    @include('partials.timeline', ['agreement' => $agreement, 'termins' => $termins])
@endif

@if ($confirmations->isNotEmpty())
    <h2 class="h6 mt-4">Riwayat konfirmasi</h2>
    <ul class="list-unstyled small">
        @foreach ($confirmations as $c)
            @include('partials.konfirmasi')
        @endforeach
    </ul>
@endif
<button class="btn btn-outline-secondary mt-3 no-print" onclick="window.print()">Cetak</button>
@endsection
