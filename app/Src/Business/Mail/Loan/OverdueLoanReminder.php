<?php

namespace App\Src\Business\Mail\Loan;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OverdueLoanReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        private string $bookTitle,
        private string $dueAt
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Overdue Loan Reminder: {$this->bookTitle}",
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: sprintf(
                '<p>The book "%s" was due at %s and is overdue.</p>',
                e($this->bookTitle),
                e($this->dueAt)
            ),
        );
    }
}
