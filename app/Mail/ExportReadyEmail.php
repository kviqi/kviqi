<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the person who started an export that its zip is ready, with a signed download link that
 * still needs them signed in, or that building it failed. `BuildExportJob` sends it.
 */
class ExportReadyEmail extends Mailable
{
    public function __construct(
        public readonly string $stackName,
        public readonly bool $isPersonal,
        public readonly ?string $downloadUrl,
        public readonly ?string $expiresOn,
        public readonly ?string $error = null,
        public readonly ?string $fromAddress = null,
        public readonly ?string $fromName = null,
    ) {}

    public function envelope(): Envelope
    {
        $what = $this->isPersonal ? 'Your data export' : 'The export of '.$this->stackName;

        return new Envelope(
            from: $this->fromAddress !== null ? new Address($this->fromAddress, $this->fromName) : null,
            subject: $this->downloadUrl !== null ? "{$what} is ready" : "{$what} failed",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.export-ready',
            text: 'mail.export-ready-text',
            with: [
                'stackName' => $this->stackName,
                'isPersonal' => $this->isPersonal,
                'downloadUrl' => $this->downloadUrl,
                'expiresOn' => $this->expiresOn,
                'error' => $this->error,
            ],
        );
    }
}
