@extends('layouts.admin')

@section('title', 'Cấu hình hệ thống')
@section('page-heading', 'Cấu hình chung AOVU Shop')
@section('page-subheading', 'Thiết lập thông tin cửa hàng, phí vận chuyển mặc định và quy tắc tích điểm.')

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')
            <div class="card-body">
                <h6 class="font-weight-bold text-primary mb-3">1. Thông tin cửa hàng</h6>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Tên cửa hàng *</label>
                        <input type="text" name="store_name" class="form-control" value="{{ old('store_name', $settings['store_name'] ?? 'AOVU Shop') }}" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Hotline *</label>
                        <input type="text" name="store_hotline" class="form-control" value="{{ old('store_hotline', $settings['store_hotline'] ?? '1900 6868') }}" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Email liên hệ *</label>
                        <input type="email" name="store_email" class="form-control" value="{{ old('store_email', $settings['store_email'] ?? 'support@aovushop.vn') }}" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Địa chỉ cửa hàng *</label>
                        <input type="text" name="store_address" class="form-control" value="{{ old('store_address', $settings['store_address'] ?? '123 Đường Cầu Giấy, Hà Nội') }}" required>
                    </div>
                </div>

                <h6 class="font-weight-bold text-primary mt-4 mb-3">2. Vận chuyển &amp; Tích điểm</h6>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Phí vận chuyển mặc định (VNĐ) *</label>
                        <input type="number" name="shipping_fee" class="form-control" min="0" value="{{ old('shipping_fee', $settings['shipping_fee'] ?? 30000) }}" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Ngưỡng miễn phí vận chuyển (VNĐ) *</label>
                        <input type="number" name="free_shipping_threshold" class="form-control" min="0" value="{{ old('free_shipping_threshold', $settings['free_shipping_threshold'] ?? 499000) }}" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Tỷ lệ tích điểm (VNĐ / 1 điểm) *</label>
                        <input type="number" name="loyalty_vnd_per_point" class="form-control" min="1000" value="{{ old('loyalty_vnd_per_point', $settings['loyalty_vnd_per_point'] ?? 10000) }}" required>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Lưu cấu hình hệ thống</button>
            </div>
        </form>
    </div>
@endsection
