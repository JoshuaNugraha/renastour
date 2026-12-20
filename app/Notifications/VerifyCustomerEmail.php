<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyCustomerEmail extends Notification
{
    public const int EXPIRATION_MINUTES = 60;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $verificationUrl = $this->verificationUrl($notifiable);
        $customerName = $notifiable instanceof User ? $notifiable->name : 'Pelanggan';

        return (new MailMessage)
            ->subject('Verifikasi Email Akun Renas Tour')
            ->view('emails.customer-verify-email', [
                'customerName' => $customerName,
                'verificationUrl' => $verificationUrl,
                'expirationMinutes' => self::EXPIRATION_MINUTES,
            ]);
    }

    protected function verificationUrl(object $notifiable): string
    {
        /** @var User $notifiable */
        return URL::temporarySignedRoute(
            'portal.verification.verify',
            now()->addMinutes(self::EXPIRATION_MINUTES),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
        );
    }
}
