<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Xác nhận đơn hàng AOVU Shop</title>
</head>
<body style="font-family:Arial,sans-serif;background:#f5f7fb;padding:24px;color:#0f172a;">
    <div style="max-width:600px;margin:0 auto;background:#fff;border-radius:14px;padding:28px;border:1px solid #e2e8f0;">
        <h2 style="margin:0 0 8px;color:#1150ef;">Cảm ơn bạn đã đặt hàng tại AOVU Shop!</h2>
        <p style="margin:0 0 18px;color:#475569;font-size:14px;">
            Đơn hàng <strong>{{ $confirmation['order_code'] ?? '' }}</strong> của bạn đã được tiếp nhận.
        </p>

        <table style="width:100%;border-collapse:collapse;font-size:14px;margin-bottom:18px;">
            <tr>
                <td style="padding:8px 0;color:#64748b;">Người nhận</td>
                <td style="padding:8px 0;text-align:right;font-weight:600;">{{ $customer['ten_nguoi_nhan'] ?? '' }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0;color:#64748b;">Số điện thoại</td>
                <td style="padding:8px 0;text-align:right;">{{ $customer['sdt_nguoi_nhan'] ?? '' }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0;color:#64748b;">Địa chỉ giao hàng</td>
                <td style="padding:8px 0;text-align:right;">{{ $customer['dia_chi_nguoi_nhan'] ?? '' }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0;color:#64748b;">Phương thức thanh toán</td>
                <td style="padding:8px 0;text-align:right;">{{ $confirmation['payment_method'] ?? '' }}</td>
            </tr>
            <tr style="border-top:1px solid #e2e8f0;">
                <td style="padding:12px 0;font-weight:700;">Tổng thanh toán</td>
                <td style="padding:12px 0;text-align:right;font-weight:700;color:#1150ef;font-size:16px;">
                    {{ number_format((int) ($confirmation['total'] ?? 0), 0, ',', '.') }}₫
                </td>
            </tr>
        </table>

        <p style="margin:0;font-size:13px;color:#64748b;">
            Bạn có thể theo dõi trạng thái đơn hàng bất cứ lúc nào tại mục <strong>Lịch sử đơn hàng</strong> trên website AOVU Shop.
        </p>
    </div>
</body>
</html>
