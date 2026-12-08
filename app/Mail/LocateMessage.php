<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Locate a member on request (#122): the e-mails of a request, with a QR code under each link
 * (the store pages of OwnTracks, the consent page) so the member can scan them from another
 * screen. The codes are embedded PNGs: mail clients show neither SVG nor data: images.
 */
class LocateMessage extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  list<array{label: string, url: string, qr: string}>  $links  qr: base64 PNG
     */
    public function __construct(
        public string $subjectLine,
        public string $bodyText,
        public array $links,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.locate', with: ['bodyText' => $this->bodyText, 'links' => $this->links]);
    }
}
