<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the owner that an IP address was locked out of the admin. */
class AdminLockout extends Mailable
{
    public function __construct(
        public string $ip,
        public ?string $email,
        public int $minutes,
        public int $attempts,
        public string $brand,
        public string $adminUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->brand.' admin: '.$this->ip.' was locked out');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-lockout');
    }
}
