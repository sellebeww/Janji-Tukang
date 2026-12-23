{{-- $c: VersionConfirmation, $agreement --}}
<li>{{ ucfirst($c->party) }}: {{ $c->decision === 'setuju' ? 'setuju' : 'minta perubahan' }}, {{ $c->created_at->translatedFormat('j M Y H:i') }} WIB
    @if ($c->party === $agreement->counterpartyRole())
        <br><span class="text-muted">{{ $c->verified_email ? 'Kode email dimasukkan: '.$c->verified_email : 'Identitas tidak diverifikasi (hanya lewat tautan)' }}</span>
    @endif
    @if ($c->note)<br><strong>Catatan:</strong> <span style="white-space: pre-line;">{{ $c->note }}</span>@endif</li>
