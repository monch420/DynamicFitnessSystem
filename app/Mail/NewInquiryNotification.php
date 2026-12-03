<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NewInquiryNotification extends Mailable
{
    public function __construct(public Inquiry $inquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "🏋️ New 1-Day Pass Inquiry: {$this->inquiry->full_name} ({$this->inquiry->goal})");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.new-inquiry');
    }
}
