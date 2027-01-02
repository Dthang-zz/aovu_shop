<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cập nhật yêu cầu đổi trả AOVU Shop</title>
</head>
<body style="font-family:Arial,sans-serif;background:#f5f7fb;padding:24px;color:#0f172a;">
    <div style="max-width:600px;margin:0 auto;background:#fff;border-radius:14px;padding:28px;border:1px solid #e2e8f0;">
        <h2 style="margin:0 0 10px;color:#1150ef;">Cập nhật yêu cầu {{ mb_strtolower($requestTypeLabel) }}</h2>
        <p style="margin:0 0 16px;color:#475569;font-size:14px;">
            Xin chào <strong>{{ $customerName }}</strong>, yêu cầu đổi/trả cho đơn hàng <strong>{{ $orderCode }}</strong> đã được cập nhật:
        </p>
        <div style="padding:14px 16px;background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;margin-bottom:16px;font-size:14px;">
            <div>Trạng thái mới: <strong style="color:#1150ef;">{{ $statusLabel }}</strong></div>
            @if (!empty($responseNote))
                <div style="margin-top:8px;color:#475569;">Phản hồi từ AOVU Shop: {{ $responseNote }}</div>
            @endif
        </div>
        <p style="margin:0;font-size:13px;color:#64748b;">
            Nếu cần hỗ trợ thêm, bạn có thể liên hệ hotline CSKH của AOVU Shop.
        </p>
    </div>
</body>
</html>
