@extends('layouts.client')

@section('title', 'Đơn hàng #' . $order->ma_don_hang)
@section('eyebrow', 'AOVU / CHI TIẾT ĐƠN HÀNG')
@section('page_heading', 'Đơn hàng #' . $order->ma_don_hang)
@section('page_subtitle', 'Theo dõi chi tiết sản phẩm, trạng thái vận chuyển và thanh toán.')

@push('styles')
    @include('partials.storefront-bootstrap')
    <style>
        .order-detail-page { max-width: 1100px; margin: 0 auto; }
        .detail-panel {
            background: #fff;
            border: 1px solid #e9ecef;
            border-radius: 14px;
            padding: 22px 24px;
            margin-bottom: 20px;
        }
        .detail-panel-title {
            font-size: 15px;
            font-weight: 800;
            color: #17212b;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .order-item-row {
            padding: 16px 0;
            border-bottom: 1px solid #eef1f4;
        }
        .order-item-row:first-child { padding-top: 0; }
        .order-item-row:last-child { border-bottom: 0; padding-bottom: 0; }
        .order-item-thumb {
            width: 72px;
            height: 88px;
            object-fit: cover;
            border-radius: 8px;
            background: #f3f4f6;
            flex-shrink: 0;
        }
        .order-item-placeholder {
            width: 72px;
            height: 88px;
            border-radius: 8px;
            background: #f3f4f6;
            color: #9ca3af;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 20px;
        }
        .summary-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 7px 0;
            font-size: 14px;
        }
        .summary-line.grand-total {
            border-top: 1px solid #e5e7eb;
            margin-top: 8px;
            padding-top: 14px;
            font-size: 17px;
            font-weight: 800;
            color: #17212b;
        }
        .timeline-list { position: relative; padding-left: 24px; margin: 0; list-style: none; }
        .timeline-list::before {
            content: '';
            position: absolute;
            left: 7px;
            top: 6px;
            bottom: 6px;
            width: 2px;
            background: #e5e7eb;
        }
        .timeline-item { position: relative; padding-bottom: 18px; }
        .timeline-item:last-child { padding-bottom: 0; }
        .timeline-dot {
            position: absolute;
            left: -24px;
            top: 4px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #fff;
            border: 3px solid #adb5bd;
        }
        .timeline-item:first-child .timeline-dot {
            border-color: #17212b;
            background: #17212b;
        }
        .review-box {
            margin-top: 14px;
            padding: 14px 16px;
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 10px;
        }
        .star-rating-group {
            display: inline-flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 4px;
        }
        .star-rating-group input { display: none; }
        .star-rating-group label {
            cursor: pointer;
            font-size: 20px;
            color: #d1d5db;
            margin: 0;
            transition: color .15s ease;
        }
        .star-rating-group input:checked ~ label,
        .star-rating-group label:hover,
        .star-rating-group label:hover ~ label {
            color: #f59e0b;
        }
        @media (max-width: 575.98px) {
            .detail-panel { padding: 16px; }
        }
    </style>
@endpush

@section('content')
    <div class="order-detail-page">
        <div class="mb-3">
            <a href="{{ route('account.orders.index') }}" class="btn btn-link px-0 text-dark font-weight-bold">
                <i class="fas fa-arrow-left mr-1"></i> Quay lại danh sách đơn hàng
            </a>
        </div>

        @if ($errors->any() && !session('error'))
            <div class="alert alert-danger">
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Header tóm tắt mã đơn & trạng thái --}}
        <div class="detail-panel">
            <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap: 14px;">
                <div>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <h1 class="h4 font-weight-bold mb-0">Đơn hàng #{{ $order->ma_don_hang }}</h1>
                        <span class="badge badge-{{ $order->status_badge }} px-2 py-1">{{ $order->status_label }}</span>
                        <span class="badge badge-{{ $order->payment_status_badge }} px-2 py-1">{{ $order->payment_status_label }}</span>
                    </div>
                    <div class="text-muted small mt-2">
                        <span>Ngày đặt: <strong>{{ $order->ngay_dat ? \Illuminate\Support\Carbon::parse($order->ngay_dat)->format('d/m/Y H:i') : '—' }}</strong></span>
                        @if (!empty($order->ngay_hoan_thanh))
                            <span class="mx-2">·</span>
                            <span>Hoàn thành: <strong>{{ \Illuminate\Support\Carbon::parse($order->ngay_hoan_thanh)->format('d/m/Y H:i') }}</strong></span>
                        @endif
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    @if ($canRetryVnPay)
                        <form action="{{ route('shop.checkout.vnpay.retry', $order->ma_don_hang) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-dark btn-sm font-weight-bold">
                                <i class="fas fa-credit-card mr-1"></i> Thanh toán lại qua VNPay
                            </button>
                        </form>
                    @endif

                    @if ($canConfirmReceived)
                        <form action="{{ route('account.orders.confirm-received', $order->id) }}" method="POST" class="d-inline"
                            onsubmit="return confirm('Xác nhận bạn đã nhận đầy đủ sản phẩm của đơn hàng #{{ $order->ma_don_hang }}?');">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm px-3 font-weight-bold">
                                <i class="fas fa-check-circle mr-1"></i> Đã nhận được hàng
                            </button>
                        </form>
                    @endif

                    @if ($canCancel)
                        <button type="button" class="btn btn-outline-danger btn-sm font-weight-bold" data-toggle="collapse" data-target="#cancel-order-collapse" aria-expanded="false">
                            <i class="fas fa-times-circle mr-1"></i> Hủy đơn hàng
                        </button>
                    @endif
                </div>
            </div>

            @if ($canCancel)
                <div class="collapse mt-3 pt-3 border-top" id="cancel-order-collapse">
                    <form action="{{ route('account.orders.cancel', $order->id) }}" method="POST"
                        onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng #{{ $order->ma_don_hang }}?');">
                        @csrf
                        <label for="ly_do_huy" class="small font-weight-bold mb-1">Lý do hủy đơn (không bắt buộc)</label>
                        <div class="d-flex flex-column flex-sm-row" style="gap: 10px;">
                            <input type="text" id="ly_do_huy" name="ly_do_huy" class="form-control form-control-sm"
                                maxlength="255" value="{{ old('ly_do_huy') }}"
                                placeholder="VD: Muốn đổi địa chỉ nhận hàng hoặc phân loại màu/size...">
                            <button type="submit" class="btn btn-danger btn-sm font-weight-bold text-nowrap px-3">
                                Xác nhận hủy đơn
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>

        <div class="row">
            <div class="col-lg-8">
                {{-- Danh sách sản phẩm đã mua & Đánh giá --}}
                <section class="detail-panel" aria-labelledby="order-items-heading">
                    <h2 id="order-items-heading" class="detail-panel-title">
                        <i class="fas fa-shopping-bag text-muted"></i>
                        <span>Sản phẩm đã mua ({{ $items->count() }})</span>
                    </h2>

                    @forelse ($items as $item)
                        <div class="order-item-row">
                            <div class="d-flex align-items-start" style="gap: 14px;">
                                @if ($item->image_url)
                                    <img src="{{ $item->image_url }}" alt="{{ $item->display_name }}" class="order-item-thumb">
                                @else
                                    <div class="order-item-placeholder" aria-hidden="true">
                                        <i class="far fa-image"></i>
                                    </div>
                                @endif

                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap: 8px;">
                                        <div>
                                            @if ($item->product_is_active && $item->product_id)
                                                <a href="{{ route('shop.products.show', $item->product_id) }}" class="font-weight-bold text-dark">
                                                    {{ $item->display_name }}
                                                </a>
                                            @else
                                                <span class="font-weight-bold text-dark">{{ $item->display_name }}</span>
                                            @endif

                                            @if ($item->variant_label !== '')
                                                <div class="text-muted small mt-1">Phân loại: {{ $item->variant_label }}</div>
                                            @endif

                                            @if (!empty($item->ten_khuyen_mai))
                                                <div class="small text-danger mt-1">
                                                    <i class="fas fa-tag mr-1"></i>{{ $item->ten_khuyen_mai }}
                                                    @if (!empty($item->phan_tram_giam))
                                                        (-{{ rtrim(rtrim(number_format((float) $item->phan_tram_giam, 2, ',', '.'), '0'), ',') }}%)
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                        <div class="text-right">
                                            @if (isset($item->gia_goc) && (float) $item->gia_goc > (float) $item->don_gia)
                                                <div class="price-old">{{ number_format((float) $item->gia_goc, 0, ',', '.') }} ₫</div>
                                            @endif
                                            <div class="font-weight-bold">{{ number_format((float) $item->don_gia, 0, ',', '.') }} ₫</div>
                                            <div class="text-muted small">x{{ (int) ($item->so_luong ?? 0) }}</div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mt-2 pt-1">
                                        <span class="text-muted small">Thành tiền:</span>
                                        <strong class="text-dark">{{ number_format((int) $item->line_total, 0, ',', '.') }} ₫</strong>
                                    </div>
                                </div>
                            </div>

                            {{-- Khối đánh giá sản phẩm khi đơn hàng đã hoàn thành --}}
                            @if ($canReview)
                                @if ($item->is_reviewed && $item->review)
                                    <div class="review-box">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-1">
                                            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                                <span class="badge badge-success px-2 py-1">
                                                    <i class="fas fa-check mr-1"></i>Đã đánh giá
                                                </span>
                                                <span class="text-warning" aria-label="{{ (int) $item->review->so_sao }} sao">
                                                    @for ($star = 1; $star <= 5; $star++)
                                                        <i class="{{ $star <= (int) $item->review->so_sao ? 'fas' : 'far' }} fa-star"></i>
                                                    @endfor
                                                    <strong class="text-dark small ml-1">{{ (int) $item->review->so_sao }}/5 sao</strong>
                                                </span>
                                                @if (!empty($item->review->variant_label))
                                                    <span class="badge badge-light border text-secondary px-2 py-1">
                                                        Phân loại: {{ $item->review->variant_label }}
                                                    </span>
                                                @endif
                                            </div>
                                            @if (!empty($item->review->ngay_dang))
                                                <small class="text-muted">{{ \Illuminate\Support\Carbon::parse($item->review->ngay_dang)->format('d/m/Y H:i') }}</small>
                                            @endif
                                        </div>
                                        @if (!empty($item->review->noi_dung))
                                            <p class="mb-0 mt-2 small text-dark text-break">{{ $item->review->noi_dung }}</p>
                                        @endif
                                        @if (!empty($item->review->review_images))
                                            <div class="d-flex flex-wrap mt-2" style="gap: 8px;">
                                                @foreach ($item->review->review_images as $reviewImageUrl)
                                                    <a href="{{ $reviewImageUrl }}" target="_blank" rel="noopener">
                                                        <img src="{{ $reviewImageUrl }}" alt="Ảnh đánh giá"
                                                            style="width: 68px; height: 68px; object-fit: cover; border-radius: 8px; border: 1px solid #dee2e6;">
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                        @if (!empty($item->review->phan_hoi))
                                            <div class="bg-white border rounded p-2 mt-2 small">
                                                <strong class="text-primary">Phản hồi từ AOVU Shop:</strong>
                                                <div class="mt-1">{{ $item->review->phan_hoi }}</div>
                                            </div>
                                        @endif
                                    </div>
                                @elseif ($item->product_exists && $item->product_id)
                                    @php
                                        $isCurrentOldItem = (int) old('chi_tiet_don_hang_id') === (int) $item->id;
                                        $selectedStars = $isCurrentOldItem ? (int) old('so_sao', 5) : 5;
                                    @endphp
                                    <div class="review-box">
                                        <form action="{{ route('account.orders.reviews.store', $order->id) }}" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            <input type="hidden" name="chi_tiet_don_hang_id" value="{{ $item->id }}">
                                            <input type="hidden" name="san_pham_id" value="{{ $item->product_id }}">

                                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                                                <div>
                                                    <strong class="small text-dark">
                                                        <i class="far fa-star text-warning mr-1"></i>Đánh giá sản phẩm này
                                                    </strong>
                                                    @if (!empty($item->variant_label))
                                                        <span class="badge badge-light border text-secondary ml-1">Phân loại: {{ $item->variant_label }}</span>
                                                    @endif
                                                </div>
                                                <div class="star-rating-group" role="radiogroup" aria-label="Chọn số sao từ 1 đến 5">
                                                    @for ($star = 5; $star >= 1; $star--)
                                                        <input type="radio"
                                                            id="star-{{ $item->id }}-{{ $star }}"
                                                            name="so_sao"
                                                            value="{{ $star }}"
                                                            @checked($selectedStars === $star)>
                                                        <label for="star-{{ $item->id }}-{{ $star }}" title="{{ $star }} sao">
                                                            <i class="fas fa-star"></i>
                                                        </label>
                                                    @endfor
                                                </div>
                                            </div>

                                            <div class="form-group mb-2">
                                                <textarea name="noi_dung" rows="2" class="form-control form-control-sm" maxlength="2000"
                                                    placeholder="Chia sẻ cảm nhận của bạn về chất liệu, form dáng sản phẩm..." required>{{ $isCurrentOldItem ? old('noi_dung') : '' }}</textarea>
                                            </div>

                                            <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                                                <div class="small text-muted">
                                                    <label class="mb-0 font-weight-bold text-secondary mr-2" for="review-images-{{ $item->id }}">
                                                        <i class="far fa-image mr-1"></i>Hình ảnh thực tế (tối đa 3 ảnh):
                                                    </label>
                                                    <input type="file"
                                                        id="review-images-{{ $item->id }}"
                                                        name="hinh_anh[]"
                                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                                        multiple
                                                        class="form-control-file d-inline-block w-auto small">
                                                </div>
                                                <button type="submit" class="btn btn-dark btn-sm font-weight-bold px-3">
                                                    Gửi đánh giá
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                @endif
                            @endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">Đơn hàng chưa có chi tiết sản phẩm.</p>
                    @endforelse
                </section>

                {{-- Tổng kết chi phí đơn hàng --}}
                <section class="detail-panel" aria-labelledby="order-pricing-heading">
                    <h2 id="order-pricing-heading" class="detail-panel-title">
                        <i class="fas fa-receipt text-muted"></i>
                        <span>Chi tiết thanh toán</span>
                    </h2>

                    <div class="summary-line">
                        <span class="text-muted">Tạm tính tiền hàng</span>
                        <span>{{ number_format($pricing['gross_total'], 0, ',', '.') }} ₫</span>
                    </div>

                    @if ($pricing['has_breakdown'])
                        @if ($pricing['promotion_discount'] > 0)
                            <div class="summary-line">
                                <span class="text-muted">Giảm giá khuyến mãi sản phẩm</span>
                                <span class="text-success">-{{ number_format($pricing['promotion_discount'], 0, ',', '.') }} ₫</span>
                            </div>
                        @endif
                        <div class="summary-line">
                            <span class="text-muted">
                                Giảm giá voucher
                                @if (!empty($order->voucher_code))
                                    <span class="badge badge-light border ml-1">{{ $order->voucher_code }}</span>
                                @endif
                            </span>
                            <span class="{{ $pricing['voucher_discount'] > 0 ? 'text-success' : '' }}">
                                -{{ number_format($pricing['voucher_discount'], 0, ',', '.') }} ₫
                            </span>
                        </div>
                    @else
                        <div class="summary-line">
                            <span class="text-muted">
                                Giảm giá
                                @if (!empty($order->voucher_code))
                                    <span class="badge badge-light border ml-1">{{ $order->voucher_code }}</span>
                                @endif
                            </span>
                            <span class="{{ $pricing['total_discount'] > 0 ? 'text-success' : '' }}">
                                -{{ number_format($pricing['total_discount'], 0, ',', '.') }} ₫
                            </span>
                        </div>
                    @endif

                    <div class="summary-line">
                        <span class="text-muted">Phí vận chuyển</span>
                        <span>
                            @if ($pricing['shipping_fee'] <= 0)
                                Miễn phí (0 ₫)
                            @else
                                {{ number_format($pricing['shipping_fee'], 0, ',', '.') }} ₫
                            @endif
                        </span>
                    </div>

                    <div class="summary-line grand-total">
                        <span>Tổng thanh toán</span>
                        <span>{{ number_format($pricing['total'], 0, ',', '.') }} ₫</span>
                    </div>
                </section>

                {{-- Đổi / Trả từng sản phẩm & Hoàn tiền vào Ví --}}
                @if (!empty($canRequestReturn) || ($returnRequests ?? collect())->isNotEmpty() || (in_array((int) $order->trang_thai, [\App\Models\Order::STATUS_COMPLETED, \App\Models\Order::STATUS_PARTIAL_RETURN], true) && ! ($isWithinReturnWindow ?? true)))
                    <section class="detail-panel" aria-labelledby="order-return-heading">
                        <h2 id="order-return-heading" class="detail-panel-title">
                            <i class="fas fa-undo-alt text-muted"></i>
                            <span>Yêu cầu Đổi / Trả sản phẩm &amp; Hoàn tiền</span>
                        </h2>

                        @if (($returnRequests ?? collect())->isNotEmpty())
                            <div class="mb-3">
                                @foreach ($returnRequests as $rr)
                                    @php
                                        $rrItem = collect($items)->firstWhere('id', (int) $rr->chi_tiet_don_hang_id);
                                    @endphp
                                    <div class="p-3 mb-2 border rounded bg-light">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap:8px;">
                                            <strong>Phiếu #{{ $rr->id }} · {{ $rr->typeLabel() }}</strong>
                                            <span class="badge badge-{{ $rr->statusBadge() }}">{{ $rr->statusLabel() }}</span>
                                        </div>
                                        <div class="small text-dark mt-1">
                                            Sản phẩm: <strong>{{ $rrItem->ten_san_pham ?? ('Mục #'.$rr->chi_tiet_don_hang_id) }}</strong> (SL: {{ $rr->so_luong }})
                                        </div>
                                        <div class="small text-muted mt-1">Lý do: {{ $rr->ly_do }}</div>
                                        @if (!empty($rr->phan_hoi))
                                            <div class="small text-primary mt-1">Phản hồi từ AOVU: {{ $rr->phan_hoi }}</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if (!empty($canRequestReturn) && ($returnableItems ?? collect())->isNotEmpty())
                            <form method="POST" action="{{ route('account.orders.returns.store', $order->id) }}" enctype="multipart/form-data">
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-7">
                                        <label for="return_item_id" class="small font-weight-bold">Chọn sản phẩm cần đổi/trả (hỗ trợ hoàn trả từng món)</label>
                                        <select name="chi_tiet_don_hang_id" id="return_item_id" class="form-control form-control-sm" required>
                                            @foreach ($returnableItems as $rItem)
                                                <option value="{{ $rItem->id }}">
                                                    {{ $rItem->ten_san_pham }} (Còn {{ $rItem->remaining_returnable_qty }} sản phẩm · {{ number_format((int) $rItem->don_gia, 0, ',', '.') }}₫)
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group col-md-2">
                                        <label for="return_qty" class="small font-weight-bold">Số lượng</label>
                                        <input type="number" name="so_luong" id="return_qty" class="form-control form-control-sm" value="1" min="1" max="100" required>
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label for="return_type" class="small font-weight-bold">Hình thức</label>
                                        <select name="loai_yeu_cau" id="return_type" class="form-control form-control-sm" required>
                                            <option value="{{ \App\Models\ReturnRequest::TYPE_RETURN }}">Trả hàng &amp; Hoàn tiền vào Ví</option>
                                            <option value="{{ \App\Models\ReturnRequest::TYPE_EXCHANGE }}">Đổi sản phẩm / Đổi size</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="ly_do_chinh" class="small font-weight-bold">Lý do chính</label>
                                        <select name="ly_do_chinh" id="ly_do_chinh" class="form-control form-control-sm" required>
                                            <option value="Sản phẩm không vừa size / muốn đổi size">Sản phẩm không vừa size / muốn đổi size</option>
                                            <option value="Giao sai mẫu / sai màu sắc">Giao sai mẫu / sai màu sắc</option>
                                            <option value="Sản phẩm bị lỗi đường may / hư hỏng">Sản phẩm bị lỗi đường may / hư hỏng</option>
                                            <option value="Không đúng mô tả sản phẩm">Không đúng mô tả sản phẩm</option>
                                            <option value="Lý do khác">Lý do khác</option>
                                        </select>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="return_image" class="small font-weight-bold">Ảnh minh chứng (tùy chọn)</label>
                                        <input type="file" name="hinh_anh" id="return_image" class="form-control-file form-control-sm" accept="image/*">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="ly_do_chi_tiet" class="small font-weight-bold">Mô tả thêm (tùy chọn)</label>
                                    <textarea name="ly_do_chi_tiet" id="ly_do_chi_tiet" rows="2" class="form-control form-control-sm" placeholder="Mô tả tình trạng sản phẩm hoặc size muốn đổi..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-outline-primary btn-sm font-weight-bold">
                                    <i class="fas fa-paper-plane mr-1"></i> Gửi yêu cầu Đổi / Trả
                                </button>
                            </form>
                        @elseif (in_array((int) $order->trang_thai, [\App\Models\Order::STATUS_COMPLETED, \App\Models\Order::STATUS_PARTIAL_RETURN], true) && ! ($isWithinReturnWindow ?? true))
                            <div class="alert alert-secondary small mb-0">
                                <i class="fas fa-clock mr-1"></i> Đã quá thời hạn 7 ngày kể từ khi hoàn thành đơn hàng nên không thể gửi yêu cầu đổi/trả mới.
                            </div>
                        @endif
                    </section>
                @endif

                {{-- Timeline lịch sử trạng thái --}}
                <section class="detail-panel" aria-labelledby="order-timeline-heading">
                    <h2 id="order-timeline-heading" class="detail-panel-title">
                        <i class="fas fa-stream text-muted"></i>
                        <span>Lịch sử trạng thái đơn hàng</span>
                    </h2>

                    @if ($timeline->isNotEmpty())
                        <ul class="timeline-list">
                            @foreach ($timeline as $entry)
                                <li class="timeline-item">
                                    <span class="timeline-dot" aria-hidden="true"></span>
                                    <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                        <span class="badge badge-{{ $entry->status_badge }}">{{ $entry->status_label }}</span>
                                        <span class="text-muted small">
                                            {{ !empty($entry->ngay_cap_nhat) ? \Illuminate\Support\Carbon::parse($entry->ngay_cap_nhat)->format('d/m/Y H:i') : '—' }}
                                        </span>
                                    </div>
                                    @if (!empty($entry->ghi_chu))
                                        <div class="mt-1 small text-dark">{{ $entry->ghi_chu }}</div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-muted small mb-0">Chưa có bản ghi lịch sử trạng thái.</p>
                    @endif
                </section>
            </div>

            {{-- Cột phải: Thông tin người nhận & phương thức thanh toán --}}
            <div class="col-lg-4">
                <section class="detail-panel" aria-labelledby="receiver-info-heading">
                    <h2 id="receiver-info-heading" class="detail-panel-title">
                        <i class="fas fa-map-marker-alt text-muted"></i>
                        <span>Thông tin nhận hàng</span>
                    </h2>
                    <div class="mb-2">
                        <div class="text-muted small">Người nhận</div>
                        <div class="font-weight-bold">{{ $order->ten_nguoi_nhan ?: 'Khách hàng' }}</div>
                    </div>
                    <div class="mb-2">
                        <div class="text-muted small">Số điện thoại</div>
                        <div>{{ $order->sdt_nguoi_nhan ?: '—' }}</div>
                    </div>
                    @if (!empty($order->email_nguoi_nhan))
                        <div class="mb-2">
                            <div class="text-muted small">Email</div>
                            <div class="text-break">{{ $order->email_nguoi_nhan }}</div>
                        </div>
                    @endif
                    <div class="mb-2">
                        <div class="text-muted small">Địa chỉ giao hàng</div>
                        <div>{{ $order->dia_chi_nguoi_nhan ?: 'Chưa cập nhật địa chỉ' }}</div>
                    </div>
                    @if (!empty($order->ghi_chu))
                        <div class="pt-2 mt-2 border-top">
                            <div class="text-muted small">Ghi chú đơn hàng</div>
                            <div class="small">{{ $order->ghi_chu }}</div>
                        </div>
                    @endif
                </section>

                <section class="detail-panel" aria-labelledby="payment-info-heading">
                    <h2 id="payment-info-heading" class="detail-panel-title">
                        <i class="fas fa-wallet text-muted"></i>
                        <span>Phương thức & Thanh toán</span>
                    </h2>
                    <div class="mb-2">
                        <div class="text-muted small">Phương thức thanh toán</div>
                        <div class="font-weight-bold">{{ $order->payment_method_name ?: 'Thanh toán khi nhận hàng (COD)' }}</div>
                    </div>
                    <div class="mb-2">
                        <div class="text-muted small">Trạng thái thanh toán</div>
                        <div>
                            <span class="badge badge-{{ $order->payment_status_badge }} px-2 py-1">{{ $order->payment_status_label }}</span>
                        </div>
                    </div>
                    @if (!empty($order->ma_giao_dich_thanh_toan))
                        <div class="mb-2">
                            <div class="text-muted small">Mã giao dịch</div>
                            <div class="small font-weight-bold">{{ $order->ma_giao_dich_thanh_toan }}</div>
                        </div>
                    @endif
                    @if (!empty($order->ngay_thanh_toan))
                        <div class="mb-0">
                            <div class="text-muted small">Thời gian thanh toán</div>
                            <div class="small">{{ \Illuminate\Support\Carbon::parse($order->ngay_thanh_toan)->format('d/m/Y H:i') }}</div>
                        </div>
                    @endif

                    @if ($bankTransferInfo)
                        <div class="border-top pt-3 mt-3 text-center">
                            <img src="{{ $bankTransferInfo['qr_url'] }}" alt="VietQR {{ $order->ma_don_hang }}" class="img-fluid rounded border mb-2" style="max-width: 210px;">
                            <div class="small text-left bg-light rounded p-2">
                                <div><span class="text-muted">Ngân hàng:</span> <strong>{{ $bankTransferInfo['bank_name'] }}</strong></div>
                                <div><span class="text-muted">Số TK:</span> <strong>{{ $bankTransferInfo['account_number'] }}</strong></div>
                                <div><span class="text-muted">Nội dung:</span> <strong>{{ $bankTransferInfo['transfer_content'] }}</strong></div>
                            </div>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </div>
@endsection
