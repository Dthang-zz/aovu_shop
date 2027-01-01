@extends('layouts.client')

@php
    $vndPerPoint = \App\Services\SettingService::int('loyalty_vnd_per_point', 10000, 1);
    $vndPerPointLabel = number_format($vndPerPoint, 0, ',', '.').'₫';
@endphp

@section('title', 'Tích điểm đổi quà')
@section('eyebrow', 'AOVU / LOYALTY')
@section('page_heading', 'Tích điểm đổi quà')
@section('page_subtitle', 'Nhận 1 điểm cho mỗi '.$vndPerPointLabel.' khi đơn hàng hoàn thành và đổi lấy mã giảm giá hoặc quà tặng độc quyền.')

@push('styles')
<style>
.loyalty-wrap{max-width:1440px;margin:0 auto;padding:8px var(--gutter) 84px;display:grid;gap:28px}
.loyalty-hero{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:20px;padding:28px;border-radius:18px;background:linear-gradient(115deg,#102f83,#1d5af0);color:#fff}
.loyalty-points{font:500 44px 'Playfair Display',serif;line-height:1}
.loyalty-alert{padding:12px 16px;border-radius:10px;background:#eaf8f0;color:#187747;font-size:13px}
.loyalty-alert.error{background:#fff0f1;color:#b42332}
.reward-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}
.reward-card{background:#fff;border:1px solid #e8edf5;border-radius:16px;padding:22px;display:flex;flex-direction:column;gap:10px}
.reward-card.is-gift{border-color:#fed7aa;background:linear-gradient(180deg,#fffdf9,#fff)}
.reward-badges{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.reward-cost{display:inline-block;padding:5px 12px;border-radius:999px;background:#edf2ff;color:#164de0;font-size:12px;font-weight:700}
.reward-type-badge{display:inline-block;padding:4px 10px;border-radius:999px;font-size:11px;font-weight:700}
.reward-type-voucher{background:#eff4ff;color:#1d4ed8}
.reward-type-gift{background:#ffedd5;color:#c2410c}
.reward-btn{margin-top:auto;padding:10px 16px;border:0;border-radius:999px;background:#164de0;color:#fff;font-size:12px;font-weight:700;cursor:pointer;width:100%}
.reward-card.is-gift .reward-btn:not(:disabled){background:#ea580c}
.reward-btn:disabled{background:#d4dce8;color:#7d8798;cursor:not-allowed}
.history-card{background:#fff;border:1px solid #e8edf5;border-radius:16px;padding:22px;overflow-x:auto}
.history-table{width:100%;border-collapse:collapse;font-size:13px}
.history-table th{text-align:left;padding:10px;border-bottom:1px solid #e9edf4;color:#7a8599;font-size:11px;text-transform:uppercase}
.history-table td{padding:12px 10px;border-bottom:1px solid #f2f4f8}
@media(max-width:960px){.reward-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
<div class="loyalty-wrap">
    @if (session('success'))
        <div class="loyalty-alert">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="loyalty-alert error">{{ $errors->first() }}</div>
    @endif

    <section class="loyalty-hero">
        <div>
            <div style="font-size:11px;letter-spacing:.18em;opacity:.85;margin-bottom:8px">ĐIỂM THƯỞNG CỦA BẠN</div>
            <div class="loyalty-points">{{ number_format($points) }} điểm</div>
            <p style="margin:8px 0 0;font-size:13px;opacity:.9">Tích lũy tự động 1 điểm / {{ $vndPerPointLabel }} ngay khi đơn hàng hoàn thành.</p>
        </div>
        <a href="{{ route('account.orders.index') }}" style="padding:11px 20px;border-radius:999px;border:1px solid #ffffff70;color:#fff;font-size:12px;font-weight:700">Xem đơn hàng của tôi →</a>
    </section>

    <section>
        <h2 style="margin:0 0 16px;font:500 24px 'Playfair Display',serif;color:#172033">Đổi điểm lấy mã giảm giá hoặc quà tặng</h2>
        @if ($rewards->isEmpty())
            <div class="history-card" style="text-align:center;color:#6c7689">Hiện chưa có phần quà nào khả dụng.</div>
        @else
            <div class="reward-grid">
                @foreach ($rewards as $reward)
                    @php
                        $canRedeem = $reward->isAvailable() && $points >= $reward->diem_can;
                        $isGift = ($reward->loai_qua ?? 'voucher') === 'gift';
                    @endphp
                    <article class="reward-card {{ $isGift ? 'is-gift' : '' }}">
                        <div class="reward-badges">
                            <span class="reward-cost">{{ number_format($reward->diem_can) }} điểm</span>
                            <span class="reward-type-badge {{ $isGift ? 'reward-type-gift' : 'reward-type-voucher' }}">
                                {{ $isGift ? '🎁 Quà tặng hiện vật' : '🎟 Mã giảm giá' }}
                            </span>
                        </div>
                        <h3 style="margin:0;font-size:17px;color:#172033">{{ $reward->ten_qua }}</h3>
                        @if ($reward->mo_ta)
                            <p style="margin:0;font-size:13px;color:#667085">{{ $reward->mo_ta }}</p>
                        @endif
                        @if ($reward->so_luong !== null)
                            <div style="font-size:12px;color:#7a8599">
                                Còn lại: <strong>{{ max(0, (int) $reward->so_luong - (int) $reward->da_doi) }}</strong> / {{ (int) $reward->so_luong }} lượt đổi
                            </div>
                        @endif
                        <form method="POST" action="{{ route('loyalty.redeem') }}" style="margin-top:auto">
                            @csrf
                            <input type="hidden" name="reward_id" value="{{ $reward->id }}">
                            <button type="submit" class="reward-btn" @disabled(! $canRedeem)>
                                @if (! $reward->isAvailable())
                                    Đã hết lượt đổi
                                @elseif ($points < $reward->diem_can)
                                    Cần thêm {{ number_format($reward->diem_can - $points) }} điểm
                                @else
                                    {{ $isGift ? 'Đổi quà tặng ngay' : 'Đổi mã giảm giá' }}
                                @endif
                            </button>
                        </form>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="history-card">
        <h2 style="margin:0 0 14px;font:500 22px 'Playfair Display',serif;color:#172033">Lịch sử tích &amp; đổi điểm</h2>
        @if ($histories->isEmpty())
            <p style="margin:0;color:#6c7689;font-size:13px">Bạn chưa có giao dịch điểm thưởng nào.</p>
        @else
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Nội dung</th>
                        <th>Mã Voucher / Mã nhận quà</th>
                        <th>Biến động</th>
                        <th>Số dư điểm sau giao dịch</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($histories as $item)
                        @php
                            $isGiftCode = !empty($item->voucher_code) && \Illuminate\Support\Str::startsWith((string) $item->voucher_code, 'GIFT-');
                        @endphp
                        <tr>
                            <td>{{ $item->created_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ $item->mo_ta }}</td>
                            <td>
                                @if ($item->voucher_code)
                                    <code style="padding:3px 8px;background:{{ $isGiftCode ? '#ffedd5' : '#f4f7ff' }};color:{{ $isGiftCode ? '#c2410c' : '#164de0' }};border-radius:6px;font-weight:700">{{ $item->voucher_code }}</code>
                                @else
                                    —
                                @endif
                            </td>
                            <td style="font-weight:700;color:{{ $item->diem_thay_doi >= 0 ? '#187747' : '#b42332' }}">
                                {{ $item->diem_thay_doi >= 0 ? '+' : '' }}{{ number_format($item->diem_thay_doi) }} điểm
                            </td>
                            <td style="font-weight:700;color:#172033">{{ number_format((int)($item->diem_sau_giao_dich ?? 0)) }} điểm</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
@endsection
