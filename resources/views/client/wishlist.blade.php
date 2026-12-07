@extends('layouts.client')

@section('title', 'Sản phẩm yêu thích')
@section('eyebrow', 'AOVU / YÊU THÍCH')
@section('page_heading', 'Sản phẩm yêu thích')
@section('page_subtitle', 'Lưu lại những thiết kế bạn quan tâm để dễ dàng chọn mua bất cứ lúc nào.')

@push('styles')
<style>
.wish-wrap{max-width:1440px;margin:0 auto;padding:8px var(--gutter) 84px}
.wish-alert{margin-bottom:18px;padding:12px 16px;border-radius:10px;background:#eaf8f0;color:#187747;font-size:13px}
.wish-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}
.wish-card{background:#fff;border:1px solid #e8edf5;border-radius:14px;overflow:hidden;display:flex;flex-direction:column}
.wish-img{height:240px;background:#f3f5fa;display:block;overflow:hidden}
.wish-img img{width:100%;height:100%;object-fit:cover}
.wish-body{padding:16px;display:flex;flex-direction:column;flex:1;gap:8px}
.wish-name{font-size:14px;font-weight:600;color:#172033}
.wish-price{font-size:16px;font-weight:800;color:#172033}
.wish-old{font-size:12px;color:#8c96a8;text-decoration:line-through;margin-left:6px}
.wish-actions{margin-top:auto;display:flex;gap:8px;padding-top:8px}
.wish-btn{flex:1;display:inline-flex;justify-content:center;align-items:center;padding:9px 12px;border-radius:999px;border:1px solid #172033;font-size:11px;font-weight:700;color:#172033;background:#fff;cursor:pointer}
.wish-btn:hover{background:#172033;color:#fff}
.wish-remove{padding:9px 12px;border-radius:999px;border:1px solid #f0c9cd;background:#fff5f6;color:#b42332;font-size:11px;font-weight:700;cursor:pointer}
.wish-remove:hover{background:#b42332;color:#fff}
.wish-empty{padding:52px 24px;text-align:center;border:1px dashed #d7dfec;border-radius:16px;background:#fff;color:#6c7689}
@media(max-width:1024px){.wish-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:640px){.wish-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
<div class="wish-wrap">
    @if (session('success'))
        <div class="wish-alert">{{ session('success') }}</div>
    @endif

    @if ($products->isEmpty())
        <div class="wish-empty">
            <h3 style="margin:0 0 8px;color:#172033;font:500 22px 'Playfair Display',serif">Danh sách yêu thích đang trống</h3>
            <p style="margin:0 0 18px;font-size:13px">Hãy khám phá cửa hàng và nhấn "Yêu thích" ở sản phẩm bạn muốn lưu lại.</p>
            <a href="{{ route('shop.products.index') }}" class="wish-btn" style="display:inline-flex;padding:11px 24px;background:#164de0;border-color:#164de0;color:#fff">KHÁM PHÁ SẢN PHẨM</a>
        </div>
    @else
        <div class="wish-grid">
            @foreach ($products as $product)
                @php($quote = $quotes[$product->id] ?? null)
                <article class="wish-card">
                    <a href="{{ route('shop.products.show', $product) }}" class="wish-img">
                        @if ($product->hinh_anh)
                            <img src="{{ Storage::disk('public')->url($product->hinh_anh) }}" alt="{{ $product->ten_san_pham }}" loading="lazy">
                        @endif
                    </a>
                    <div class="wish-body">
                        <a href="{{ route('shop.products.show', $product) }}" class="wish-name">{{ $product->ten_san_pham }}</a>
                        <div>
                            @if ($quote && $quote['promotion'])
                                <span class="wish-price" style="color:#d92d20">{{ number_format($quote['sale_price'], 0, ',', '.') }}₫</span>
                                <span class="wish-old">{{ number_format($quote['original_price'], 0, ',', '.') }}₫</span>
                            @else
                                <span class="wish-price">{{ number_format($product->gia_san_pham, 0, ',', '.') }}₫</span>
                            @endif
                        </div>
                        <div class="wish-actions">
                            <a href="{{ route('shop.products.show', $product) }}" class="wish-btn">XEM CHI TIẾT</a>
                            <form method="POST" action="{{ route('wishlist.toggle', $product) }}">
                                @csrf
                                <button type="submit" class="wish-remove" title="Bỏ yêu thích">Bỏ</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
