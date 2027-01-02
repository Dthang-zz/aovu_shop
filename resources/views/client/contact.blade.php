@extends('layouts.client')

@section('title', 'Liên hệ AOVU')
@section('eyebrow', 'AOVU / CSKH & HỖ TRỢ')
@section('page_heading', 'Liên hệ AOVU Shop')
@section('page_subtitle', 'Đội ngũ tư vấn thời trang và chăm sóc khách hàng của AOVU luôn sẵn sàng lắng nghe và đồng hành cùng bạn.')

@push('styles')
<style>
.contact-wrap{max-width:1280px;margin:0 auto;padding:8px var(--gutter) 84px;display:grid;gap:32px}
.contact-alert{padding:14px 18px;border-radius:12px;font-size:14px;line-height:1.6}
.contact-alert-success{background:#ecfdf3;border:1px solid #abefc6;color:#067647}
.contact-alert-error{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c}
.contact-info-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
.contact-info-card{background:#fff;border:1px solid #e6ebf4;border-radius:16px;padding:22px;display:flex;flex-direction:column;gap:8px}
.contact-info-icon{width:42px;height:42px;border-radius:12px;background:#eef3ff;color:#164de0;display:grid;place-items:center;font-size:18px;font-weight:700}
.contact-info-card h3{margin:4px 0 0;font-size:15px;font-weight:700;color:#172033}
.contact-info-card p{margin:0;font-size:13px;color:#556075;line-height:1.6}
.contact-main-grid{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(320px,.95fr);gap:26px;align-items:start}
.contact-panel{background:#fff;border:1px solid #e6ebf4;border-radius:18px;padding:28px}
.contact-panel h2{margin:0 0 8px;font:500 26px 'Playfair Display',serif;color:#172033}
.contact-panel-sub{margin:0 0 22px;font-size:13px;color:#667085;line-height:1.6}
.contact-form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.contact-field{margin-bottom:15px}
.contact-label{display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:6px;letter-spacing:.02em}
.contact-input{width:100%;border:1px solid #d7dfec;border-radius:10px;padding:11px 14px;font-size:14px;color:#172033;background:#fff;outline:none;transition:border-color .18s}
.contact-input:focus{border-color:#164de0;box-shadow:0 0 0 3px rgba(22,77,224,.1)}
.contact-field-error{margin-top:5px;font-size:12px;color:#dc2626}
.contact-submit{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:13px 28px;border:0;border-radius:999px;background:#164de0;color:#fff;font-size:13px;font-weight:700;letter-spacing:.04em;cursor:pointer;transition:background .2s}
.contact-submit:hover{background:#103bb5}
.contact-map-box{border-radius:14px;overflow:hidden;border:1px solid #e6ebf4;height:240px;background:#eef2f8;margin-bottom:20px}
.contact-faq-list{display:grid;gap:12px}
.contact-faq-item{padding:14px 16px;border-radius:12px;background:#f8fafd;border:1px solid #e9eef6}
.contact-faq-item strong{display:block;font-size:13px;color:#172033;margin-bottom:4px}
.contact-faq-item p{margin:0;font-size:12px;color:#64748b;line-height:1.6}
@media(max-width:1024px){.contact-info-grid{grid-template-columns:repeat(2,1fr)}.contact-main-grid{grid-template-columns:1fr}}
@media(max-width:600px){.contact-info-grid,.contact-form-row{grid-template-columns:1fr}.contact-panel{padding:20px}}
</style>
@endpush

@section('content')
<div class="contact-wrap">
    @if (session('success'))
        <div class="contact-alert contact-alert-success">
            <strong>Gửi yêu cầu thành công!</strong> {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="contact-alert contact-alert-error">
            <strong>Vui lòng kiểm tra lại thông tin:</strong>
            <ul style="margin:6px 0 0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="contact-info-grid" aria-label="Thông tin liên hệ nhanh">
        <div class="contact-info-card">
            <div class="contact-info-icon">📍</div>
            <h3>Showroom {{ $storeSettings['store_name'] ?? 'AOVU' }}</h3>
            <p>{{ $storeSettings['store_address'] ?? 'Số 68 Phố Chùa Bộc, Quận Đống Đa, Hà Nội' }}</p>
            <p style="font-size:12px;color:#164de0;font-weight:600;margin-top:auto">Đón khách trực tiếp mỗi ngày</p>
        </div>
        <div class="contact-info-card">
            <div class="contact-info-icon">📞</div>
            <h3>Hotline tư vấn &amp; CSKH</h3>
            <p><strong>{{ $storeSettings['store_hotline'] ?? '1900 6868' }}</strong></p>
            <p style="font-size:12px;color:#7a8599;margin-top:auto">Hỗ trợ chọn size &amp; tra cứu đơn hàng</p>
        </div>
        <div class="contact-info-card">
            <div class="contact-info-icon">✉️</div>
            <h3>Email hỗ trợ</h3>
            <p><strong>{{ $storeSettings['store_email'] ?? 'support@aovu.vn' }}</strong></p>
            <p style="font-size:12px;color:#7a8599;margin-top:auto">Phản hồi trong vòng 2 giờ làm việc</p>
        </div>
        <div class="contact-info-card">
            <div class="contact-info-icon">🕒</div>
            <h3>Giờ mở cửa</h3>
            <p><strong>{{ $storeSettings['store_hours'] ?? '08:30 – 22:00 (Thứ 2 – Chủ nhật)' }}</strong></p>
            <p style="font-size:12px;color:#16a34a;font-weight:600;margin-top:auto">Hoạt động cả ngày lễ &amp; cuối tuần</p>
        </div>
    </section>

    <div class="contact-main-grid">
        <section class="contact-panel" aria-labelledby="contact-form-title">
            <h2 id="contact-form-title">Gửi lời nhắn cho AOVU</h2>
            <p class="contact-panel-sub">Bạn cần tư vấn chọn kích cỡ, kiểm tra tình trạng đơn hàng hay góp ý dịch vụ? Hãy điền thông tin bên dưới để chúng tôi hỗ trợ nhanh nhất.</p>

            <form method="POST" action="{{ route('contact.store') }}">
                @csrf

                <div class="contact-form-row">
                    <div class="contact-field">
                        <label class="contact-label" for="contact_full_name">Họ và tên *</label>
                        <input class="contact-input" type="text" id="contact_full_name" name="full_name"
                            value="{{ old('full_name', $prefill['full_name'] ?? '') }}"
                            placeholder="Nguyễn Văn A" maxlength="120" required>
                        @error('full_name')
                            <div class="contact-field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="contact-field">
                        <label class="contact-label" for="contact_phone">Số điện thoại</label>
                        <input class="contact-input" type="tel" id="contact_phone" name="phone"
                            value="{{ old('phone', $prefill['phone'] ?? '') }}"
                            placeholder="0912 345 678" maxlength="20">
                        @error('phone')
                            <div class="contact-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="contact-form-row">
                    <div class="contact-field">
                        <label class="contact-label" for="contact_email">Địa chỉ Email *</label>
                        <input class="contact-input" type="email" id="contact_email" name="email"
                            value="{{ old('email', $prefill['email'] ?? '') }}"
                            placeholder="ban@email.com" maxlength="255" required>
                        @error('email')
                            <div class="contact-field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="contact-field">
                        <label class="contact-label" for="contact_subject">Chủ đề cần hỗ trợ *</label>
                        <select class="contact-input" id="contact_subject" name="subject" required>
                            @foreach (($subjects ?? []) as $key => $label)
                                <option value="{{ $key }}" @selected(old('subject', 'tu-van-san-pham') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('subject')
                            <div class="contact-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="contact-field">
                    <label class="contact-label" for="contact_message">Nội dung chi tiết *</label>
                    <textarea class="contact-input" id="contact_message" name="message" rows="5" maxlength="2000"
                        placeholder="Nhập mã sản phẩm, mã đơn hàng hoặc câu hỏi bạn muốn gửi tới AOVU Shop..." required>{{ old('message') }}</textarea>
                    @error('message')
                        <div class="contact-field-error">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="contact-submit">GỬI YÊU CẦU HỖ TRỢ →</button>
            </form>
        </section>

        <aside class="contact-panel">
            <h2>Vị trí &amp; Câu hỏi thường gặp</h2>
            <p class="contact-panel-sub">Bạn cũng có thể nhấn nút <strong>Chat hỗ trợ</strong> ở góc phải màn hình để trò chuyện trực tiếp cùng nhân viên cửa hàng.</p>

            <div class="contact-map-box">
                <iframe
                    title="Bản đồ Showroom AOVU"
                    src="https://www.openstreetmap.org/export/embed.html?bbox=105.8225%2C21.0045%2C105.8335%2C21.0115&amp;layer=mapnik&amp;marker=21.0080%2C105.8280"
                    style="width:100%;height:100%;border:0"
                    loading="lazy"></iframe>
            </div>

            <div class="contact-faq-list">
                <div class="contact-faq-item">
                    <strong>1. Đổi size / đổi trả trong bao lâu?</strong>
                    <p>AOVU hỗ trợ đổi size và đổi trả trong vòng 7 ngày kể từ ngày nhận hàng đối với sản phẩm còn nguyên tem mác.</p>
                </div>
                <div class="contact-faq-item">
                    <strong>2. Làm sao để áp mã giảm giá tốt nhất?</strong>
                    <p>Bạn có thể lưu sẵn voucher tại mục <a href="{{ route('promotions.index') }}" style="color:#164de0;font-weight:700">Khuyến mãi</a>; hệ thống sẽ tự động chọn mã giảm nhiều nhất ở bước thanh toán.</p>
                </div>
                <div class="contact-faq-item">
                    <strong>3. Điểm thưởng tích lũy dùng như thế nào?</strong>
                    <p>Mỗi {{ number_format(\App\Services\SettingService::int('loyalty_vnd_per_point', 10000, 1), 0, ',', '.') }}₫ thanh toán đơn hoàn thành tích được 1 điểm để đổi voucher hoặc quà tặng hiện vật tại trang Tích điểm.</p>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection
