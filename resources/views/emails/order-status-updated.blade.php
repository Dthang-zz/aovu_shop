<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cập nhật đơn hàng AOVU Shop</title>
</head>
<body style="font-family:Arial,sans-serif;background:#f5f7fb;padding:24px;color:#0f172a;">
    <div style="max-width:600px;margin:0 auto;background:#fff;border-radius:14px;padding:28px;border:1px solid #e2e8f0;">
        <h2 style="margin:0 0 10px;color:#1150ef;">Cập nhật trạng thái đơn hàng {{ $orderCode }}</h2>
        <p style="margin:0 0 16px;color:#475569;font-size:14px;">
            Xin chào <strong>{{ $order->ten_nguoi_nhan ?? 'Quý khách' }}</strong>, đơn hàng của bạn vừa được cập nhật trạng thái:
        </p>
        <div style="padding:14px 16px;background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;margin-bottom:16px;font-size:14px;">
            <div>Trạng thái trước đó: <strong>{{ $previousLabel }}</strong></div>
            <div style="margin-top:6px;">Trạng thái hiện tại: <strong style="color:#1150ef;">{{ $newLabel }}</strong></div>
            @if (!empty($note))
                <div style="margin-top:8px;color:#475569;">Ghi chú: {{ $note }}</div>
            @endif
        </div>
        <p style="margin:0;font-size:13px;color:#64748b;">
            Cảm ơn bạn đã mua sắm tại AOVU Shop!
        </p>
    </div>
</body>
</html>
