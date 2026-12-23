<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderPlacedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $confirmation
     * @param  array<string, mixed>  $customer
     */
    public function __construct(
        public array $confirmation,
        public array $customer
    ) {}

    public function envelope(): Envelope
    {
        $orderCode = (string) ($this->confirmation['order_code'] ?? '');

        return new Envelope(
            subject: 'AOVU Shop — Xác nhận đơn hàng '.$orderCode,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-placed',
        );
    }
}
