@extends('layouts.client')

@section('title', 'Kết quả thanh toán VNPay - AOVU Shop')
@section('eyebrow', 'AOVU / THANH TOÁN')
@section('page_heading', 'Thanh toán VNPay chưa hoàn tất')
@section('page_subtitle', 'Vui lòng kiểm tra thông tin đơn hàng và thử lại nếu cần.')

@push('styles')
    @include('partials.storefront-bootstrap')
@endpush

@section('content')
    <div class="card storefront-card mx-auto text-center" style="max-width:640px;border-radius:16px;">
        <div class="card-body py-5 px-4">
            <i class="fas fa-exclamation-circle text-danger mb-3" style="font-size:3rem;"></i>
            <h1 class="h3 font-weight-bold mb-2">Thanh toán VNPay chưa hoàn tất</h1>
            <p class="text-muted mb-3">{{ $message }}</p>

            @if (!empty($order))
                <div class="border rounded p-3 mb-4 text-left bg-light">
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Mã đơn hàng:</span>
                        <strong>{{ $order->ma_don_hang }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Số tiền cần thanh toán:</span>
                        <strong class="text-danger">{{ number_format((int) round((float) $order->tong_tien), 0, ',', '.') }}₫</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Trạng thái thanh toán:</span>
                        <span class="badge badge-warning">{{ \App\Models\Order::paymentStatusLabel((int) $order->trang_thai_thanh_toan) }}</span>
                    </div>
                </div>
            @endif

            @if (!empty($transaction))
                <div class="border rounded p-3 mb-4 text-left">
                    <div class="font-weight-bold mb-2">Chi tiết giao dịch VNPay</div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Số tiền giao dịch:</span>
                        <strong>{{ number_format((int) ($transaction->vnp_amount ?? $transaction->amount), 0, ',', '.') }}₫</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Mã giao dịch VNPay:</span>
                        <strong>{{ $transaction->vnp_transaction_no ?: 'Chưa được cấp' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Thời gian giao dịch:</span>
                        <strong>{{ $transaction->transaction_at ? \Illuminate\Support\Carbon::parse($transaction->transaction_at)->format('d/m/Y H:i:s') : '—' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Trạng thái giao dịch:</span>
                        <strong>{{ $transaction->status === 'success' ? 'Thành công' : 'Thất bại' }}</strong>
                    </div>
                    @if ($transaction->vnp_response_code !== null)
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Mã phản hồi VNPay:</span>
                            <strong>{{ $transaction->vnp_response_code }}</strong>
                        </div>
                    @endif
                </div>
            @endif

            <div class="d-flex justify-content-center flex-wrap" style="gap:10px;">
                @if (!empty($canRetryOrCancel) && !empty($order))
                    <form action="{{ route('shop.checkout.vnpay.retry', $order->ma_don_hang) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-dark font-weight-bold">
                            <i class="fas fa-redo mr-1"></i> Thanh toán lại qua VNPay
                        </button>
                    </form>
                    <form action="{{ route('shop.checkout.vnpay.cancel', $order->ma_don_hang) }}" method="POST" class="d-inline"
                        onsubmit="return confirm('Bạn muốn hủy đơn hàng chờ thanh toán này?');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger font-weight-bold">
                            Hủy đơn hàng
                        </button>
                    </form>
                @endif

                <a href="{{ route('shop.products.index') }}" class="btn btn-outline-secondary">
                    Tiếp tục mua sắm
                </a>
            </div>
        </div>
    </div>
@endsection
