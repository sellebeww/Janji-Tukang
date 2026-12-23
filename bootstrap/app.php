<?php

use App\Exceptions\LinkException;
use App\Http\Controllers\KonfirmasiController;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Facades\URL;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alamat proxy dari config/trustedproxy.php. X-Forwarded-Host sengaja tidak dipercaya: bisa membelokkan tautan.
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // Middleware signed menolak sebelum controller jalan; tanpa ini pihak lawan hanya melihat "403 Invalid signature".
        $exceptions->render(fn (InvalidSignatureException $e, Request $request) => $request->is('k/*')
            ? KonfirmasiController::invalid(new LinkException(URL::hasCorrectSignature($request) ? 'kedaluwarsa' : 'tanda_tangan'))
            : null);
    })->create();
