<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SePayPaymentController extends Controller
{
    public function show(Request $request, string $reference): View
    {
        $intent = DB::table('sepay_payment_intents')->where('reference_code', $reference)->first();
        abort_unless($intent && (int) $intent->tai_khoan_id === (int) auth()->id(), 404);
        $bank = [
            'bank_name' => config('aovu_payment.bank_transfer.bank_name', 'Ngân hàng nhận tiền'),
            'account_number' => config('services.sepay.bank_account'),
            'account_name' => config('services.sepay.bank_account_name'),
        ];
        $qrUrl = 'https://img.vietqr.io/image/'.rawurlencode((string) config('services.sepay.bank_bin')).'-'.rawurlencode((string) config('services.sepay.bank_account')).'-compact2.png?'.http_build_query([
            'amount' => (int) $intent->amount,
            'addInfo' => (string) $intent->reference_code,
            'accountName' => (string) $bank['account_name'],
        ], '', '&', PHP_QUERY_RFC3986);

        return view('storefront.sepay-payment', compact('intent', 'bank', 'qrUrl'));
    }

    public function status(Request $request, string $reference): JsonResponse
    {
        $intent = DB::table('sepay_payment_intents')->where('reference_code', $reference)->first();
        abort_unless($intent && (int) $intent->tai_khoan_id === (int) auth()->id(), 404);

        return response()->json(['status' => $intent->status, 'paid_at' => $intent->paid_at]);
    }
}
