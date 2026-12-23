<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/_proxy', fn () => ['ip' => request()->ip(), 'https' => request()->isSecure(), 'host' => request()->getHost()]);
    $this->headers = [
        'X-Forwarded-For' => '6.6.6.6, 203.0.113.9',
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'jahat.test',
    ];
});

it('mengabaikan header proxy secara bawaan', function () {
    config(['trustedproxy.proxies' => null]);

    $this->get('/_proxy', $this->headers)->assertJson(['ip' => '127.0.0.1', 'https' => false, 'host' => 'localhost']);
});

it('memakai IP yang dicatat proxy, bukan IP kiriman klien atau host palsu', function () {
    config(['trustedproxy.proxies' => 'REMOTE_ADDR']);

    $this->get('/_proxy', $this->headers)->assertJson(['ip' => '203.0.113.9', 'https' => true, 'host' => 'localhost']);
});
