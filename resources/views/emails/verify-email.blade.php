<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Xác thực email AOVU Shop</title>
</head>
<body style="font-family:Arial,sans-serif;background:#f5f7fb;padding:24px;color:#0f172a;">
    <div style="max-width:600px;margin:0 auto;background:#fff;border-radius:14px;padding:28px;border:1px solid #e2e8f0;">
        <h2 style="margin:0 0 10px;color:#1150ef;">Xác thực địa chỉ email của bạn</h2>
        <p style="margin:0 0 14px;color:#475569;font-size:14px;">Xin chào <strong>{{ $name }}</strong>,</p>
        <p style="margin:0 0 20px;color:#475569;font-size:14px;line-height:1.6;">
            Cảm ơn bạn đã đăng ký tài khoản tại <strong>AOVU Shop</strong>. Vui lòng nhấn vào nút bên dưới để xác thực địa chỉ email của bạn:
        </p>
        <p style="margin:0 0 22px;text-align:center;">
            <a href="{{ $url }}" style="display:inline-block;padding:12px 26px;background:#1150ef;color:#fff;text-decoration:none;border-radius:999px;font-weight:700;font-size:14px;">
                Xác thực email
            </a>
        </p>
        <p style="margin:0;font-size:12px;color:#64748b;line-height:1.5;">
            Nếu bạn không tạo tài khoản tại AOVU Shop, bạn có thể bỏ qua email này.
        </p>
    </div>
</body>
</html>
