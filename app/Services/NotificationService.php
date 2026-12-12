<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\VendigoNotification;
use Illuminate\Support\Collection;

/**
 * Skeleton default: in-app (database) notification, optional queued email.
 * Member 2 (M2-3) adds broadcasting, preferences and the bell/inbox UI. Keep the signature.
 *
 *   $notifications->send($owner, 'machine.low_stock', ['title' => 'VND-0007 is low', 'body' => '...', 'url' => '...']);
 */
class NotificationService
{
    /** @param  User|iterable<User>  $to */
    public function send(User|iterable $to, string $type, array $data, bool $email = false): void
    {
        $users = $to instanceof User ? collect([$to]) : Collection::make($to);

        foreach ($users->filter()->unique('id') as $user) {
            $user->notify(new VendigoNotification($type, $data, $email));
        }
    }
}
