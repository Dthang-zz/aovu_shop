<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Xác nhận đơn hàng #{{ $order->ma_don_hang }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f5f7;font-family:Arial,Helvetica,sans-serif;color:#333;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f7;padding:24px 0;">
    <tr>
        <td align="center">
            <table width="640" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:8px;overflow:hidden;max-width:100%;">
                <tr>
                    <td style="background:#212529;color:#fff;padding:20px 28px;font-size:20px;font-weight:bold;">
                        {{ config('app.name') }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px;">
                        <h2 style="margin:0 0 8px;font-size:20px;">Cảm ơn bạn đã đặt hàng!</h2>
                        <p style="margin:0 0 20px;line-height:1.5;">
                            Xin chào <strong>{{ $order->ten_nguoi_nhan }}</strong>, đơn hàng của bạn đã được ghi nhận. Dưới đây là thông tin chi tiết.
                        </p>

                        <table width="100%" cellpadding="6" cellspacing="0" style="font-size:14px;margin-bottom:20px;">
                            <tr>
                                <td width="35%" style="color:#777;">Mã đơn hàng</td>
                                <td><strong>#{{ $order->ma_don_hang }}</strong></td>
                            </tr>
                            <tr>
                                <td style="color:#777;">Ngày đặt</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($order->ngay_dat)->format('d/m/Y H:i') }}</td>
                            </tr>
                            <tr>
                                <td style="color:#777;">Người nhận</td>
                                <td>{{ $order->ten_nguoi_nhan }}</td>
                            </tr>
                            <tr>
                                <td style="color:#777;">Số điện thoại</td>
                                <td>{{ $order->sdt_nguoi_nhan }}</td>
                            </tr>
                            <tr>
                                <td style="color:#777;">Địa chỉ giao hàng</td>
                                <td>{{ $order->dia_chi_nguoi_nhan }}</td>
                            </tr>
                            @if (filled($order->ghi_chu ?? null))
                                <tr>
                                    <td style="color:#777;">Ghi chú</td>
                                    <td>{{ $order->ghi_chu }}</td>
                                </tr>
                            @endif
                        </table>

                        <table width="100%" cellpadding="8" cellspacing="0" style="font-size:14px;border-collapse:collapse;">
                            <thead>
                                <tr style="background:#f1f3f5;text-align:left;">
                                    <th style="border-bottom:1px solid #dee2e6;">Sản phẩm</th>
                                    <th style="border-bottom:1px solid #dee2e6;text-align:center;">SL</th>
                                    <th style="border-bottom:1px solid #dee2e6;text-align:right;">Đơn giá</th>
                                    <th style="border-bottom:1px solid #dee2e6;text-align:right;">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($chiTietDonHangs as $item)
                                    <tr>
                                        <td style="border-bottom:1px solid #eee;">{{ $item->ten_san_pham }}</td>
                                        <td style="border-bottom:1px solid #eee;text-align:center;">{{ (int) $item->so_luong }}</td>
                                        <td style="border-bottom:1px solid #eee;text-align:right;">{{ number_format((float) $item->don_gia, 0, ',', '.') }}₫</td>
                                        <td style="border-bottom:1px solid #eee;text-align:right;">{{ number_format((float) $item->thanh_tien, 0, ',', '.') }}₫</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <table width="100%" cellpadding="6" cellspacing="0" style="font-size:14px;margin-top:16px;">
                            <tr>
                                <td align="right" style="color:#777;">Tạm tính</td>
                                <td width="150" align="right">{{ number_format($subtotal, 0, ',', '.') }}₫</td>
                            </tr>
                            <tr>
                                <td align="right" style="color:#777;">Giảm giá voucher</td>
                                <td align="right">-{{ number_format($voucherDiscount, 0, ',', '.') }}₫</td>
                            </tr>
                            <tr>
                                <td align="right" style="color:#777;">Phí vận chuyển</td>
                                <td align="right">
                                    {{ (int) ($order->phi_van_chuyen ?? 0) > 0 ? number_format((float) $order->phi_van_chuyen, 0, ',', '.').'₫' : 'Miễn phí' }}
                                </td>
                            </tr>
                            <tr>
                                <td align="right"><strong>Tổng thanh toán</strong></td>
                                <td align="right" style="font-size:18px;color:#d63384;">
                                    <strong>{{ number_format((float) $order->tong_tien, 0, ',', '.') }}₫</strong>
                                </td>
                            </tr>
                        </table>

                        <table width="100%" cellpadding="6" cellspacing="0" style="font-size:14px;margin-top:12px;">
                            <tr>
                                <td width="35%" style="color:#777;">Phương thức thanh toán</td>
                                <td>{{ $paymentMethodName ?: 'Không xác định' }}</td>
                            </tr>
                            <tr>
                                <td style="color:#777;">Trạng thái thanh toán</td>
                                <td><strong>{{ $isPaid ? 'Đã thanh toán' : 'Chưa thanh toán' }}</strong></td>
                            </tr>
                        </table>

                        @if ($orderUrl)
                            <p style="text-align:center;margin:28px 0 8px;">
                                <a href="{{ $orderUrl }}" style="background:#0d6efd;color:#fff;text-decoration:none;padding:12px 24px;border-radius:6px;font-weight:bold;display:inline-block;">
                                    Xem chi tiết đơn hàng
                                </a>
                            </p>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="background:#f1f3f5;color:#777;padding:16px 28px;font-size:12px;text-align:center;">
                        Email này được gửi tự động từ {{ config('app.name') }}. Vui lòng không trả lời trực tiếp.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
