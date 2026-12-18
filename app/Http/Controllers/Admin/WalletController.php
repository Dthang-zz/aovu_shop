<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $wallets = Wallet::query()
            ->with('account')
            ->when($search !== '', function ($query) use ($search): void {
                $query->whereHas('account', function ($sub) use ($search): void {
                    $sub->where('ho_ten', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('balance')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $recentTransactions = WalletTransaction::query()
            ->with('account')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $totalBalance = (int) Wallet::query()->sum('balance');
        $totalWallets = Wallet::query()->count();

        return view('admin.wallets.index', [
            'wallets' => $wallets,
            'recentTransactions' => $recentTransactions,
            'totalBalance' => $totalBalance,
            'totalWallets' => $totalWallets,
            'search' => $search,
        ]);
    }

    public function toggleLock(Wallet $wallet): RedirectResponse
    {
        $wallet->update(['is_locked' => ! $wallet->is_locked]);

        return redirect()
            ->route('admin.wallets.index')
            ->with('success', $wallet->is_locked ? 'Đã tạm khóa ví khách hàng.' : 'Đã mở khóa ví khách hàng.');
    }

    public function adjust(Request $request, Wallet $wallet, WalletService $walletService): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:credit,debit'],
            'amount' => ['required', 'integer', 'min:1000', 'max:50000000'],
            'description' => ['required', 'string', 'max:200'],
        ]);

        if ($validated['action'] === 'credit') {
            $walletService->credit(
                accountId: (int) $wallet->tai_khoan_id,
                amount: (int) $validated['amount'],
                type: WalletTransaction::TYPE_TOPUP,
                description: '[Admin] '.$validated['description']
            );
        } else {
            $walletService->debit(
                accountId: (int) $wallet->tai_khoan_id,
                amount: (int) $validated['amount'],
                description: '[Admin] '.$validated['description'],
                type: WalletTransaction::TYPE_WITHDRAW
            );
        }

        return redirect()
            ->route('admin.wallets.index')
            ->with('success', 'Đã điều chỉnh số dư ví thành công.');
    }
}
