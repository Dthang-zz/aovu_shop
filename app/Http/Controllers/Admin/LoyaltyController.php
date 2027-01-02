<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyReward;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class LoyaltyController extends Controller
{
    public function index(): View
    {
        $rewards = Schema::hasTable('phan_quas')
            ? LoyaltyReward::query()->orderBy('diem_can')->orderByDesc('id')->get()
            : collect();

        $redemptions = Schema::hasTable('doi_diem_lich_sus')
            ? DB::table('doi_diem_lich_sus as history')
                ->leftJoin('tai_khoans as accounts', 'accounts.id', '=', 'history.tai_khoan_id')
                ->leftJoin('phan_quas as rewards', 'rewards.id', '=', 'history.phan_qua_id')
                ->where('history.loai', 'redeem')
                ->select([
                    'history.*',
                    'accounts.ho_ten as customer_name',
                    'accounts.email as customer_email',
                    'rewards.ten_qua as reward_name',
                ])
                ->orderByDesc('history.id')
                ->limit(20)
                ->get()
            : collect();

        return view('admin.loyalty.index', [
            'rewards' => $rewards,
            'redemptions' => $redemptions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ten_qua' => ['required', 'string', 'max:150'],
            'loai_qua' => ['required', 'string', Rule::in([LoyaltyReward::TYPE_VOUCHER, LoyaltyReward::TYPE_GIFT])],
            'diem_can' => ['required', 'integer', 'min:1', 'max:100000'],
            'gia_tri_giam' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'don_toi_thieu' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'so_luong' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'mo_ta' => ['nullable', 'string', 'max:500'],
        ]);

        LoyaltyReward::query()->create([
            'ten_qua' => $validated['ten_qua'],
            'loai_qua' => $validated['loai_qua'],
            'diem_can' => (int) $validated['diem_can'],
            'gia_tri_giam' => (int) ($validated['gia_tri_giam'] ?? 0),
            'don_toi_thieu' => (int) ($validated['don_toi_thieu'] ?? 0),
            'so_luong' => $validated['so_luong'] ?? null,
            'mo_ta' => $validated['mo_ta'] ?? null,
            'trang_thai' => true,
        ]);

        return redirect()
            ->route('admin.loyalty.index')
            ->with('success', 'Đã thêm phần quà đổi điểm mới.');
    }

    public function toggle(LoyaltyReward $reward): RedirectResponse
    {
        $reward->update(['trang_thai' => ! $reward->trang_thai]);

        return redirect()
            ->route('admin.loyalty.index')
            ->with('success', 'Đã cập nhật trạng thái phần quà.');
    }

    public function destroy(LoyaltyReward $reward): RedirectResponse
    {
        $reward->delete();

        return redirect()
            ->route('admin.loyalty.index')
            ->with('success', 'Đã xóa phần quà đổi điểm.');
    }
}
