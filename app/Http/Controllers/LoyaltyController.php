<?php

namespace App\Http\Controllers;

use App\Models\LoyaltyHistory;
use App\Models\LoyaltyReward;
use App\Models\TaiKhoan;
use App\Models\Voucher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoyaltyController extends Controller
{
    /**
     * Hiển thị điểm tích lũy hiện tại, danh sách phần quà và lịch sử đổi điểm.
     */
    public function index(): View
    {
        $account = Auth::user();
        $points = Schema::hasColumn('tai_khoans', 'diem_tich_luy')
            ? (int) ($account->diem_tich_luy ?? 0)
            : 0;

        $rewards = Schema::hasTable('phan_quas')
            ? LoyaltyReward::query()
                ->where('trang_thai', true)
                ->orderBy('diem_can')
                ->get()
            : collect();

        $histories = Schema::hasTable('doi_diem_lich_sus')
            ? LoyaltyHistory::query()
                ->where('tai_khoan_id', Auth::id())
                ->orderByDesc('id')
                ->limit(20)
                ->get()
            : collect();

        return view('client.loyalty', [
            'points' => $points,
            'rewards' => $rewards,
            'histories' => $histories,
        ]);
    }

    /**
     * Đổi điểm lấy mã giảm giá hoặc quà tặng hiện vật (atomic DB transaction + lockForUpdate).
     */
    public function redeem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reward_id' => ['required', 'integer', 'exists:phan_quas,id'],
        ], [
            'reward_id.required' => 'Vui lòng chọn phần quà cần đổi.',
            'reward_id.exists' => 'Phần quà không tồn tại.',
        ]);

        $result = DB::transaction(function () use ($data): array {
            /** @var TaiKhoan $account */
            $account = TaiKhoan::query()->whereKey(Auth::id())->lockForUpdate()->firstOrFail();
            /** @var LoyaltyReward $reward */
            $reward = LoyaltyReward::query()->whereKey($data['reward_id'])->lockForUpdate()->firstOrFail();

            if (! $reward->isAvailable()) {
                throw ValidationException::withMessages([
                    'reward_id' => 'Phần quà này hiện không khả dụng hoặc đã hết lượt đổi.',
                ]);
            }

            $currentPoints = (int) ($account->diem_tich_luy ?? 0);
            if ($currentPoints < $reward->diem_can) {
                throw ValidationException::withMessages([
                    'reward_id' => 'Bạn chưa đủ điểm để đổi phần quà này.',
                ]);
            }

            $isGift = ($reward->loai_qua ?? LoyaltyReward::TYPE_VOUCHER) === LoyaltyReward::TYPE_GIFT;

            if ($isGift) {
                $code = 'GIFT-'.Str::upper(Str::random(6));
                while (LoyaltyHistory::query()->where('voucher_code', $code)->exists()) {
                    $code = 'GIFT-'.Str::upper(Str::random(6));
                }

                $historyDescription = 'Đổi quà tặng: '.$reward->ten_qua;
            } else {
                $code = 'AOVU-'.Str::upper(Str::random(6));
                while (Voucher::query()->where('ma_voucher', $code)->exists()) {
                    $code = 'AOVU-'.Str::upper(Str::random(6));
                }

                $voucher = Voucher::create([
                    'ma_voucher' => $code,
                    'mo_ta' => 'Đổi điểm thưởng: '.$reward->ten_qua,
                    'loai_giam' => $reward->loai_giam,
                    'gia_tri_giam' => $reward->gia_tri_giam,
                    'giam_toi_da' => $reward->loai_giam === Voucher::TYPE_PERCENT ? 100000 : null,
                    'don_toi_thieu' => $reward->don_toi_thieu,
                    'so_luong' => 1,
                    'da_su_dung' => 0,
                    'ngay_bat_dau' => now(),
                    'ngay_ket_thuc' => now()->addDays(30),
                    'trang_thai' => true,
                ]);

                if (Schema::hasTable('tai_khoan_vouchers')) {
                    DB::table('tai_khoan_vouchers')->insert([
                        'tai_khoan_id' => (int) $account->id,
                        'voucher_id' => (int) $voucher->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $historyDescription = 'Đổi mã giảm giá: '.$reward->ten_qua;
            }

            $account->diem_tich_luy = $currentPoints - $reward->diem_can;
            $account->save();

            $reward->increment('da_doi');

            LoyaltyHistory::create([
                'tai_khoan_id' => $account->id,
                'diem_thay_doi' => -$reward->diem_can,
                'diem_sau_giao_dich' => $currentPoints - $reward->diem_can,
                'loai' => LoyaltyHistory::TYPE_REDEEM,
                'mo_ta' => $historyDescription,
                'phan_qua_id' => $reward->id,
                'voucher_code' => $code,
            ]);

            return [
                'code' => $code,
                'is_gift' => $isGift,
                'reward_name' => $reward->ten_qua,
            ];
        });

        if (! $result['is_gift']) {
            $savedCodes = collect((array) Session::get('saved_voucher_codes', []))
                ->push($result['code'])
                ->unique()
                ->values()
                ->all();
            Session::put('saved_voucher_codes', $savedCodes);
            Session::forget('checkout_voucher_removed_manually');

            return redirect()
                ->route('loyalty.index')
                ->with('success', 'Đổi quà thành công! Mã voucher của bạn là: '.$result['code'].' (đã lưu sẵn vào ví voucher thanh toán).');
        }

        return redirect()
            ->route('loyalty.index')
            ->with('success', 'Đổi quà tặng thành công! Mã nhận quà "'.$result['reward_name'].'" của bạn là: '.$result['code']);
    }
}
