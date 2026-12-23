@extends('layouts.client')

@section('title', 'Lịch sử đơn hàng')
@section('eyebrow', 'AOVU / ĐƠN HÀNG CỦA TÔI')
@section('page_heading', 'Lịch sử đơn hàng')
@section('page_subtitle', 'Theo dõi tiến độ xử lý, trạng thái giao nhận và đánh giá sản phẩm đã mua.')

@push('styles')
    @include('partials.storefront-bootstrap')
    <style>
        .orders-page { max-width: 1080px; margin: 0 auto; }
        .order-filter-bar { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 22px; }
        .order-filter-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 16px;
            border-radius: 999px;
            border: 1px solid #e2e6ea;
            background: #fff;
            color: #303b46;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none !important;
            transition: all .18s ease;
        }
        .order-filter-pill:hover { border-color: #17212b; color: #17212b; }
        .order-filter-pill.active {
            background: #17212b;
            border-color: #17212b;
            color: #fff;
        }
        .order-filter-count {
            display: inline-block;
            min-width: 20px;
            padding: 1px 6px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
            background: #f1f3f5;
            color: #495057;
        }
        .order-filter-pill.active .order-filter-count {
            background: rgba(255, 255, 255, .2);
            color: #fff;
        }
        .order-card {
            background: #fff;
            border: 1px solid #e9ecef;
            border-radius: 14px;
            padding: 20px 22px;
            margin-bottom: 16px;
            transition: box-shadow .2s ease, border-color .2s ease;
        }
        .order-card:hover {
            border-color: #cfd6dd;
            box-shadow: 0 10px 26px rgba(23, 33, 43, .06);
        }
        .order-code { font-size: 15px; font-weight: 800; color: #17212b; letter-spacing: .02em; }
        .order-meta { font-size: 13px; color: #6c7885; }
        .order-total-label { font-size: 12px; color: #6c7885; text-transform: uppercase; letter-spacing: .06em; }
        .order-total-value { font-size: 18px; font-weight: 800; color: #17212b; }
        .order-empty-card {
            background: #fff;
            border: 1px solid #e9ecef;
            border-radius: 16px;
            padding: 54px 24px;
            text-align: center;
        }
        .order-stepper {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 16px;
            padding: 12px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #eef2f7;
        }
        .order-step {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: #94a3b8;
            font-weight: 600;
        }
        .order-step-dot {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            border: 2px solid #cbd5e1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            flex-shrink: 0;
            background: #fff;
        }
        .order-step.is-done {
            color: #15803d;
        }
        .order-step.is-done .order-step-dot {
            border-color: #16a34a;
            background: #16a34a;
            color: #fff;
        }
        .order-step.is-current {
            color: #164de0;
        }
        .order-step.is-current .order-step-dot {
            border-color: #164de0;
            background: #eef3ff;
            color: #164de0;
        }
        .order-items-list {
            border: 1px solid #eef2f7;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 14px;
        }
        .order-item-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            border-bottom: 1px solid #f1f5f9;
            background: #fff;
        }
        .order-item-row:last-child {
            border-bottom: 0;
        }
        .order-item-thumb {
            width: 54px;
            height: 64px;
            border-radius: 8px;
            object-fit: cover;
            background: #f3f5fa;
            flex-shrink: 0;
        }
        @media (max-width: 575.98px) {
            .order-card { padding: 16px; }
            .order-filter-pill { padding: 7px 12px; font-size: 12px; }
            .order-stepper { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
@endpush

@section('content')
    <div class="orders-page">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
            <div>
                <div class="section-eyebrow mb-1">Tài khoản của tôi</div>
                <h1 class="h3 font-weight-bold mb-1">Lịch sử đơn hàng</h1>
                <p class="text-muted mb-0">Theo dõi tiến độ xử lý, trạng thái giao nhận và đánh giá sản phẩm đã mua.</p>
            </div>
            <div class="mt-3 mt-sm-0">
                <a href="{{ route('account.addresses.index') }}" class="btn btn-outline-secondary btn-sm mr-2">
                    <i class="fas fa-map-marker-alt mr-1"></i> Sổ địa chỉ
                </a>
                <a href="{{ route('account.profile') }}" class="btn btn-outline-dark btn-sm">
                    <i class="fas fa-user mr-1"></i> Hồ sơ tài khoản
                </a>
            </div>
        </div>

        <nav class="order-filter-bar" aria-label="Bộ lọc trạng thái đơn hàng">
            @foreach ($filterTabs as $tabKey => $tab)
                @php
                    $isActive = $activeTab === $tabKey;
                    $tabUrl = $tabKey === 'all'
                        ? route('account.orders.index')
                        : route('account.orders.index', ['status' => $tabKey]);
                    $count = (int) ($tabCounts[$tabKey] ?? 0);
                @endphp
                <a href="{{ $tabUrl }}" class="order-filter-pill {{ $isActive ? 'active' : '' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="order-filter-count">{{ $count }}</span>
                </a>
            @endforeach
        </nav>

        @forelse ($orders as $order)
            <article class="order-card">
                <div class="d-flex flex-wrap justify-content-between align-items-start pb-3 mb-3 border-bottom">
                    <div>
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                            <span class="order-code">#{{ $order->ma_don_hang }}</span>
                            <span class="badge badge-{{ $order->status_badge }} px-2 py-1">{{ $order->status_label }}</span>
                            <span class="badge badge-{{ $order->payment_status_badge }} px-2 py-1">{{ $order->payment_status_label }}</span>
                        </div>
                        <div class="order-meta mt-1">
                            <i class="far fa-clock mr-1"></i>
                            Ngày đặt: {{ $order->ngay_dat ? \Illuminate\Support\Carbon::parse($order->ngay_dat)->format('d/m/Y H:i') : '—' }}
                            @if (!empty($order->payment_method_name))
                                <span class="mx-1">·</span>
                                <span>{{ $order->payment_method_name }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="text-sm-right mt-2 mt-sm-0">
                        <div class="order-total-label">Tổng thanh toán</div>
                        <div class="order-total-value">{{ number_format((float) $order->tong_tien, 0, ',', '.') }} ₫</div>
                    </div>
                </div>

                @php
                    $orderStatus = (int) ($order->trang_thai ?? \App\Models\Order::STATUS_PENDING);
                    $progressStep = (int) ($order->progress_step ?? 0);
                    $steps = [
                        1 => 'Chờ xác nhận',
                        2 => 'Đang xử lý',
                        3 => 'Đang giao hàng',
                        4 => 'Hoàn thành',
                    ];
                @endphp

                @if ($progressStep > 0)
                    <div class="order-stepper" aria-label="Tiến độ đơn hàng">
                        @foreach ($steps as $stepIndex => $stepLabel)
                            <div class="order-step {{ $progressStep > $stepIndex ? 'is-done' : ($progressStep === $stepIndex ? 'is-current' : '') }}">
                                <span class="order-step-dot">
                                    @if ($progressStep >= $stepIndex)
                                        ✓
                                    @else
                                        {{ $stepIndex }}
                                    @endif
                                </span>
                                <span>{{ $stepLabel }}</span>
                            </div>
                        @endforeach
                    </div>
                @elseif ($orderStatus === \App\Models\Order::STATUS_PARTIAL_RETURN)
                    <div class="alert alert-info border py-2 px-3 small mb-3">
                        <i class="fas fa-undo mr-1"></i>Đơn hàng đã được hoàn trả một phần.
                    </div>
                @elseif ($orderStatus === \App\Models\Order::STATUS_RETURNED)
                    <div class="alert alert-secondary border py-2 px-3 small mb-3">
                        <i class="fas fa-undo-alt mr-1"></i>Đơn hàng đã được trả hàng và hoàn tiền.
                    </div>
                @else
                    <div class="alert alert-light border py-2 px-3 small text-danger mb-3">
                        <i class="fas fa-times-circle mr-1"></i>Đơn hàng này đã bị hủy.
                    </div>
                @endif

                @if (!empty($order->items) && $order->items->isNotEmpty())
                    <div class="order-items-list">
                        @foreach ($order->items as $item)
                            <div class="order-item-row">
                                @if (!empty($item->image_url))
                                    <img src="{{ $item->image_url }}" alt="{{ $item->display_name }}" class="order-item-thumb">
                                @else
                                    <div class="order-item-thumb d-flex align-items-center justify-content-center text-muted small">AOVU</div>
                                @endif
                                <div class="flex-grow-1 min-w-0">
                                    @if ($item->product_exists && $item->product_is_active && $item->product_id)
                                        <a href="{{ route('shop.products.show', $item->product_id) }}" class="font-weight-bold text-dark d-block text-truncate">
                                            {{ $item->display_name }}
                                        </a>
                                    @else
                                        <strong class="text-dark d-block text-truncate">{{ $item->display_name }}</strong>
                                    @endif
                                    <div class="small text-muted">
                                        @if (!empty($item->variant_label))
                                            <span>Phân loại: {{ $item->variant_label }}</span> ·
                                        @endif
                                        <span>Số lượng: <strong>x{{ (int) $item->so_luong }}</strong></span>
                                        · <span>Đơn giá: {{ number_format((float) $item->don_gia, 0, ',', '.') }} ₫</span>
                                    </div>
                                </div>
                                <div class="text-right font-weight-bold text-dark small text-nowrap">
                                    {{ number_format((int) $item->line_total, 0, ',', '.') }} ₫
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="d-flex flex-wrap justify-content-between align-items-center">
                    <div class="text-muted small pr-sm-3 mb-2 mb-sm-0">
                        <div>
                            Người nhận: <strong>{{ $order->ten_nguoi_nhan ?: 'Khách hàng' }}</strong>
                            @if (!empty($order->total_quantity))
                                · {{ (int) $order->total_quantity }} sản phẩm
                            @endif
                        </div>
                    </div>

                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <a href="{{ route('account.orders.show', $order->id) }}" class="btn btn-dark btn-sm px-3 font-weight-bold">
                            Xem chi tiết <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <div class="order-empty-card">
                <div class="mb-3 text-muted" style="font-size: 42px;">
                    <i class="fas fa-box-open"></i>
                </div>
                <h2 class="h5 font-weight-bold mb-2">Chưa có đơn hàng nào</h2>
                <p class="text-muted mb-4">
                    @if ($activeTab !== 'all')
                        Không tìm thấy đơn hàng nào ở trạng thái đã chọn.
                    @else
                        Bạn chưa đặt đơn hàng nào tại AOVU Shop. Hãy khám phá các thiết kế mới nhất nhé!
                    @endif
                </p>
                @if ($activeTab !== 'all')
                    <a href="{{ route('account.orders.index') }}" class="btn btn-outline-dark mr-2">Xem tất cả đơn hàng</a>
                @endif
                <a href="{{ route('shop.products.index') }}" class="btn btn-dark px-4">Mua sắm ngay</a>
            </div>
        @endforelse

        @if ($orders->hasPages())
            <div class="d-flex justify-content-center mt-4">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
@endsection
