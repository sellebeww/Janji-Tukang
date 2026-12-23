{{-- Catatan "belum sesuai" dari pihak lawan, urut waktu. $termin (dengan confirmations) --}}
@if (($notes = $termin->confirmations->where('decision', 'tolak')->sortBy('id'))->isNotEmpty())
<section class="card card-body mb-3 {{ $termin->isDisputed() ? 'border-danger' : '' }}">
    <h2 class="h6">Catatan "belum sesuai" dari {{ $termin->agreement->counterparty_name }}</h2>
    @foreach ($notes as $n)
        <p class="mb-2"><small class="text-muted d-block">{{ $n->created_at->translatedFormat('j M Y H:i') }} WIB · {{ $n->verified_email ? 'kode email dimasukkan' : 'identitas tidak diverifikasi' }}</small>
            <span class="text-break" style="white-space: pre-line">{{ $n->note }}</span></p>
    @endforeach
</section>
@endif
