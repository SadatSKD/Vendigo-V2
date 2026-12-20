<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email sent to a new operator: their ID and a link to choose a password. */
class OperatorInvited extends Notification
{
    public function __construct(
        private string $companyName,
        private string $userCode,
        private string $token,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return (new MailMessage)
            ->subject("You have been added as a {$this->companyName} operator on Vendigo")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->companyName} added you as an operator on Vendigo.")
            ->line("Your operator ID is: {$this->userCode}")
            ->line('Choose your password to activate your account, then log in with your ID.')
            ->action('Set your password', $url)
            ->line('This link expires soon. If it does, ask your company to resend the invitation.');
    }
}
