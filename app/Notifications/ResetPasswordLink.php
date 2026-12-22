<?php
namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordLink extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $token) {}

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Definir uma nova palavra-passe')
            ->view('emails.reset-password', ['url' => self::url($notifiable->getEmailForPasswordReset(), $this->token)]);
    }

    /** Built from APP_URL, never from the request host, so a forged Host header cannot redirect the link. */
    public static function url(string $email, string $token): string
    {
        return rtrim((string) config('app.url'), '/').route('password.reset', ['token' => $token, 'email' => $email], false);
    }
}
