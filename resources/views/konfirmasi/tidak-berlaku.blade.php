@extends('layouts.janji')
@section('title', 'Tautan tidak berlaku')
@section('content')
@php
    $msg = [
        'kedaluwarsa' => 'Tautan ini sudah kedaluwarsa.',
        'dipakai' => 'Tautan ini sudah dipakai.',
        'target' => 'Kesepakatan ini tidak lagi menunggu konfirmasi.',
        'pembuat' => 'Anda masuk sebagai pembuat kesepakatan ini.',
    ][$reason] ?? 'Tautan tidak dikenal.';
@endphp
<div class="alert alert-warning"><strong>{{ $msg }}</strong><br>{{ $reason === 'pembuat' ? 'Hanya pihak lawan yang bisa menjawab lewat tautan ini.' : 'Minta pembuat kesepakatan mengirim tautan baru.' }}</div>
@endsection
