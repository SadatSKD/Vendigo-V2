<?php

use App\Models\Machine;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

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

Artisan::command('machine:token {code}', function (string $code) {
    $machine = Machine::withoutTenancy()->where('code', $code)->first();

    if (! $machine) {
        return $this->error("No machine with code {$code}.") ?? 1;
    }

    $this->info("API token for {$machine->code} (shown once, only a hash is stored):");
    $this->line($machine->issueApiToken());
    $this->line('Send it as the X-Machine-Token header to /api/v1/machines/'.$machine->code.'/...');
})->purpose('Create (or replace) the API token for a machine');

/*
| Scheduled jobs (SKELETON section 15). The commands are stubs in app/Console/Commands; the feature owners fill them in.
| Locally `composer dev` runs `php artisan schedule:work`. On a server add one cron line: * * * * * php artisan schedule:run
*/
Schedule::command('machines:detect-offline')->everyMinute()->withoutOverlapping();
Schedule::command('authority:remind')->dailyAt('08:00');
Schedule::command('authority:check-expiry')->dailyAt('00:05');
Schedule::command('restock:auto-generate')->everyFifteenMinutes()->withoutOverlapping();
