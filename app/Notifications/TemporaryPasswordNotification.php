<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emails a freshly generated password after "Forgot password".
 * Sent right away (not queued): the account's password has already changed,
 * so the student must get it now, and a failure must roll that change back.
 */
class TemporaryPasswordNotification extends Notification
{
    public function __construct(public string $password) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $login = rtrim(config('app.frontend_url', 'http://localhost:5173'), '/').'/login';

        return (new MailMessage)
            ->subject('ពាក្យសម្ងាត់ថ្មីរបស់អ្នក | Your new password – St. Paul Institute')
            ->view(['emails.temporary-password', 'emails.temporary-password-text'], [
                'name' => $notifiable->name ?: 'Student',
                'email' => $notifiable->email,
                'password' => $this->password,
                'loginUrl' => $login,
            ]);
    }
}
