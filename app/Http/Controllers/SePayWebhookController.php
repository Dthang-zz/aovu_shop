<?php

namespace App\Http\Controllers;

use App\Services\SePayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SePayWebhookController extends Controller
{
    public function __invoke(Request $request, SePayService $sePay): JsonResponse
    {
        $secret = (string) config('services.sepay.webhook_secret');
        if ($secret !== '') {
            $timestamp = (int) $request->header('X-SePay-Timestamp', 0);
            $signature = (string) $request->header('X-SePay-Signature', '');
            if ($timestamp <= 0 || abs(time() - $timestamp) > 300) {
                return response()->json(['success' => false, 'message' => 'Expired request'], 401);
            }
            $expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
            if ($signature === '' || ! hash_equals($expected, $signature)) {
                return response()->json(['success' => false, 'message' => 'Invalid signature'], 401);
            }
        } else {
            $expected = (string) config('services.sepay.api_key');
            $authorization = (string) $request->header('Authorization', '');
            $provided = str_starts_with($authorization, 'Apikey ') ? substr($authorization, 7) : '';
            if ($expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }
        }
        $result = $sePay->handleWebhook($request->all());

        return response()->json($result, 200);
    }
}
