@extends('layouts.client')

@section('title', 'Khuyến mãi & Ưu đãi')
@section('eyebrow', 'AOVU / ƯU ĐÃI')
@section('page_heading', 'Khuyến mãi & Mã giảm giá')
@section('page_subtitle', 'Lưu mã giảm giá vào ví voucher để hệ thống tự động chọn mã giảm nhiều nhất khi thanh toán.')

@push('styles')
<style>
.promo-wrap{max-width:1440px;margin:0 auto;padding:8px var(--gutter) 84px;display:grid;gap:38px}
.promo-section-title{margin:0 0 16px;font:500 24px 'Playfair Display',serif;color:#172033}
.active-voucher-banner{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:16px 20px;border-radius:14px;background:linear-gradient(115deg,#0f2d76,#1b54e8);color:#fff}
.active-voucher-banner strong{padding:4px 10px;border-radius:8px;background:#ffffff24;letter-spacing:.08em}
.active-voucher-link{padding:8px 16px;border-radius:999px;background:#fff;color:#13389e;font-size:12px;font-weight:700}
.voucher-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
.voucher-card{background:#fff;border:1px solid #e5ebf3;border-radius:16px;padding:20px;display:flex;flex-direction:column;gap:10px;position:relative}
.voucher-card.is-active{border-color:#16a34a;box-shadow:0 8px 22px rgba(22,163,74,.08)}
.voucher-code{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding:10px 14px;border:1px dashed #164de0;border-radius:10px;background:#f4f7ff;font:700 14px Archivo,sans-serif;color:#164de0;letter-spacing:.08em}
.voucher-actions{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.copy-btn,.save-btn{padding:6px 12px;border-radius:999px;font-size:11px;font-weight:700;cursor:pointer;letter-spacing:0}
.copy-btn{border:1px solid #164de0;background:#fff;color:#164de0}
.copy-btn:hover{background:#eef3ff}
.save-btn{border:0;background:#164de0;color:#fff}
.save-btn:hover{background:#0d3ab8}
.save-btn.is-saved{background:#dcfce7;color:#15803d;cursor:default}
.active-pill{display:inline-flex;align-items:center;gap:4px;align-self:flex-start;padding:3px 10px;border-radius:999px;background:#dcfce7;color:#15803d;font-size:11px;font-weight:700}
.campaign-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.campaign-card{background:linear-gradient(115deg,#132c6b,#1e4fd6);color:#fff;border-radius:16px;padding:24px}
.campaign-pct{display:inline-block;padding:4px 10px;border-radius:999px;background:#ffffff24;font-size:11px;font-weight:700;margin-bottom:10px}
.promo-prod-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}
.promo-prod{background:#fff;border:1px solid #e8edf5;border-radius:14px;overflow:hidden;display:flex;flex-direction:column}
.promo-prod-img{position:relative;height:230px;background:#f3f5fa;display:block;overflow:hidden}
.promo-prod-img img{width:100%;height:100%;object-fit:cover}
.promo-badge{position:absolute;top:10px;left:10px;padding:5px 9px;border-radius:999px;background:#d92d20;color:#fff;font-size:11px;font-weight:700}
.promo-prod-body{padding:15px;display:flex;flex-direction:column;flex:1;gap:8px}
.promo-prod-name{font-size:14px;font-weight:600;color:#1b2436}
.promo-price{font-size:16px;font-weight:800;color:#d92d20}
.promo-old{font-size:12px;color:#8c96a8;text-decoration:line-through;margin-left:6px}
.promo-cta{margin-top:auto;display:inline-flex;justify-content:center;padding:9px 14px;border:1px solid #172033;border-radius:999px;font-size:11px;font-weight:700;color:#172033}
.promo-cta:hover{background:#172033;color:#fff}
.promo-empty{padding:36px;text-align:center;border:1px dashed #d7dfec;border-radius:14px;background:#fff;color:#6c7689;font-size:13px}
@media(max-width:1024px){.voucher-grid{grid-template-columns:repeat(2,1fr)}.promo-prod-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:640px){.voucher-grid,.campaign-grid,.promo-prod-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
@php
    $savedLookup = array_fill_keys($savedVoucherCodes ?? [], true);
@endphp
<div class="promo-wrap">
    @if (!empty($activeVoucherCode))
        <div class="active-voucher-banner">
            <div>
                Mã giảm giá đang áp dụng cho giỏ hàng:
                <strong>{{ $activeVoucherCode }}</strong>
                <span style="font-size:12px;opacity:.88;margin-left:6px">· Hệ thống tự động ưu tiên mã giảm nhiều nhất khi thanh toán</span>
            </div>
            <a href="{{ route('shop.checkout') }}" class="active-voucher-link">Tới thanh toán →</a>
        </div>
    @endif

    <section>
        <h2 class="promo-section-title">Mã giảm giá (Voucher) đang mở</h2>
        @if ($vouchers->isEmpty())
            <div class="promo-empty">Hiện chưa có mã giảm giá nào đang hoạt động.</div>
        @else
            <div class="voucher-grid">
                @foreach ($vouchers as $voucher)
                    @php
                        $codeUpper = \Illuminate\Support\Str::upper((string) $voucher->ma_voucher);
                        $isSaved = isset($savedLookup[$codeUpper]);
                        $isActive = !empty($activeVoucherCode) && $activeVoucherCode === $codeUpper;
                    @endphp
                    <div class="voucher-card {{ $isActive ? 'is-active' : '' }}">
                        @if ($isActive)
                            <span class="active-pill">✓ Đang áp dụng</span>
                        @endif
                        <div class="voucher-code">
                            <span>{{ $voucher->ma_voucher }}</span>
                            <div class="voucher-actions">
                                @if ($isSaved)
                                    <span class="save-btn is-saved">Đã lưu ✓</span>
                                @else
                                    <form method="POST" action="{{ route('promotions.vouchers.save', $voucher) }}" style="margin:0">
                                        @csrf
                                        <button type="submit" class="save-btn">Lưu mã</button>
                                    </form>
                                @endif
                                <button type="button" class="copy-btn" data-copy="{{ $voucher->ma_voucher }}">Sao chép</button>
                            </div>
                        </div>
                        <div style="font-size:15px;font-weight:700;color:#172033">
                            Giảm {{ $voucher->formattedDiscount() }}
                            @if ($voucher->giam_toi_da)
                                <span style="font-size:12px;font-weight:500;color:#667085">(tối đa {{ number_format($voucher->giam_toi_da, 0, ',', '.') }}₫)</span>
                            @endif
                        </div>
                        @if ($voucher->mo_ta)
                            <div style="font-size:12px;color:#556075">{{ $voucher->mo_ta }}</div>
                        @endif
                        <div style="font-size:11px;color:#7a8599;margin-top:auto">
                            @if ($voucher->don_toi_thieu)
                                Đơn tối thiểu {{ number_format($voucher->don_toi_thieu, 0, ',', '.') }}₫ ·
                            @endif
                            @if ($voucher->ngay_ket_thuc)
                                HSD: {{ $voucher->ngay_ket_thuc->format('d/m/Y') }}
                            @else
                                Không giới hạn thời gian
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    @if ($promotions->isNotEmpty())
        <section>
            <h2 class="promo-section-title">Chương trình ưu đãi đang diễn ra</h2>
            <div class="campaign-grid">
                @foreach ($promotions as $promotion)
                    <div class="campaign-card">
                        <span class="campaign-pct">GIẢM {{ rtrim(rtrim(number_format($promotion->phan_tram_giam, 2, ',', '.'), '0'), ',') }}%</span>
                        <h3 style="margin:0 0 8px;font:500 22px 'Playfair Display',serif">{{ $promotion->ten_chuong_trinh }}</h3>
                        <p style="margin:0;font-size:12px;color:#ffffffcc">
                            Áp dụng từ {{ $promotion->ngay_bat_dau?->format('d/m/Y') }} đến {{ $promotion->ngay_ket_thuc?->format('d/m/Y') }}
                            · {{ $promotion->products->count() }} sản phẩm tham gia
                        </p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <h2 class="promo-section-title">Sản phẩm đang giảm giá</h2>
        @if ($promoProducts->isEmpty())
            <div class="promo-empty">Hiện chưa có sản phẩm nào trong chương trình giảm giá. <a href="{{ route('shop.products.index') }}" style="color:#164de0;font-weight:700">Xem tất cả sản phẩm →</a></div>
        @else
            <div class="promo-prod-grid">
                @foreach ($promoProducts as $product)
                    @php($quote = $quotes[$product->id] ?? null)
                    <article class="promo-prod">
                        <a href="{{ route('shop.products.show', $product) }}" class="promo-prod-img">
                            @if ($product->hinh_anh)
                                <img src="{{ Storage::disk('public')->url($product->hinh_anh) }}" alt="{{ $product->ten_san_pham }}" loading="lazy">
                            @endif
                            @if ($quote && $quote['promotion'])
                                <span class="promo-badge">-{{ rtrim(rtrim(number_format($quote['discount_percent'], 2, ',', '.'), '0'), ',') }}%</span>
                            @endif
                        </a>
                        <div class="promo-prod-body">
                            <a href="{{ route('shop.products.show', $product) }}" class="promo-prod-name">{{ $product->ten_san_pham }}</a>
                            <div>
                                @if ($quote && $quote['promotion'])
                                    <span class="promo-price">{{ number_format($quote['sale_price'], 0, ',', '.') }}₫</span>
                                    <span class="promo-old">{{ number_format($quote['original_price'], 0, ',', '.') }}₫</span>
                                @elseif ($product->gia_khuyen_mai && $product->gia_khuyen_mai < $product->gia_san_pham)
                                    <span class="promo-price">{{ number_format($product->gia_khuyen_mai, 0, ',', '.') }}₫</span>
                                    <span class="promo-old">{{ number_format($product->gia_san_pham, 0, ',', '.') }}₫</span>
                                @else
                                    <span class="promo-price" style="color:#172033">{{ number_format($product->gia_san_pham, 0, ',', '.') }}₫</span>
                                @endif
                            </div>
                            <a href="{{ route('shop.products.show', $product) }}" class="promo-cta">XEM CHI TIẾT</a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-copy]').forEach(btn => {
    btn.addEventListener('click', function () {
        const code = this.dataset.copy;
        navigator.clipboard?.writeText(code);
        const old = this.textContent;
        this.textContent = 'Đã chép ✓';
        setTimeout(() => { this.textContent = old; }, 1400);
    });
});
</script>
@endpush
