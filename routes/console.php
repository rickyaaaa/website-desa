<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Buat/perbarui akun admin tanpa mengirim password asli ke server.
// {hash} = hash bcrypt cost 12 TANPA awalan "$2y$12$" (53 karakter: ./A-Za-z0-9),
// agar bisa dijalankan dari cron hPanel tanpa masalah escaping karakter "$".
Artisan::command('admin:upsert {username} {hash} {--name=Admin}', function (string $username, string $hash) {
    if (! preg_match('#^[./A-Za-z0-9]{53}$#', $hash)) {
        $this->error('Format hash tidak valid.');

        return 1;
    }

    $user = User::firstOrNew(['username' => $username]);
    $user->name = $user->name ?: $this->option('name');
    $user->setRawAttributes(array_merge($user->getAttributes(), ['password' => '$2y$12$'.$hash]));
    $user->save();

    $this->info("Akun admin '{$username}' tersimpan.");
})->purpose('Buat atau perbarui akun admin dari hash bcrypt');
