<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class OrderConfirmedMail extends Mailable
{
    /**
     * @param  object  $order  Dòng `don_hangs`.
     * @param  Collection<int, object>  $chiTietDonHangs  Các dòng `chi_tiet_don_hangs` của đơn.
     */
    public function __construct(
        public object $order,
        public Collection $chiTietDonHangs,
        public ?string $paymentMethodName = null,
        public ?string $orderUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Xác nhận đơn hàng #'.$this->order->ma_don_hang.' - '.config('app.name'),
        );
    }

    public function content(): Content
    {
        $order = $this->order;
        $promotionDiscount = (int) ($order->tien_giam_khuyen_mai ?? 0);
        $voucherDiscount = isset($order->tien_giam_voucher)
            ? (int) $order->tien_giam_voucher
            : max(0, (int) ($order->tien_giam ?? 0) - $promotionDiscount);

        return new Content(
            view: 'emails.orders.confirmed',
            with: [
                'subtotal' => max(0, (int) ($order->tien_hang ?? 0) - $promotionDiscount),
                'voucherDiscount' => $voucherDiscount,
                'isPaid' => (int) ($order->trang_thai_thanh_toan ?? 0) === Order::PAYMENT_PAID,
            ],
        );
    }
}
