@extends('layouts.janji')
@section('title', 'Privasi')
@section('content')
<h1 class="h4">Privasi</h1>
<p>Saat pihak lawan menjawab lewat tautan (setuju, meminta perubahan, pekerjaan sudah sesuai, atau belum sesuai), kami mencatat:</p>
<ul>
    <li>waktu konfirmasi,</li>
    <li>alamat IP,</li>
    <li>jenis peramban/perangkat (user agent),</li>
    <li>catatan yang ditulis saat meminta perubahan atau menjawab "belum sesuai",</li>
    <li>alamat email yang diverifikasi dengan kode, bila pembuat mengisi email pihak lawan.</li>
</ul>
<p>Data ini hanya dipakai sebagai catatan bahwa konfirmasi terjadi. Kami tidak menjual atau membagikannya. Nomor WhatsApp hanya dipakai untuk menyiapkan pesan. Email pihak lawan hanya dipakai untuk mengirim kode konfirmasi. Email pembuat dipakai untuk urusan akun dan kabar saat pihak lawan menjawab.</p>
<p>Foto bukti disimpan tanpa data lokasi dan hanya bisa dibuka oleh pembuat kesepakatan dan pemegang tautan konfirmasi yang masih berlaku.</p>
@if (config('janji.drafter') === 'llm')
<p>Bila Anda memakai "Dari cerita", isi cerita dikirim ke layanan AI Anthropic untuk disusun menjadi draf.</p>
@endif
<p>Aplikasi ini mencatat kesepakatan bersama dua pihak dan bukan nasihat hukum.</p>
@endsection
