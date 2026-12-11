<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent from Stack Settings → Mail to confirm that the workspace's own SMTP server or Resend
 * account accepts mail before routines rely on it.
 */
class StackMailTest extends Mailable
{
    public function __construct(
        public readonly string $stackName,
        public readonly string $providerLabel,
        public readonly ?string $fromAddress = null,
        public readonly ?string $fromName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->fromAddress !== null ? new Address($this->fromAddress, $this->fromName) : null,
            subject: 'Test email from '.$this->stackName.' on kviqi',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.stack-mail-test',
            text: 'mail.stack-mail-test-text',
            with: [
                'stackName' => $this->stackName,
                'providerLabel' => $this->providerLabel,
            ],
        );
    }
}
