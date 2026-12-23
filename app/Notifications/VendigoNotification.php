<?php

namespace App\Notifications;

use App\Notifications\Channels\SendGridChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The one notification class for everything. `type` is a dotted key (machine.low_stock),
 * `data` must contain at least `title` and `body`, optionally `url`.
 */
class VendigoNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $type, public array $data, public bool $email = false) {}

    public function via(object $notifiable): array
    {
        $channels = ['database', 'broadcast'];

        if ($this->email && filled($notifiable->email)) {
            $channels[] = config('services.sendgrid.notification_driver') === 'sendgrid'
                ? SendGridChannel::class
                : 'mail';
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => $this->type] + $this->data;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->data['title'] ?? 'Vendigo notification')
            ->line($this->data['body'] ?? '');

        if (! empty($this->data['url'])) {
            $mail->action('Open in Vendigo', $this->data['url']);
        }

        return $mail;
    }
}
