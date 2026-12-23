<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Kabar untuk pembuat. Isi catatan tidak ikut: email akun belum tentu terverifikasi, jadi catatan hanya dibaca setelah masuk. */
class JawabanPihakLawan extends Mailable
{
    public function __construct(public string $counterpartyName, public string $agreementTitle, public string $answer, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Ada jawaban untuk kesepakatan Anda di Janji Tukang');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.jawaban-pihak-lawan');
    }
}
