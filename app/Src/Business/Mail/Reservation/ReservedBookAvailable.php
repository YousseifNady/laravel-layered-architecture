<?php

namespace App\Src\Business\Mail\Reservation;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReservedBookAvailable extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        private string $bookTitle,
        private string $expiresAt
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Reserved book available: {$this->bookTitle}",
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: sprintf(
                '<p>The book "%s" is available until %s.</p>',
                e($this->bookTitle),
                e($this->expiresAt)
            ),
        );
    }
}
