@extends('layouts.client')

@section('title', 'Giỏ hàng')
@section('eyebrow', 'AOVU / GIỎ HÀNG')
@section('page_heading', 'Giỏ hàng của bạn')
@section('page_subtitle', 'Kiểm tra sản phẩm, phân loại và số lượng trước khi tiến hành thanh toán.')

@push('styles')
<style>
.cart-wrap{max-width:1240px;margin:0 auto;padding:8px var(--gutter) 80px}
.cart-voucher-tip{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:14px 18px;margin-bottom:18px;border-radius:14px;background:#eef4ff;border:1px solid #cfe0ff;color:#153b9a;font-size:13px}
.cart-voucher-tip strong{padding:3px 9px;border-radius:7px;background:#1954ed;color:#fff;letter-spacing:.06em}
.cart-card{background:#fff;border:1px solid #e6ebf3;border-radius:18px;overflow:hidden}
.cart-table{width:100%;border-collapse:collapse;font-size:14px}
.cart-table th{padding:14px 18px;text-align:left;background:#f8fafd;color:#667085;font-size:12px;text-transform:uppercase;letter-spacing:.06em;border-bottom:1px solid #e6ebf3}
.cart-table td{padding:16px 18px;border-bottom:1px solid #eef2f7;vertical-align:middle}
.cart-prod{display:flex;align-items:center;gap:14px}
.cart-prod-img{width:68px;height:82px;border-radius:10px;background:#f3f5fa;object-fit:cover;flex-shrink:0}
.cart-qty-form{display:inline-flex;align-items:center;gap:6px}
.cart-qty-input{width:68px;height:36px;border:1px solid #d5dde9;border-radius:9px;text-align:center;font-size:13px}
.cart-qty-btn{height:36px;padding:0 12px;border:1px solid #d5dde9;border-radius:9px;background:#fff;font-size:12px;font-weight:700;color:#1e293b;cursor:pointer}
.cart-qty-btn:hover{border-color:#1954ed;color:#1954ed}
.cart-del-btn{border:0;background:transparent;color:#dc2626;font-size:12px;font-weight:700;cursor:pointer;padding:6px 10px;border-radius:8px}
.cart-del-btn:hover{background:#fef2f2}
.cart-footer{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:18px;padding:22px 24px;background:#fbfcfe}
.cart-btn-secondary{display:inline-flex;align-items:center;padding:12px 20px;border:1px solid #d5dde9;border-radius:999px;font-size:12px;font-weight:700;color:#334155;background:#fff}
.cart-btn-primary{display:inline-flex;align-items:center;padding:13px 26px;border-radius:999px;background:#1954ed;color:#fff;font-size:13px;font-weight:700}
.cart-btn-primary:hover{background:#1241bf}
@media(max-width:768px){.cart-table thead{display:none}.cart-table,.cart-table tbody,.cart-table tr,.cart-table td{display:block;width:100%}.cart-table tr{padding:12px 0;border-bottom:1px solid #e6ebf3}.cart-table td{border:0;padding:8px 16px}}
</style>
@endpush

@section('content')
<div class="cart-wrap">
    @if (!empty($bestVoucherInfo))
        <div class="cart-voucher-tip">
            <div>
                Ưu đãi tốt nhất cho giỏ hàng hiện tại:
                <strong>{{ $bestVoucherInfo['code'] }}</strong>
                giảm ngay <b>-{{ number_format((int) $bestVoucherInfo['discount'], 0, ',', '.') }}₫</b>
                — sẽ được tự động áp dụng ở bước thanh toán!
            </div>
            <a href="{{ route('promotions.index') }}" style="font-weight:700;color:#1954ed">Xem thêm mã giảm giá →</a>
        </div>
    @endif

    @if (count($quote['lines'] ?? []) > 0)
        <div class="cart-card">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Đơn giá</th>
                        <th>Số lượng</th>
                        <th>Thành tiền</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($quote['lines'] as $line)
                        @php
                            $cartKey = $line['cart_key'] ?? null;
                            $product = $line['product'];
                            $img = $product->hinh_anh ?? null;
                            $imgUrl = $img ? (\Illuminate\Support\Str::startsWith($img, ['http://', 'https://']) ? $img : \Illuminate\Support\Facades\Storage::url($img)) : null;
                        @endphp
                        <tr>
                            <td>
                                <div class="cart-prod">
                                    @if ($imgUrl)
                                        <img src="{{ $imgUrl }}" alt="{{ $product->ten_san_pham }}" class="cart-prod-img">
                                    @endif
                                    <div>
                                        <a href="{{ route('shop.products.show', $product) }}" style="font-weight:700;color:#172033">{{ $product->ten_san_pham }}</a>
                                        @if (!empty($line['variant_label']))
                                            <div style="font-size:12px;color:#667085;margin-top:4px">{{ $line['variant_label'] }}</div>
                                        @endif
                                        @if (!empty($line['promotion']))
                                            <div style="font-size:12px;color:#d92d20;margin-top:4px;font-weight:600">
                                                Khuyến mãi: -{{ number_format((int) $line['promotion_discount'], 0, ',', '.') }}₫ · {{ $line['promotion']->ten_chuong_trinh }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <strong>{{ number_format((int) $line['unit_price'], 0, ',', '.') }}₫</strong>
                                @if ((int) $line['original_price'] > (int) $line['unit_price'])
                                    <div style="font-size:12px;color:#98a2b3;text-decoration:line-through">{{ number_format((int) $line['original_price'], 0, ',', '.') }}₫</div>
                                @endif
                            </td>
                            <td>
                                @if ($cartKey !== null)
                                    <form method="POST" action="{{ route('shop.cart.items.update', $cartKey) }}" class="cart-qty-form">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="quantity" value="{{ $line['quantity'] }}" min="1" max="100" class="cart-qty-input">
                                        <button type="submit" class="cart-qty-btn">Cập nhật</button>
                                    </form>
                                @else
                                    {{ $line['quantity'] }}
                                @endif
                            </td>
                            <td>
                                <strong style="color:#172033">{{ number_format((int) $line['line_total'], 0, ',', '.') }}₫</strong>
                            </td>
                            <td style="text-align:right">
                                @if ($cartKey !== null)
                                    <form method="POST" action="{{ route('shop.cart.items.destroy', $cartKey) }}" style="display:inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="cart-del-btn">Xóa</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="cart-footer">
                <a href="{{ route('shop.products.index') }}" class="cart-btn-secondary">← Tiếp tục mua sắm</a>

                <div style="text-align:right">
                    @if ((int) ($quote['promotion_discount'] ?? 0) > 0)
                        <div style="font-size:13px;color:#16a34a;margin-bottom:4px">
                            Khuyến mãi sản phẩm: <strong>-{{ number_format((int) $quote['promotion_discount'], 0, ',', '.') }}₫</strong>
                        </div>
                    @endif
                    <div style="font-size:18px;color:#172033;margin-bottom:12px">
                        Tạm tính: <strong style="font-size:22px;color:#d92d20">{{ number_format((int) $quote['subtotal'], 0, ',', '.') }}₫</strong>
                    </div>
                    <a href="{{ route('shop.checkout') }}" class="cart-btn-primary">Tiến hành thanh toán →</a>
                </div>
            </div>
        </div>
    @else
        <div class="cart-card" style="padding:48px 24px;text-align:center">
            <h3 style="margin:0 0 8px;color:#172033">Giỏ hàng đang trống</h3>
            <p style="color:#667085;font-size:14px;margin:0 0 20px">Hãy khám phá các sản phẩm mới nhất của AOVU Shop nhé!</p>
            <a href="{{ route('shop.products.index') }}" class="cart-btn-primary">Khám phá sản phẩm</a>
        </div>
    @endif
</div>
@endsection
