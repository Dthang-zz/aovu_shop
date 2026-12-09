<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Promotion;
use App\Models\Voucher;
use App\Services\PromotionPricingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class PromotionPageController extends Controller
{
    /**
     * Trang hiển thị chương trình khuyến mãi và mã giảm giá đang hoạt động.
     */
    public function index(PromotionPricingService $pricing): View
    {
        $now = now();
        $savedVoucherCodes = $this->savedVoucherCodes();
        $savedLookup = array_fill_keys($savedVoucherCodes, true);

        $promotions = Schema::hasTable('promotions')
            ? Promotion::query()
                ->with(['products' => function ($query): void {
                    $query->where('trang_thai', true)->orderByDesc('noi_bat')->orderByDesc('id');
                }])
                ->where('trang_thai', true)
                ->where('ngay_bat_dau', '<=', $now)
                ->where('ngay_ket_thuc', '>=', $now)
                ->orderByDesc('phan_tram_giam')
                ->orderBy('id')
                ->get()
            : collect();

        $promoProducts = $promotions
            ->flatMap(fn (Promotion $promotion) => $promotion->products)
            ->unique('id')
            ->values();

        if ($promoProducts->isEmpty() && Schema::hasTable('san_phams')) {
            $promoProducts = Product::query()
                ->where('trang_thai', true)
                ->whereNotNull('gia_khuyen_mai')
                ->whereColumn('gia_khuyen_mai', '<', 'gia_san_pham')
                ->orderByDesc('noi_bat')
                ->orderByDesc('id')
                ->limit(8)
                ->get();
        }

        $vouchers = Schema::hasTable('vouchers')
            ? Voucher::query()
                ->available()
                ->orderByDesc('id')
                ->get()
                ->filter(function (Voucher $voucher) use ($savedLookup): bool {
                    $code = Str::upper(trim((string) $voucher->ma_voucher));
                    $isPersonal = Str::startsWith(
                        (string) ($voucher->mo_ta ?? ''),
                        ['Đổi điểm thưởng:', 'Đổi từ điểm thưởng:']
                    );

                    return ! $isPersonal || isset($savedLookup[$code]);
                })
                ->values()
            : collect();

        $activeVoucherCode = Session::get('checkout_voucher_code');
        $activeVoucherCode = is_string($activeVoucherCode) && trim($activeVoucherCode) !== ''
            ? Str::upper(trim($activeVoucherCode))
            : null;

        return view('client.promotions', [
            'promotions' => $promotions,
            'promoProducts' => $promoProducts,
            'quotes' => $pricing->quotes($promoProducts),
            'vouchers' => $vouchers,
            'savedVoucherCodes' => $savedVoucherCodes,
            'activeVoucherCode' => $activeVoucherCode,
        ]);
    }

    /**
     * Lưu mã giảm giá vào ví voucher của khách hàng để tự động áp mã tốt nhất khi thanh toán.
     */
    public function saveVoucher(Request $request, Voucher $voucher): JsonResponse|RedirectResponse
    {
        $now = now();
        $isAvailable = (bool) $voucher->trang_thai
            && ($voucher->ngay_bat_dau === null || $voucher->ngay_bat_dau->lte($now))
            && ($voucher->ngay_ket_thuc === null || $voucher->ngay_ket_thuc->gte($now))
            && ($voucher->so_luong === null || (int) $voucher->da_su_dung < (int) $voucher->so_luong);

        if (! $isAvailable) {
            $message = 'Mã giảm giá không còn hiệu lực hoặc đã hết lượt sử dụng.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $code = Str::upper(trim((string) $voucher->ma_voucher));
        $sessionSaved = collect((array) Session::get('saved_voucher_codes', []))
            ->map(fn ($item): string => Str::upper(trim((string) $item)))
            ->filter()
            ->push($code)
            ->unique()
            ->values()
            ->all();

        Session::put('saved_voucher_codes', $sessionSaved);
        Session::forget('checkout_voucher_removed_manually');

        if (Auth::check() && Schema::hasTable('tai_khoan_vouchers')) {
            $exists = DB::table('tai_khoan_vouchers')
                ->where('tai_khoan_id', (int) Auth::id())
                ->where('voucher_id', (int) $voucher->id)
                ->exists();

            if (! $exists) {
                DB::table('tai_khoan_vouchers')->insert([
                    'tai_khoan_id' => (int) Auth::id(),
                    'voucher_id' => (int) $voucher->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $successMessage = "Đã lưu mã {$code}. Hệ thống sẽ tự động áp mã giảm nhiều nhất khi thanh toán!";
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'code' => $code,
                'message' => $successMessage,
            ]);
        }

        return back()->with('success', $successMessage);
    }

    /**
     * @return array<int, string>
     */
    private function savedVoucherCodes(): array
    {
        $codes = collect((array) Session::get('saved_voucher_codes', []))
            ->map(fn ($code): string => Str::upper(trim((string) $code)))
            ->filter();

        if (Auth::check() && Schema::hasTable('tai_khoan_vouchers') && Schema::hasTable('vouchers')) {
            $dbCodes = DB::table('tai_khoan_vouchers')
                ->join('vouchers', 'vouchers.id', '=', 'tai_khoan_vouchers.voucher_id')
                ->where('tai_khoan_vouchers.tai_khoan_id', (int) Auth::id())
                ->pluck('vouchers.ma_voucher')
                ->map(fn ($code): string => Str::upper(trim((string) $code)))
                ->filter();

            $codes = $codes->merge($dbCodes);
        }

        return $codes->unique()->values()->all();
    }
}
