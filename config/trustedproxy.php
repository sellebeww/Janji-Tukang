<?php

return [
    // Dibaca middleware TrustProxies bawaan Laravel. Kosong = tidak percaya proxy mana pun.
    // REMOTE_ADDR = percaya hanya peer langsung. Hindari "*": IP pengunjung jadi bisa dipalsukan lewat X-Forwarded-For.
    'proxies' => env('TRUSTED_PROXIES'),
];
