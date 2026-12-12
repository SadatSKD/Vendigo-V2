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

    $this->info('Sent through "'.config('mail.default').'" to '.$to.'. Sandbox: read it at https://mailtrap.io/inboxes. Real sending: https://mailtrap.io/sending/email_logs');
})->purpose('Send a test email to check the mail setup');
