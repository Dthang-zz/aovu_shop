<?php

namespace App\Http\Controllers;

use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(WalletService $walletService): View
    {
        $accountId = (int) Auth::id();
        $wallet = $walletService->getOrCreateWallet($accountId);

        $transactions = WalletTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->orderByDesc('id')
            ->paginate(12);

        $stats = [
            'total_topup' => (int) WalletTransaction::query()
                ->where('wallet_id', $wallet->id)
                ->where('type', WalletTransaction::TYPE_TOPUP)
                ->sum('amount'),
            'total_spent' => (int) WalletTransaction::query()
                ->where('wallet_id', $wallet->id)
                ->where('type', WalletTransaction::TYPE_PAYMENT)
                ->sum('amount'),
            'total_refund' => (int) WalletTransaction::query()
                ->where('wallet_id', $wallet->id)
                ->where('type', WalletTransaction::TYPE_REFUND)
                ->sum('amount'),
        ];

        return view('client.wallet', [
            'wallet' => $wallet,
            'transactions' => $transactions,
            'stats' => $stats,
        ]);
    }

    public function topup(Request $request, WalletService $walletService): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:10000', 'max:50000000'],
            'channel' => ['nullable', 'string', 'in:bank_qr,sandbox'],
        ], [
            'amount.required' => 'Vui lòng nhập số tiền cần nạp.',
            'amount.min' => 'Số tiền nạp tối thiểu là 10.000₫.',
            'amount.max' => 'Số tiền nạp tối đa mỗi lần là 50.000.000₫.',
        ]);

        $channel = ($validated['channel'] ?? 'bank_qr') === 'bank_qr'
            ? 'Chuyển khoản VietQR MB Bank'
            : 'Nạp nhanh Ví AOVU';

        $tx = $walletService->credit(
            accountId: (int) Auth::id(),
            amount: (int) $validated['amount'],
            type: WalletTransaction::TYPE_TOPUP,
            description: 'Nạp tiền vào Ví AOVU ('.$channel.')'
        );

        return redirect()
            ->route('wallet.index')
            ->with('success', 'Đã nạp thành công '.number_format($tx->amount, 0, ',', '.').'₫ vào Ví AOVU. Mã GD: '.$tx->reference_code);
    }

    public function updatePin(Request $request, WalletService $walletService): RedirectResponse
    {
        $validated = $request->validate([
            'current_pin' => ['nullable', 'digits:6'],
            'pin' => ['required', 'digits:6', 'confirmed'],
        ], [
            'pin.required' => 'Vui lòng nhập mã PIN gồm 6 chữ số.',
            'pin.digits' => 'Mã PIN phải gồm đúng 6 chữ số.',
            'pin.confirmed' => 'Xác nhận mã PIN không khớp.',
        ]);

        $walletService->setPin(
            accountId: (int) Auth::id(),
            newPin: (string) $validated['pin'],
            currentPin: $validated['current_pin'] ?? null
        );

        return redirect()
            ->route('wallet.index')
            ->with('success', 'Đã cập nhật mã PIN bảo mật cho Ví AOVU.');
    }
}
