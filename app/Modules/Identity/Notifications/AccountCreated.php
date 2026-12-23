<?php

namespace App\Modules\Identity\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email di benvenuto inviata alla creazione di un account.
 *
 * Per sicurezza la password temporanea NON è inclusa: la comunica chi ha creato
 * l'account, e al primo accesso l'utente deve sostituirla.
 * In sviluppo l'email arriva in Mailpit; nella demo pubblica il mailer è "log",
 * quindi non viene inviata realmente.
 * Viene inviata in modo sincrono: le code verranno attivate con le notifiche (passo 7).
 */
class AccountCreated extends Notification
{
    /**
     * Canali di invio.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Contenuto dell'email.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('identity.mail.account_created.subject'))
            ->greeting(__('identity.mail.account_created.greeting'))
            ->line(__('identity.mail.account_created.line_created'))
            ->line(__('identity.mail.account_created.line_password'))
            ->action(__('identity.mail.account_created.action'), (string) config('app.frontend_url', config('app.url')));
    }
}
