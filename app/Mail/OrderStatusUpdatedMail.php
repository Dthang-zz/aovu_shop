<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public int $previousStatus,
        public int $newStatus,
        public ?string $note = null
    ) {}

    public function envelope(): Envelope
    {
        $orderCode = (string) ($this->order->ma_don_hang ?? '#'.$this->order->getKey());

        return new Envelope(
            subject: 'AOVU Shop — Cập nhật trạng thái đơn hàng '.$orderCode,
        );
    }

    public function content(): Content
    {
        $statuses = Order::statuses();

        return new Content(
            view: 'emails.order-status-updated',
            with: [
                'orderCode' => (string) ($this->order->ma_don_hang ?? '#'.$this->order->getKey()),
                'previousLabel' => $statuses[$this->previousStatus] ?? 'Không xác định',
                'newLabel' => $statuses[$this->newStatus] ?? 'Không xác định',
            ],
        );
    }
}
