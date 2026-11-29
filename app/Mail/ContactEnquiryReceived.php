<?php

namespace App\Mail;

use App\Enums\ContactSubject;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * An enquiry from the public contact form, delivered to the company inbox.
 * Replying in the mail client answers the person who sent it.
 */
class ContactEnquiryReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $name,
        public string $email,
        public ?string $phone,
        public ?string $organisation,
        public ContactSubject $topic,
        public string $body,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->email, $this->name)],
            subject: 'Website enquiry: '.$this->topic->label().' — '.$this->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.contact-enquiry',
        );
    }
}
