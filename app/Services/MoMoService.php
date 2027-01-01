<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class MoMoService
{
    public function isConfigured(): bool
    {
        return $this->partnerCode() !== ''
            && $this->accessKey() !== ''
            && $this->secretKey() !== ''
            && $this->endpoint() !== '';
    }

    /**
     * Gọi API MoMo v2 Sandbox để khởi tạo giao dịch và trả về payUrl.
     */
    public function createPaymentUrl(
        string $orderCode,
        int $amountVnd,
        ?string $orderInfo = null,
        ?string $requestId = null
    ): string {
        $orderCode = trim($orderCode);
        if ($orderCode === '') {
            throw new InvalidArgumentException('Thiếu mã đơn hàng khi tạo giao dịch MoMo.');
        }

        if ($amountVnd < 1000 || $amountVnd > 50000000) {
            throw ValidationException::withMessages([
                'phuong_thuc_thanh_toan_id' => 'Số tiền thanh toán qua MoMo phải từ 1.000₫ đến 50.000.000₫.',
            ]);
        }

        if (! $this->isConfigured()) {
            throw ValidationException::withMessages([
                'phuong_thuc_thanh_toan_id' => 'Cổng thanh toán MoMo Sandbox chưa được cấu hình.',
            ]);
        }

        $reqId = $requestId ?: ($orderCode.'-'.time().'-'.Str::upper(Str::random(4)));
        $info = $orderInfo !== null && trim($orderInfo) !== ''
            ? trim($orderInfo)
            : 'Thanh toan don hang '.$orderCode;
        $redirectUrl = $this->resolveRedirectUrl();
        $ipnUrl = $this->resolveIpnUrl();
        $requestType = $this->requestType();
        $extraData = '';

        $rawHash = 'accessKey='.$this->accessKey()
            .'&amount='.$amountVnd
            .'&extraData='.$extraData
            .'&ipnUrl='.$ipnUrl
            .'&orderId='.$orderCode
            .'&orderInfo='.$info
            .'&partnerCode='.$this->partnerCode()
            .'&redirectUrl='.$redirectUrl
            .'&requestId='.$reqId
            .'&requestType='.$requestType;

        $signature = hash_hmac('sha256', $rawHash, $this->secretKey());

        $payload = [
            'partnerCode' => $this->partnerCode(),
            'accessKey' => $this->accessKey(),
            'requestId' => $reqId,
            'amount' => $amountVnd,
            'orderId' => $orderCode,
            'orderInfo' => $info,
            'redirectUrl' => $redirectUrl,
            'ipnUrl' => $ipnUrl,
            'extraData' => $extraData,
            'requestType' => $requestType,
            'signature' => $signature,
            'lang' => 'vi',
        ];

        $response = Http::timeout($this->timeoutSeconds())
            ->acceptJson()
            ->post($this->endpoint(), $payload);

        $body = $response->json();
        if (! $response->successful() || ! is_array($body) || (int) ($body['resultCode'] ?? -1) !== 0 || empty($body['payUrl'])) {
            $message = is_array($body) && ! empty($body['message'])
                ? (string) $body['message']
                : 'Không thể khởi tạo phiên thanh toán MoMo Sandbox.';

            throw ValidationException::withMessages([
                'phuong_thuc_thanh_toan_id' => 'MoMo Sandbox: '.$message,
            ]);
        }

        return (string) $body['payUrl'];
    }

    /**
     * Tạo chữ ký HMAC-SHA256 chuẩn callback MoMo v2 (Return URL & IPN).
     *
     * @param  array<string, mixed>  $params
     */
    public function generateCallbackSignature(array $params): string
    {
        $rawHash = 'accessKey='.$this->accessKey()
            .'&amount='.(string) ($params['amount'] ?? '')
            .'&extraData='.(string) ($params['extraData'] ?? '')
            .'&message='.(string) ($params['message'] ?? '')
            .'&orderId='.(string) ($params['orderId'] ?? '')
            .'&orderInfo='.(string) ($params['orderInfo'] ?? '')
            .'&orderType='.(string) ($params['orderType'] ?? '')
            .'&partnerCode='.(string) ($params['partnerCode'] ?? $this->partnerCode())
            .'&payType='.(string) ($params['payType'] ?? '')
            .'&requestId='.(string) ($params['requestId'] ?? '')
            .'&responseTime='.(string) ($params['responseTime'] ?? '')
            .'&resultCode='.(string) ($params['resultCode'] ?? '')
            .'&transId='.(string) ($params['transId'] ?? '');

        return hash_hmac('sha256', $rawHash, $this->secretKey());
    }

    /**
     * Xác thực chữ ký callback MoMo (Return URL / IPN) và bóc tách dữ liệu giao dịch.
     *
     * @param  array<string, mixed>  $params
     * @return array{
     *     is_valid_signature: bool,
     *     is_success: bool,
     *     order_code: string,
     *     amount: ?int,
     *     result_code: string,
     *     transaction_no: ?string,
     *     message: string
     * }
     */
    public function verifyCallback(array $params): array
    {
        $providedSignature = trim((string) ($params['signature'] ?? ''));
        $isValidSignature = false;

        if ($providedSignature !== '' && $this->secretKey() !== '' && $this->accessKey() !== '') {
            $expectedSignature = $this->generateCallbackSignature($params);
            $isValidSignature = hash_equals(
                Str::lower($expectedSignature),
                Str::lower($providedSignature)
            );
        }

        $rawAmount = trim((string) ($params['amount'] ?? ''));
        $amountVnd = ($rawAmount !== '' && ctype_digit($rawAmount)) ? (int) $rawAmount : null;
        $resultCode = trim((string) ($params['resultCode'] ?? ''));
        $transId = isset($params['transId']) && trim((string) $params['transId']) !== ''
            ? trim((string) $params['transId'])
            : null;

        return [
            'is_valid_signature' => $isValidSignature,
            'is_success' => $isValidSignature && $resultCode === '0',
            'order_code' => trim((string) ($params['orderId'] ?? '')),
            'amount' => $amountVnd,
            'result_code' => $resultCode,
            'transaction_no' => $transId,
            'message' => trim((string) ($params['message'] ?? '')),
        ];
    }

    public function resolveRedirectUrl(): string
    {
        $configured = trim((string) config('services.momo.redirect_url', ''));

        if ($configured !== '' && Str::startsWith($configured, ['http://', 'https://'])) {
            return $configured;
        }

        if ($configured !== '' && Str::startsWith($configured, '/')) {
            return url($configured);
        }

        return route('shop.checkout.momo.return');
    }

    public function resolveIpnUrl(): string
    {
        $configured = trim((string) config('services.momo.ipn_url', ''));

        if ($configured !== '' && Str::startsWith($configured, ['http://', 'https://'])) {
            return $configured;
        }

        if ($configured !== '' && Str::startsWith($configured, '/')) {
            return url($configured);
        }

        return route('shop.checkout.momo.ipn');
    }

    private function partnerCode(): string
    {
        return trim((string) config('services.momo.partner_code', ''));
    }

    private function accessKey(): string
    {
        return trim((string) config('services.momo.access_key', ''));
    }

    private function secretKey(): string
    {
        return trim((string) config('services.momo.secret_key', ''));
    }

    private function endpoint(): string
    {
        return trim((string) config('services.momo.endpoint', ''));
    }

    private function requestType(): string
    {
        return trim((string) config('services.momo.request_type', 'captureWallet')) ?: 'captureWallet';
    }

    private function timeoutSeconds(): int
    {
        return max(3, (int) config('services.momo.timeout', 15));
    }
}
