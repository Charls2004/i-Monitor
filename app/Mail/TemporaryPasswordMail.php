<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TemporaryPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $temporaryPassword;
    public string $context;
    public ?string $registeredEmail;

    /**
     * Create a new message instance.
     */
    public function __construct(string $password, string $context = 'forgot_password', ?string $registeredEmail = null)
    {
        $this->temporaryPassword = $password;
        $this->context = $context;
        $this->registeredEmail = $registeredEmail;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = $this->context === 'new_account' 
            ? 'Welcome to i-Monitor - Your Account Details' 
            : 'Your Temporary Password';

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.temporary-password',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
