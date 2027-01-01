<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Phản hồi liên hệ AOVU Shop</title>
</head>
<body style="font-family:Arial,sans-serif;background:#f5f7fb;padding:24px;color:#0f172a;">
    <div style="max-width:600px;margin:0 auto;background:#fff;border-radius:14px;padding:28px;border:1px solid #e2e8f0;">
        <h2 style="margin:0 0 10px;color:#1150ef;">Phản hồi từ AOVU Shop</h2>
        <p style="margin:0 0 14px;color:#475569;font-size:14px;">
            Xin chào <strong>{{ $contactMessage->full_name }}</strong>, cảm ơn bạn đã liên hệ với chúng tôi về chủ đề <strong>{{ $contactMessage->subject }}</strong>.
        </p>
        <div style="padding:14px 16px;background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;margin-bottom:16px;font-size:14px;line-height:1.6;">
            {!! nl2br(e($replyContent)) !!}
        </div>
        <p style="margin:0;font-size:13px;color:#64748b;">
            Trân trọng,<br>Đội ngũ Chăm sóc Khách hàng AOVU Shop.
        </p>
    </div>
</body>
</html>
