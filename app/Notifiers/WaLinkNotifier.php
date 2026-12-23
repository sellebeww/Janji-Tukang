<?php

namespace App\Notifiers;

/** Tanpa biaya API: pembuat menekan tombol kirim di WhatsApp. */
class WaLinkNotifier implements ConfirmationNotifier
{
    public function send(?string $phone, string $text): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        $digits = preg_replace('/^0|^(?=8)/', '62', $digits); // 0812... dan 812... -> 62812...

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
    }
}
