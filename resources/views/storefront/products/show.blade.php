@extends('layouts.client')
@section('title','Chi tiết sản phẩm')
@section('eyebrow','AOVU / SẢN PHẨM')
@section('page_heading','Chi tiết sản phẩm')
@section('page_subtitle','Khám phá thông tin, chất liệu, màu sắc và kích cỡ của sản phẩm bạn yêu thích.')

@push('styles')
    @include('partials.storefront-bootstrap')
@endpush

@section('content')
    @php
        $hasVariants = $variants->isNotEmpty();
        $promoPercent = (float) ($quote['discount_percent'] ?? 0);
        $variantPayload = $variants->map(fn ($variant) => [
            'id' => $variant->id,
            'sku' => $variant->sku,
            'price' => $variant->price,
            'stock' => (int) $variant->stock,
            'attributes' => $variant->display_attributes ?? $variant->attribute_values ?? [],
        ])->values();
    @endphp
    <a href="{{ route('shop.products.index') }}" class="btn btn-link px-0 mb-3"><i class="fas fa-arrow-left mr-1"></i>Tiếp tục mua sắm</a>
    <div class="card storefront-card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    @if ($product->hinh_anh)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->hinh_anh) }}" class="img-fluid rounded w-100" alt="{{ $product->ten_san_pham }}">
                    @else
                        <div class="bg-light d-flex justify-content-center align-items-center rounded" style="height:360px"><i class="far fa-image fa-4x text-muted"></i></div>
                    @endif
                </div>
                <div class="col-md-6">
                    <h1 class="h3 font-weight-bold">{{ $product->ten_san_pham }}</h1>
                    <p class="text-muted">Mã sản phẩm: {{ $product->ma_san_pham }}</p>
                    @if ($quote['promotion'])
                        <span class="badge badge-danger mb-2">Giảm {{ rtrim(rtrim(number_format($quote['discount_percent'], 2, ',', '.'), '0'), ',') }}%</span>
                    @endif
                    <div class="mb-3">
                        <span id="sale-price" class="h3 {{ $quote['promotion'] ? 'text-danger' : '' }} font-weight-bold">{{ number_format($quote['sale_price'], 0, ',', '.') }} ₫</span>
                        <span id="original-price" class="price-old ml-2 {{ $quote['promotion'] ? '' : 'd-none' }}">{{ number_format($quote['original_price'], 0, ',', '.') }} ₫</span>
                    </div>
                    @if ($product->mo_ta)<p class="text-muted">{{ $product->mo_ta }}</p>@endif
                    @if ($errors->any())
                        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif
                    <form method="POST" action="{{ route('shop.cart.items.store') }}" id="product-cart-form">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="variant_id" id="selected-variant-id" value="{{ old('variant_id') }}">
                        @if ($hasVariants)
                            @foreach ($variantAttributes as $attributeName => $values)
                                <div class="form-group">
                                    <label for="variant-attribute-{{ $loop->index }}">{{ $attributeName }} <span class="text-danger">*</span></label>
                                    <select class="form-control variant-attribute-select" id="variant-attribute-{{ $loop->index }}" name="attributes[{{ $attributeName }}]" data-attribute="{{ $attributeName }}" required>
                                        <option value="">Chọn {{ mb_strtolower($attributeName) }}</option>
                                        @foreach ($values as $value)
                                            <option value="{{ $value }}" @selected(old('attributes.'.$attributeName) === $value)>{{ $value }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                            <div class="small text-muted mb-3" id="variant-stock-text">Vui lòng chọn đầy đủ thuộc tính.</div>
                        @else
                            <p class="small text-muted">Còn {{ number_format($product->so_luong_ton ?? 0) }} sản phẩm</p>
                        @endif
                        <div class="form-group">
                            <label for="quantity">Số lượng</label>
                            <input id="quantity" type="number" name="quantity" value="{{ old('quantity', 1) }}" class="form-control" min="1" max="100" required>
                        </div>
                        <div id="cart-ajax-feedback" class="alert d-none mb-3" role="alert"></div>
                        <button type="submit" id="add-to-cart-button" class="btn btn-primary" @disabled($hasVariants || (int) ($product->so_luong_ton ?? 0) < 1)><i class="fas fa-cart-plus mr-1"></i>{{ $hasVariants ? 'Chọn phân loại' : ((int) ($product->so_luong_ton ?? 0) < 1 ? 'Hết hàng' : 'Thêm vào giỏ') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @if ($hasVariants)
        <script>
        (() => {
            const variants = @json($variantPayload);
            const selectors = Array.from(document.querySelectorAll('.variant-attribute-select'));
            const idInput = document.getElementById('selected-variant-id');
            const button = document.getElementById('add-to-cart-button');
            const stockText = document.getElementById('variant-stock-text');
            const quantity = document.getElementById('quantity');
            const salePrice = document.getElementById('sale-price');
            const originalPrice = document.getElementById('original-price');
            const percent = {{ $promoPercent }};
            const fallbackPrice = {{ (int) $product->gia_san_pham }};
            const formatMoney = amount => Math.round(amount).toLocaleString('vi-VN') + ' ₫';
            const findVariant = () => {
                const selected = {};
                selectors.forEach(select => selected[select.dataset.attribute] = select.value);
                if (Object.values(selected).some(value => !value)) return null;
                return variants.find(variant => Object.entries(selected).every(([name, value]) => String(variant.attributes?.[name] ?? '') === value)) || null;
            };
            const update = () => {
                const variant = findVariant();
                if (!variant) {
                    idInput.value = ''; button.disabled = true;
                    stockText.textContent = 'Tổ hợp phân loại này không tồn tại. Vui lòng chọn lại.';
                    return;
                }
                idInput.value = variant.id;
                const stock = Number(variant.stock || 0);
                const base = variant.price === null || variant.price === '' ? fallbackPrice : Number(variant.price);
                const discount = Math.round(base * percent / 100);
                salePrice.textContent = formatMoney(base - discount);
                originalPrice.textContent = formatMoney(base);
                originalPrice.classList.toggle('d-none', percent <= 0);
                stockText.textContent = stock > 0 ? `Còn ${stock} sản phẩm trong phân loại này` : 'Phân loại này đã hết hàng.';
                quantity.max = Math.min(100, stock);
                if (Number(quantity.value) > stock) quantity.value = Math.max(1, stock);
                button.disabled = stock < 1;
                button.innerHTML = stock > 0 ? '<i class="fas fa-cart-plus mr-1"></i>Thêm vào giỏ' : 'Hết hàng';
            };
            selectors.forEach(select => select.addEventListener('change', update));
            update();
        })();
        </script>
    @endif

    <script>
        (() => {
            const form = document.getElementById('product-cart-form');
            const button = document.getElementById('add-to-cart-button');
            const feedback = document.getElementById('cart-ajax-feedback');
            const headerBadge = document.getElementById('header-cart-count');
            const cartUrl = @json(route('shop.cart'));

            if (!form || !button || !feedback) return;

            const showFeedback = (type, message, includeCartLink = false) => {
                feedback.className = `alert alert-${type} mb-3`;
                feedback.textContent = message;
                if (includeCartLink) {
                    const space = document.createTextNode(' ');
                    const link = document.createElement('a');
                    link.href = cartUrl;
                    link.className = 'alert-link';
                    link.textContent = 'Xem giỏ hàng';
                    feedback.appendChild(space);
                    feedback.appendChild(link);
                }
                feedback.classList.remove('d-none');
            };

            form.addEventListener('submit', async (event) => {
                event.preventDefault();

                const originalHtml = button.innerHTML;
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                    || form.querySelector('input[name="_token"]')?.value
                    || '';

                button.disabled = true;
                button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Đang thêm...';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: new FormData(form)
                    });

                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                        throw new Error(firstError || data.message || 'Không thể thêm sản phẩm vào giỏ hàng.');
                    }

                    if (typeof data.cart_count !== 'undefined') {
                        const count = Number(data.cart_count || 0);
                        document.querySelectorAll('[data-cart-count], #header-cart-count').forEach((badge) => {
                            badge.textContent = String(count);
                            badge.classList.toggle('d-none', count <= 0);
                            badge.classList.toggle('is-empty', count <= 0);
                        });
                    }

                    showFeedback('success', data.message || 'Đã thêm sản phẩm vào giỏ hàng.', true);
                } catch (error) {
                    showFeedback('danger', error.message || 'Có lỗi xảy ra khi thêm vào giỏ hàng.');
                } finally {
                    button.disabled = false;
                    button.innerHTML = originalHtml;
                }
            });
        })();
    </script>

    <section class="card storefront-card mt-4" aria-labelledby="product-reviews-heading">
        <div class="card-header bg-white">
            <h2 id="product-reviews-heading" class="h5 mb-0">Đánh giá sản phẩm</h2>
        </div>
        <div class="card-body">
            @if ((int) $reviewSummary->total > 0)
                <div class="d-flex align-items-center mb-4">
                    <span class="h3 text-warning mb-0 mr-2"><i class="fas fa-star"></i></span>
                    <strong class="h3 mb-0">{{ number_format((float) $reviewSummary->average_rating, 1, ',', '.') }}</strong>
                    <span class="text-muted ml-2">/ 5 · {{ number_format((int) $reviewSummary->total) }} đánh giá</span>
                </div>
                <div class="row">
                    @foreach ($reviews as $review)
                        <div class="col-12 mb-3">
                            <article class="border rounded p-3">
                                <div class="d-flex justify-content-between align-items-start flex-wrap">
                                    <div>
                                        <strong>{{ $review->customer_name ?: 'Khách hàng' }}</strong>
                                        <div class="text-warning" aria-label="{{ $review->so_sao }} sao">
                                            @for ($star = 1; $star <= 5; $star++)
                                                <i class="{{ $star <= (int) $review->so_sao ? 'fas' : 'far' }} fa-star"></i>
                                            @endfor
                                        </div>
                                    </div>
                                    <small class="text-muted">{{ $review->ngay_dang ? \Illuminate\Support\Carbon::parse($review->ngay_dang)->format('d/m/Y') : '' }}</small>
                                </div>
                                @if ($review->variant_label)
                                    <div class="small text-muted mt-1">Phân loại: {{ $review->variant_label }}</div>
                                @endif
                                @if ($review->noi_dung)
                                    <p class="mb-0 mt-2 text-break">{{ $review->noi_dung }}</p>
                                @endif
                                @if (!empty($review->image_urls))
                                    <div class="d-flex flex-wrap mt-2 review-photos" style="gap: 8px;">
                                        @foreach ($review->image_urls as $photoUrl)
                                            <a href="{{ $photoUrl }}" class="review-photo-link" data-toggle="modal" data-target="#reviewPhotoModal" data-src="{{ $photoUrl }}">
                                                <img src="{{ $photoUrl }}" alt="Ảnh đánh giá của khách hàng" class="rounded border" style="width: 80px; height: 80px; object-fit: cover;" loading="lazy">
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($review->phan_hoi)
                                    <div class="bg-light rounded p-3 mt-3">
                                        <strong class="small text-primary">Phản hồi từ cửa hàng</strong>
                                        <p class="mb-0 mt-1">{{ $review->phan_hoi }}</p>
                                    </div>
                                @endif
                            </article>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-muted mb-0">Sản phẩm chưa có đánh giá.</p>
            @endif
        </div>
    </section>

    <div class="modal fade" id="reviewPhotoModal" tabindex="-1" role="dialog" aria-label="Ảnh đánh giá" aria-hidden="true" style="background: rgba(0, 0, 0, .65);">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-body text-center p-2 position-relative">
                    <button type="button" class="close position-absolute" style="right: 12px; top: 6px; z-index: 2;" data-dismiss="modal" aria-label="Đóng"><span aria-hidden="true">&times;</span></button>
                    <img id="reviewPhotoModalImage" alt="Ảnh đánh giá phóng to" class="img-fluid">
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const modal = document.getElementById('reviewPhotoModal');
            const modalImg = document.getElementById('reviewPhotoModalImage');
            if (!modal || !modalImg) return;

            const closeModal = function () {
                modal.classList.remove('show');
                modal.style.display = 'none';
                modal.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('modal-open');
            };

            const openModal = function (src) {
                modalImg.src = src;
                modal.style.display = 'block';
                modal.classList.add('show');
                modal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('modal-open');
            };

            document.querySelectorAll('.review-photo-link').forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    if (link.dataset.src) {
                        openModal(link.dataset.src);
                    }
                });
            });

            modal.querySelectorAll('[data-dismiss="modal"]').forEach(function (btn) {
                btn.addEventListener('click', closeModal);
            });

            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && modal.classList.contains('show')) {
                    closeModal();
                }
            });
        })();
    </script>
@endpush
