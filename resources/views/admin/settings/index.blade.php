@extends('layouts.admin')

@section('title', 'Cấu hình hệ thống')
@section('page-heading', 'Cấu hình chung AOVU Shop')
@section('page-subheading', 'Thiết lập thông tin cửa hàng, phí vận chuyển mặc định và quy tắc tích điểm.')

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @unless ($settingsAvailable)
        <div class="alert alert-warning">
            Bảng cấu hình cửa hàng chưa có trong cơ sở dữ liệu. Vui lòng chạy <code>php artisan migrate</code> để lưu cấu hình.
        </div>
    @endunless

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
                    <div class="form-group col-md-4">
                        <label>Email liên hệ *</label>
                        <input type="email" name="store_email" class="form-control" value="{{ old('store_email', $settings['store_email'] ?? 'support@aovushop.vn') }}" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Địa chỉ cửa hàng *</label>
                        <input type="text" name="store_address" class="form-control" value="{{ old('store_address', $settings['store_address'] ?? 'Số 68 Phố Chùa Bộc, Quận Đống Đa, Hà Nội') }}" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Giờ làm việc</label>
                        <input type="text" name="store_hours" class="form-control" value="{{ old('store_hours', $settings['store_hours'] ?? '08:30 – 22:00 (Thứ 2 – Chủ nhật)') }}">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Facebook URL</label>
                        <input type="url" name="social_facebook" class="form-control" placeholder="https://facebook.com/aovushop" value="{{ old('social_facebook', $settings['social_facebook'] ?? '') }}">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Instagram URL</label>
                        <input type="url" name="social_instagram" class="form-control" placeholder="https://instagram.com/aovushop" value="{{ old('social_instagram', $settings['social_instagram'] ?? '') }}">
                    </div>
                    <div class="form-group col-md-4">
                        <label>TikTok URL</label>
                        <input type="url" name="social_tiktok" class="form-control" placeholder="https://tiktok.com/@aovushop" value="{{ old('social_tiktok', $settings['social_tiktok'] ?? '') }}">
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

                <h6 class="font-weight-bold text-primary mt-4 mb-3">3. Chính sách &amp; thông tin AI CSKH</h6>
                <div class="form-group">
                    <label for="ai_size_guide">Bảng quy đổi size theo chiều cao / cân nặng</label>
                    <textarea id="ai_size_guide" name="ai_size_guide" class="form-control" rows="4"
                        maxlength="5000" placeholder="Nhập bảng size đã được AOVU xác nhận. Để trống nếu chưa có dữ liệu.">{{ old('ai_size_guide', $settings['ai_size_guide'] ?? '') }}</textarea>
                    <small class="form-text text-muted">AI sẽ không tự ước lượng size nếu mục này chưa được cấu hình.</small>
                </div>
                <div class="form-group">
                    <label for="ai_return_policy">Chính sách đổi trả</label>
                    <textarea id="ai_return_policy" name="ai_return_policy" class="form-control" rows="3"
                        maxlength="5000">{{ old('ai_return_policy', $settings['ai_return_policy'] ?? '') }}</textarea>
                </div>
                <div class="form-group">
                    <label for="ai_delivery_time">Thời gian xử lý và giao hàng</label>
                    <textarea id="ai_delivery_time" name="ai_delivery_time" class="form-control" rows="3"
                        maxlength="3000">{{ old('ai_delivery_time', $settings['ai_delivery_time'] ?? '') }}</textarea>
                    <small class="form-text text-muted">Phí vận chuyển, ngưỡng miễn phí và hotline được lấy từ thông tin cửa hàng bên trên.</small>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary" @disabled(! $settingsAvailable)>
                    <i class="fas fa-save mr-1"></i> Lưu cấu hình hệ thống
                </button>
            </div>
        </form>
    </div>
@endsection
