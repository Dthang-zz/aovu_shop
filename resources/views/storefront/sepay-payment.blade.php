@extends('layouts.client')
@section('title', 'Thanh toán SePay')
@section('eyebrow', 'AOVU / THANH TOÁN AN TOÀN')
@section('page_heading', 'Quét mã để thanh toán')
@section('page_subtitle', 'Hệ thống sẽ tự xác nhận khi SePay nhận được giao dịch hợp lệ.')
@section('content')
<div style="max-width:760px;margin:35px auto 70px;padding:24px;background:#fff;border:1px solid #e6ebf4;border-radius:20px;text-align:center">
    <div style="font-size:13px;color:#64748b">Số tiền cần chuyển</div>
    <div style="font-size:34px;font-weight:800;color:#164de0;margin:8px 0 18px">{{ number_format((int)$intent->amount,0,',','.') }}₫</div>
    <img src="{{ $qrUrl }}" alt="VietQR SePay" style="width:min(100%,340px);border:1px solid #e5e7eb;border-radius:14px">
    <div style="margin:18px auto;padding:16px;background:#f8fafc;border-radius:12px;max-width:440px;text-align:left;line-height:1.9;font-size:14px">
        <div><strong>Ngân hàng:</strong> {{ $bank['bank_name'] }}</div>
        <div><strong>Số tài khoản:</strong> {{ $bank['account_number'] }}</div>
        <div><strong>Chủ tài khoản:</strong> {{ $bank['account_name'] }}</div>
        <div><strong>Nội dung chuyển khoản:</strong> <code style="font-size:16px;color:#164de0;font-weight:800">{{ $intent->reference_code }}</code></div>
        <button type="button" onclick="navigator.clipboard.writeText(@js($intent->reference_code))" style="border:0;background:#eaf0ff;color:#164de0;padding:7px 12px;border-radius:8px">Sao chép nội dung</button>
    </div>
    <div id="payment-status" style="padding:12px;border-radius:10px;background:#fff7e6;color:#9a6700;font-size:13px">Đang chờ ngân hàng xác nhận giao dịch…</div>
    <p style="font-size:12px;color:#64748b;margin-top:12px">Không sửa nội dung chuyển khoản. Không đóng trang nếu bạn muốn theo dõi trạng thái tự động.</p>
    <a href="{{ $intent->purpose === 'wallet_topup' ? route('wallet.index') : route('account.orders.index') }}" style="display:inline-block;margin-top:12px;color:#164de0">Quay lại tài khoản</a>
</div>
<script>
(() => { const url = @json(route('sepay.status', $intent->reference_code)); const el = document.getElementById('payment-status'); let tries = 0; const poll = async () => { try { const r = await fetch(url, {headers:{Accept:'application/json'}}); const d = await r.json(); if (d.status === 'paid') { el.textContent = 'Thanh toán thành công!'; el.style.background='#ecfdf3'; el.style.color='#067647'; if (@json($intent->purpose) === 'wallet_topup') setTimeout(()=>location.href=@json(route('wallet.index')),1200); else setTimeout(()=>location.href=@json(route('account.orders.index')),1200); return; } } catch(e) {} if (++tries < 180) setTimeout(poll, 3000); }; poll(); })();
</script>
@endsection
