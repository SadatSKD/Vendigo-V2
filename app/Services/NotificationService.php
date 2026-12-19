<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\VendigoNotification;
use Illuminate\Support\Collection;

/**
 * Database + real-time inbox for every notification. Critical events also request email.
 * The existing signature lets stock, offline detection, faults and other modules use one service.
 *
 *   $notifications->send($owner, 'machine.low_stock', ['title' => 'VND-0007 is low', 'body' => '...', 'url' => '...']);
 */
class NotificationService
{
    /** @param  User|iterable<User>  $to */
    public function send(User|iterable $to, string $type, array $data, bool $email = false): void
    {
        // These three kinds of event require both email and in-app delivery in Module 3.
        $email = $email || in_array($type, ['machine.low_stock', 'machine.needs_restocking', 'machine.out_of_stock', 'machine.offline', 'fault.assigned'], true);

        $users = $to instanceof User ? collect([$to]) : Collection::make($to);

        foreach ($users->filter()->unique('id') as $user) {
            $user->notify(new VendigoNotification($type, $data, $email));
        }
    }
}
