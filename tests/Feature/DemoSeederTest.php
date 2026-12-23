<?php

use App\Models\Agreement;
use App\Models\ReminderLog;
use App\Models\TerminPhoto;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

it('mengisi contoh untuk tiap tahap dan aman dijalankan dua kali', function () {
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(Agreement::orderBy('id')->pluck('status')->all())->toBe(['draft', 'menunggu_konfirmasi', 'aktif']);

    $active = Agreement::where('status', 'aktif')->sole();
    expect($active->termins()->pluck('status')->all())->toBe(['selesai', 'bukti_lengkap', 'menunggu'])
        ->and($active->effectiveVersion()->number)->toBe(1)
        ->and($active->pendingVersion()->number)->toBe(2)
        ->and(ReminderLog::count())->toBe(1);

    expect(TerminPhoto::count())->toBe(4);
    TerminPhoto::pluck('path')->each(fn (string $path) => Storage::disk('local')->assertExists($path));
});

it('tidak memakai kata sandi dari README di production', function () {
    $this->app['env'] = 'production';

    app(DemoSeeder::class)->setContainer($this->app)->__invoke();

    expect(Hash::check('password', User::sole()->password))->toBeFalse();
});
