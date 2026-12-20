<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CustomerVerifyEmailMail extends Mailable
{
    public function __construct(
        public readonly string $customerName,
        public readonly string $verificationUrl,
        public readonly int $expirationMinutes,
        public readonly ?int $userId = null,
    ) {}

    public function envelope(): Envelope
    {
        $metadata = [];

        if ($this->userId !== null) {
            $metadata['user_id'] = (string) $this->userId;
        }

        return new Envelope(
            subject: 'Verifikasi Email Akun Renas Tour',
            tags: ['customer-email-verification'],
            metadata: $metadata,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.customer-verify-email',
            text: 'emails.customer-verify-email-text',
            with: [
                'customerName' => $this->customerName,
                'verificationUrl' => $this->verificationUrl,
                'expirationMinutes' => $this->expirationMinutes,
            ],
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
