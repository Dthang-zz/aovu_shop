@extends('layouts.client')
@section('title','Đặt hàng thành công')
@section('eyebrow','AOVU / ĐƠN HÀNG')
@section('page_heading','Cảm ơn bạn đã mua hàng')
@section('page_subtitle','Khung giao diện xác nhận đặt hàng thành công.')

@push('styles')
    @include('partials.storefront-bootstrap')
@endpush

@section('content')
    <div class="card storefront-card mx-auto text-center" style="max-width:640px">
        <div class="card-body py-5">
            <i class="fas fa-check-circle text-success mb-3" style="font-size:3rem"></i>
            <h1 class="h3 font-weight-bold">Đặt hàng thành công</h1>
            <p class="text-muted">Mã đơn hàng của bạn: <strong>{{ $confirmation['order_code'] }}</strong></p>
            @if (!empty($confirmation['payment_method']))
                <p class="text-muted mb-1">
                    Phương thức thanh toán: <strong>{{ $confirmation['payment_method'] }}</strong>
                    @if (!empty($confirmation['payment_status_label']))
                        <span class="badge badge-success ml-1">{{ $confirmation['payment_status_label'] }}</span>
                    @endif
                </p>
            @endif
            <p class="h5">Tổng thanh toán: <strong class="text-primary">{{ number_format($confirmation['total'], 0, ',', '.') }} ₫</strong></p>
            <div class="mt-3 d-flex justify-content-center flex-wrap" style="gap: 10px;">
                @auth
                    <a href="{{ route('account.orders.index') }}" class="btn btn-outline-dark">Xem lịch sử đơn hàng</a>
                @endauth
                <a href="{{ route('shop.products.index') }}" class="btn btn-primary">Tiếp tục mua sắm</a>
            </div>
        </div>
    </div>
@endsection
