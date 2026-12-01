<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('aisy:2fa-off {email}', function (string $email) {
    User::where('email', $email)->firstOrFail()->forceFill([
        'two_factor_secret' => null,
        'two_factor_recovery_codes' => null,
        'two_factor_last_step' => null,
    ])->save();
    $this->info('Verificación en dos pasos desactivada.');
})->purpose('Acceso de emergencia: quita la verificación en dos pasos de una cuenta');
