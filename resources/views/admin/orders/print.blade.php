<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hóa đơn {{ $order->ma_don_hang }} — {{ $settings['store_name'] ?? 'AOVU Shop' }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 0; padding: 28px; background: #f8fafc; }
        .invoice { max-width: 820px; margin: 0 auto; background: #fff; padding: 32px; border: 1px solid #e2e8f0; border-radius: 12px; }
        .head { display: flex; justify-content: space-between; border-bottom: 2px solid #0f172a; padding-bottom: 16px; margin-bottom: 20px; }
        .brand h1 { margin: 0; font-size: 24px; color: #1150ef; }
        .meta { text-align: right; font-size: 13px; line-height: 1.6; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 22px; font-size: 13px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 13px; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: 10px 8px; }
        th { background: #f1f5f9; text-align: left; font-size: 12px; text-transform: uppercase; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .totals { width: 320px; margin-left: auto; font-size: 14px; }
        .totals div { display: flex; justify-content: space-between; padding: 5px 0; }
        .grand { border-top: 2px solid #0f172a; margin-top: 8px; padding-top: 10px !important; font-weight: 700; font-size: 16px; color: #1150ef; }
        .actions { text-align: center; margin-top: 22px; }
        .btn { padding: 10px 20px; border: 0; border-radius: 8px; background: #1150ef; color: #fff; font-weight: 700; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } .invoice { border: 0; padding: 0; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="invoice">
        <div class="head">
            <div class="brand">
                <h1>{{ $settings['store_name'] ?? 'AOVU Shop' }}</h1>
                <div style="font-size:12px;color:#475569;margin-top:4px;">
                    {{ $settings['store_address'] ?? '123 Đường Cầu Giấy, Hà Nội' }}<br>
                    Hotline: {{ $settings['store_hotline'] ?? '1900 6868' }} · Email: {{ $settings['store_email'] ?? 'support@aovushop.vn' }}
                </div>
            </div>
            <div class="meta">
                <strong style="font-size:16px;">HÓA ĐƠN BÁN HÀNG</strong><br>
                Mã đơn: <strong>{{ $order->ma_don_hang }}</strong><br>
                Ngày đặt: {{ $order->ngay_dat ? \Illuminate\Support\Carbon::parse($order->ngay_dat)->format('d/m/Y H:i') : '—' }}<br>
                Trạng thái: {{ $order->status_label }}
            </div>
        </div>

        <div class="grid">
            <div>
                <strong>Thông tin khách hàng</strong><br>
                Người nhận: {{ $order->ten_nguoi_nhan ?: 'Khách hàng' }}<br>
                Điện thoại: {{ $order->sdt_nguoi_nhan ?: '—' }}<br>
                Email: {{ $order->email_nguoi_nhan ?: '—' }}<br>
                Địa chỉ: {{ $order->dia_chi_nguoi_nhan ?: '—' }}
            </div>
            <div>
                <strong>Thanh toán</strong><br>
                Phương thức: {{ $order->payment_method_name ?: 'COD' }}<br>
                Trạng thái TT: {{ $order->payment_status_label }}<br>
                @if (!empty($order->ghi_chu))
                    Ghi chú: {{ $order->ghi_chu }}
                @endif
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Sản phẩm</th>
                    <th class="text-right">Đơn giá</th>
                    <th class="text-center">SL</th>
                    <th class="text-right">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $item->ten_san_pham ?: 'Sản phẩm' }}</td>
                        <td class="text-right">{{ number_format((int) $item->don_gia, 0, ',', '.') }}₫</td>
                        <td class="text-center">{{ (int) $item->so_luong }}</td>
                        <td class="text-right">{{ number_format((int) ($item->thanh_tien ?? ((int) $item->don_gia * (int) $item->so_luong)), 0, ',', '.') }}₫</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            @if ((int) ($order->phi_van_chuyen ?? 0) > 0)
                <div><span>Phí vận chuyển</span><span>{{ number_format((int) $order->phi_van_chuyen, 0, ',', '.') }}₫</span></div>
            @endif
            @if ((int) ($order->tien_giam_gia ?? 0) > 0)
                <div><span>Giảm giá</span><span>-{{ number_format((int) $order->tien_giam_gia, 0, ',', '.') }}₫</span></div>
            @endif
            <div class="grand"><span>Tổng thanh toán</span><span>{{ number_format((int) $order->tong_tien, 0, ',', '.') }}₫</span></div>
        </div>

        <div class="actions">
            <button type="button" class="btn" onclick="window.print()">In / Lưu PDF hóa đơn</button>
        </div>
    </div>
</body>
</html>
