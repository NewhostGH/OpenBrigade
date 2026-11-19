<?php

/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A rendered notification (HTML document + text part) from ob_mail_queue.
 * Sent synchronously by the SendQueuedMail job, which owns the queueing.
 */
class NotificationMail extends Mailable
{
    public function __construct(
        public string $subjectLine,
        public string $htmlDocument,
        public string $plain,
        public ?string $fromName = null,
        public ?string $fromEmail = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
            from: $this->fromEmail !== null
                ? new Address($this->fromEmail, $this->fromName ?? (string) config('mail.from.name'))
                : null,
        );
    }

    public function content(): Content
    {
        return new Content(htmlString: $this->htmlDocument, text: 'mail.notification-text', with: ['plain' => $this->plain]);
    }
}
