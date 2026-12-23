@extends('layouts.janji')
@section('title', 'Cek pekerjaan')
@section('content')
@include('partials.errors')
@php use App\Support\Rupiah; @endphp
<p>{{ $termin->agreement->user->name }} mencatat bahwa pekerjaan berikut sudah selesai. Silakan cek fotonya.</p>
@include('partials.belum-sesuai')
<article class="card shadow-sm">
    <div class="card-body">
        <h1 class="h5">{{ $termin->title }}</h1>
        <p class="text-muted mb-3">{{ $termin->agreement->title }} · {{ Rupiah::format($termin->amount) }}</p>
        @foreach (['sebelum' => 'Foto sebelum', 'sesudah' => 'Foto sesudah'] as $kind => $label)
            <h2 class="h6">{{ $label }}</h2>
            <div class="row g-2 mb-3">
                @foreach ($photos->where('kind', $kind) as $p)
                    <div class="col-6"><a href="{{ $p['url'] }}"><img class="img-fluid rounded" src="{{ $p['url'] }}" alt="{{ $label }}" loading="lazy"></a>@if ($p['isNew'])<small class="text-muted d-block">Foto baru</small>@endif</div>
                @endforeach
            </div>
        @endforeach
    </div>
</article>
@if ($isCreator)
<div class="alert alert-info mt-3">Anda masuk sebagai pembuat kesepakatan ini. Hanya pihak lawan yang bisa menjawab lewat tautan ini.</div>
@else
@if ($email)
    @include('partials.kode-email', ['formId' => 'form-konfirmasi'])
@endif
<form method="POST" action="{{ $url }}" id="form-konfirmasi" class="d-grid gap-2 mt-3">
    @csrf
    <div>
        <label class="form-label" for="note">Apa yang belum sesuai?</label>
        <textarea class="form-control" id="note" name="note" rows="3" maxlength="1000" aria-describedby="note-help">{{ old('note') }}</textarea>
        <div class="form-text" id="note-help">Wajib diisi bila Anda menekan "Belum sesuai". Catatan ini dibaca pembuat kesepakatan dan tidak bisa diubah lagi.</div>
    </div>
    <button name="decision" value="setuju" class="btn btn-success btn-lg">Pekerjaan sudah sesuai</button>
    <button name="decision" value="tolak" class="btn btn-outline-secondary btn-lg">Belum sesuai</button>
</form>
<p class="small text-muted mt-3">Saat Anda menekan tombol, kami mencatat waktu, alamat IP, dan jenis perangkat Anda. <a href="{{ route('privasi') }}">Selengkapnya</a>. Tautan ini hanya bisa dipakai sekali.</p>
@endif
@endsection
