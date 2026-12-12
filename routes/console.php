<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// php artisan mail:test you@example.com   sends one test email through the configured mailer (Mailtrap when MAIL_MAILER=mailtrap-sdk)
Artisan::command('mail:test {to : Address to send the test email to}', function (string $to) {
    Mail::raw('If you can read this, Vendigo can send email. Mailer: '.config('mail.default'), function ($message) use ($to) {
        $message->to($to)->subject('Vendigo test email');
    });

    $mailer = config('mail.default');
    $where = match ($mailer) {
        'mailtrap-sdk' => 'It is caught in your Mailtrap sandbox: https://mailtrap.io/inboxes',
        'log' => 'It was written to storage/logs/laravel.log (nothing was sent)',
        default => 'Check the inbox of '.$to.' (and spam)',
    };
    $this->info("Sent through '{$mailer}' to {$to}. {$where}.");
})->purpose('Send a test email to check the mail setup');
