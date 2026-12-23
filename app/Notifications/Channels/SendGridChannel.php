<?php

namespace App\Notifications\Channels;

use App\Notifications\VendigoNotification;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** SendGrid v3 Mail Send API. Laravel queues this channel independently of database notifications. */
class SendGridChannel
{
    public function send(object $notifiable, VendigoNotification $notification): void
    {
        $key = (string) config('services.sendgrid.key');
        $from = (string) config('mail.from.address');
        if ($key === '' || ! filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Configure the SendGrid API key and verified sender address.');
        }

        $body = (string) ($notification->data['body'] ?? '');
        if (! empty($notification->data['url'])) {
            $body .= "\n\nOpen in Vendigo: ".$notification->data['url'];
        }

        $payload = [
            'personalizations' => [['to' => [['email' => $notifiable->email]]]],
            'from' => ['email' => $from, 'name' => (string) config('mail.from.name', 'Vendigo')],
            'subject' => (string) ($notification->data['title'] ?? 'Vendigo notification'),
            'content' => [['type' => 'text/plain', 'value' => $body !== '' ? $body : 'You have a new Vendigo notification.']],
        ];

        if (config('services.sendgrid.sandbox')) {
            $payload['mail_settings'] = ['sandbox_mode' => ['enable' => true]];
        }

        Http::withToken($key)->acceptJson()->connectTimeout(5)->timeout(15)
            ->post('https://api.sendgrid.com/v3/mail/send', $payload)
            ->throw();
    }
}
