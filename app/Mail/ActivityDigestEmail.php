<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Str;

/**
 * One batched notification email or daily digest, with direct links to each task or chat and a
 * signed unsubscribe link.
 */
class ActivityDigestEmail extends Mailable
{
    /**
     * @param  list<array{kind_label: string, title: string, body: string|null, url: string}>  $items
     */
    public function __construct(
        public readonly string $recipientName,
        public readonly array $items,
        public readonly bool $isDigest,
        public readonly string $unsubscribeUrl,
        public readonly string $settingsUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine(),
        );
    }

    public function headers(): Headers
    {
        return new Headers(
            text: [
                'List-Unsubscribe' => '<'.$this->unsubscribeUrl.'>',
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.activity-digest',
            text: 'mail.activity-digest-text',
            with: [
                'recipientName' => $this->recipientName,
                'items' => $this->items,
                'isDigest' => $this->isDigest,
                'unsubscribeUrl' => $this->unsubscribeUrl,
                'settingsUrl' => $this->settingsUrl,
            ],
        );
    }

    private function subjectLine(): string
    {
        $count = count($this->items);
        $appName = (string) config('app.name', 'kviqi');

        if ($this->isDigest) {
            return $count === 1
                ? "Daily digest: 1 notification on {$appName}"
                : "Daily digest: {$count} notifications on {$appName}";
        }

        if ($count === 1) {
            return Str::squish($this->items[0]['title']);
        }

        return "{$count} new notifications on {$appName}";
    }
}
