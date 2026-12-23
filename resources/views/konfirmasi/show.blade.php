@extends('layouts.janji')
@section('title', 'Cek kesepakatan')
@section('content')
@include('partials.errors')
@if ($diff)
<p>Pembuat kesepakatan mengusulkan perubahan. Sebelum Anda setuju, kesepakatan yang lama tetap berlaku.</p>
@include('partials.perubahan', ['diff' => $diff, 'reason' => $version->reason, 'versus' => $base ? 'versi '.$base->number.' yang berlaku' : 'versi sebelumnya'])
@else
<p>Silakan cek catatan kesepakatan ini.</p>
@endif
@include('partials.summary')
@if ($isCreator)
<div class="alert alert-info mt-3">Anda masuk sebagai pembuat kesepakatan ini. Hanya pihak lawan yang bisa menjawab lewat tautan ini.</div>
@else
@if ($email)
    @include('partials.kode-email', ['formId' => 'form-konfirmasi'])
@endif
<form method="POST" action="{{ $url }}" id="form-konfirmasi" class="d-grid gap-2 mt-3">
    @csrf
    <div>
        <label class="form-label" for="note">Apa yang perlu diubah? (boleh kosong)</label>
        <textarea class="form-control" id="note" name="note" rows="3" maxlength="1000" aria-describedby="note-help">{{ old('note') }}</textarea>
        <div class="form-text" id="note-help">Catatan ini hanya dikirim bila Anda menekan "Ada yang perlu diubah".</div>
    </div>
    <button name="decision" value="setuju" class="btn btn-success btn-lg">Saya setuju</button>
    <button name="decision" value="tolak" class="btn btn-outline-secondary btn-lg">Ada yang perlu diubah</button>
</form>
<p class="small text-muted mt-3">Saat Anda menekan tombol, kami mencatat waktu, alamat IP, dan jenis perangkat Anda. <a href="{{ route('privasi') }}">Selengkapnya</a>. Tautan ini hanya bisa dipakai sekali.</p>
@endif
@endsection
