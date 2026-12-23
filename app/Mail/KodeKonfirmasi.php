<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tidak diantrekan: kode mentah tidak boleh tersimpan di tabel jobs, dan pihak lawan sedang menunggu di halaman. */
class KodeKonfirmasi extends Mailable
{
    public function __construct(public string $code, public string $agreementTitle, public string $creatorName, public int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kode konfirmasi Janji Tukang');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.kode-konfirmasi');
    }
}
