<?php

namespace App\Mail;

use App\Models\ReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReturnRequestStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ReturnRequest $returnRequest,
        public string $orderCode,
        public string $customerName,
        public int $newStatus,
        public ?string $responseNote = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'AOVU Shop — Cập nhật yêu cầu đổi/trả đơn hàng '.$this->orderCode,
        );
    }

    public function content(): Content
    {
        $statuses = ReturnRequest::statuses();

        return new Content(
            view: 'emails.return-request-status',
            with: [
                'statusLabel' => $statuses[$this->newStatus] ?? 'Đang xử lý',
                'requestTypeLabel' => $this->returnRequest->requestTypeLabel(),
            ],
        );
    }
}
