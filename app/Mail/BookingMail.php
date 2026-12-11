<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BookingMail extends Mailable
{
    public function __construct(public Booking $booking, public string $headline, public string $line) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "[{$this->booking->code}] {$this->headline}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.booking');
    }
}
