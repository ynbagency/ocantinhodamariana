<?php
namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInvited extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $token, public string $role, public string $inviter) {}

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Convite para o backoffice d\'O Cantinho da Mariana')
            ->view('emails.invitation', ['url' => self::url($this->token), 'role' => User::ROLES[$this->role], 'inviter' => $this->inviter]);
    }

    public static function url(string $token): string
    {
        return rtrim((string) config('app.url'), '/').route('invitation.show', ['token' => $token], false);
    }
}
