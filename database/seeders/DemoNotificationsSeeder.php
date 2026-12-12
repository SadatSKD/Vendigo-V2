<?php

namespace Database\Seeders;

use App\Models\User;
use App\Notifications\VendigoNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * In-app notifications for the bell and inbox (database/data/demo_notifications.json).
 * Idempotent: only rows it created (data.demo = true) are replaced.
 */
class DemoNotificationsSeeder extends Seeder
{
    public function run(): void
    {
        $rows = json_decode(file_get_contents(database_path('data/demo_notifications.json')), true)['notifications'];
        $users = User::all();

        DB::transaction(function () use ($rows, $users) {
            DB::table('notifications')->where('data', 'like', '%"demo":true%')->delete();

            foreach ($rows as $row) {
                $user = $users->first(fn ($u) => $u->email === $row['to'] || $u->user_code === $row['to']);
                if (! $user) {
                    continue;
                }
                $at = now()->subHours($row['hours_ago']);
                DB::table('notifications')->insert([
                    'id' => (string) Str::uuid(),
                    'type' => VendigoNotification::class,
                    'notifiable_type' => $user->getMorphClass(),
                    'notifiable_id' => $user->id,
                    'data' => json_encode(['type' => $row['type'], 'title' => $row['title'], 'body' => $row['body'], 'url' => $row['url'], 'demo' => true]),
                    'read_at' => $row['read'] ? $at->copy()->addMinutes(30) : null,
                    'created_at' => $at, 'updated_at' => $at,
                ]);
            }
        });
    }
}
