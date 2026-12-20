<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Mail\CustomerVerifyEmailMail;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\MaxExceptions;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Throwable;

#[Tries(3)]
#[Backoff([10, 60, 300])]
#[Timeout(30)]
#[MaxExceptions(3)]
#[DeleteWhenMissingModels]
class VerifyCustomerEmail extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * @return array<string, string>
     */
    public function viaQueues(): array
    {
        return [
            'mail' => (string) config('mail.queue', 'default'),
        ];
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if ($notifiable instanceof MustVerifyEmail && $notifiable->hasVerifiedEmail()) {
            return false;
        }

        return true;
    }

    public function toMail(object $notifiable): CustomerVerifyEmailMail
    {
        $expirationMinutes = $this->expirationMinutes();
        $verificationUrl = $this->verificationUrl($notifiable, $expirationMinutes);
        $customerName = $notifiable instanceof User ? $notifiable->name : 'Pelanggan';
        $userId = $notifiable instanceof User ? (int) $notifiable->getKey() : null;
        $recipientAddress = $notifiable->routeNotificationFor('mail', $this);

        $mailable = new CustomerVerifyEmailMail(
            customerName: $customerName,
            verificationUrl: $verificationUrl,
            expirationMinutes: $expirationMinutes,
            userId: $userId,
        );

        if (is_string($recipientAddress) && $recipientAddress !== '') {
            $mailable->to($recipientAddress, $customerName);
        } elseif (is_array($recipientAddress) && $recipientAddress !== []) {
            $mailable->to($recipientAddress);
        }

        return $mailable;
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Failed to deliver customer email verification notification.', [
            'notification' => self::class,
            'exception' => $exception?->getMessage(),
        ]);
    }

    protected function expirationMinutes(): int
    {
        return (int) config('auth.verification.expire', 60);
    }

    protected function verificationUrl(object $notifiable, int $expirationMinutes): string
    {
        /** @var User $notifiable */
        return URL::temporarySignedRoute(
            'portal.verification.verify',
            now()->addMinutes($expirationMinutes),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
        );
    }
}
