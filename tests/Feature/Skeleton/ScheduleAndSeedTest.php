<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Scheduling\Schedule;

test('the four scheduled jobs are on the schedule and their stub commands run', function () {
    $scheduled = collect(app(Schedule::class)->events())->map(fn ($e) => $e->command)->implode("\n");

    foreach (['machines:detect-offline', 'authority:remind', 'authority:check-expiry', 'restock:auto-generate'] as $command) {
        expect($scheduled)->toContain($command);
        $this->artisan($command)->assertSuccessful();
    }
});

test('the seeded world has every kind of login and unread notifications', function () {
    $this->seed(DatabaseSeeder::class);

    foreach (['admin@vendigo.test', 'pran@vendigo.test', 'akij@vendigo.test', 'nadia@vendigo.test'] as $email) {
        expect(User::where('email', $email)->exists())->toBeTrue($email);
    }
    expect(User::where('user_code', 'rahim4821')->exists())->toBeTrue();

    $admin = User::where('email', 'admin@vendigo.test')->first();
    expect($admin->unreadNotifications()->count())->toBeGreaterThan(0);
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('data-notification-count', false);
});
