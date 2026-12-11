<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * An email from a routine: its answer to the addresses it delivers to, or one its run wrote with
 * `send_email`. It comes from kviqi's own address with the owner as Reply-To, its Markdown body
 * is rendered with raw HTML stripped, and its footer says who sent it for whom. An email to the
 * owner alone carries a signed link to pause the routine. `SendRoutineEmail` sends it.
 */
class RoutineEmail extends Mailable
{
    public function __construct(
        public readonly string $subjectLine,
        public readonly string $body,
        public readonly string $agentName,
        public readonly string $ownerName,
        public readonly string $ownerEmail,
        public readonly string $routineName,
        public readonly ?string $pauseUrl,
        public readonly ?string $fromAddress = null,
        public readonly ?string $fromName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->fromAddress !== null ? new Address($this->fromAddress, $this->fromName) : null,
            replyTo: [new Address($this->ownerEmail, $this->ownerName)],
            subject: Str::squish($this->subjectLine),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.routine-email',
            text: 'mail.routine-email-text',
            with: [
                'html' => new HtmlString(self::renderMarkdown($this->body)),
                'text' => $this->body,
                'footer' => $this->footer(),
                'pauseUrl' => $this->pauseUrl,
            ],
        );
    }

    /**
     * Markdown as safe HTML: raw HTML is stripped and unsafe links are dropped, since an agent
     * wrote it from what it read.
     */
    public static function renderMarkdown(string $markdown): string
    {
        return Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    private function footer(): string
    {
        return "Sent by agent {$this->agentName} for {$this->ownerName}, from the routine ".Str::squish($this->routineName).' on kviqi.';
    }
}
