<?php

namespace App\Services;

use Illuminate\Support\Str;
use InvalidArgumentException;

class VnPayService
{
    public function isConfigured(): bool
    {
        return $this->tmnCode() !== ''
            && $this->hashSecret() !== ''
            && $this->paymentEndpoint() !== '';
    }

    /**
     * Tạo URL thanh toán VNPay Sandbox đã ký vnp_SecureHash bằng HMAC-SHA512.
     */
    public function createPaymentUrl(
        string $orderCode,
        int $amountVnd,
        string $ipAddress = '127.0.0.1',
        ?string $orderInfo = null,
        ?string $bankCode = null,
        ?string $transactionReference = null
    ): string {
        $orderCode = trim($orderCode);
        if ($orderCode === '') {
            throw new InvalidArgumentException('Thiếu mã đơn hàng khi tạo URL thanh toán VNPay.');
        }

        if ($amountVnd < 0) {
            throw new InvalidArgumentException('Số tiền thanh toán VNPay không hợp lệ.');
        }

        if (! $this->isConfigured()) {
            throw new InvalidArgumentException('Chưa cấu hình thông tin kết nối VNPay.');
        }

        $params = $this->buildPaymentParameters(
            $orderCode,
            $amountVnd,
            $ipAddress,
            $orderInfo,
            $bankCode,
            $transactionReference
        );

        $queryString = $this->buildCanonicalQueryString($params);
        $secureHash = hash_hmac('sha512', $queryString, $this->hashSecret());

        return $this->paymentEndpoint().'?'.$queryString.'&vnp_SecureHash='.$secureHash;
    }

    /**
     * Xây dựng danh sách tham số vnp_* chuẩn v2.1.0 (đã sắp xếp tăng dần theo key).
     *
     * @return array<string, string|int>
     */
    public function buildPaymentParameters(
        string $orderCode,
        int $amountVnd,
        string $ipAddress = '127.0.0.1',
        ?string $orderInfo = null,
        ?string $bankCode = null,
        ?string $transactionReference = null
    ): array {
        $now = now();
        $expireMinutes = max(5, (int) config('services.vnpay.expire_minutes', 15));

        $params = [
            'vnp_Version' => (string) config('services.vnpay.version', '2.1.0'),
            'vnp_TmnCode' => $this->tmnCode(),
            'vnp_Amount' => $amountVnd * 100,
            'vnp_Command' => 'pay',
            'vnp_CreateDate' => $now->format('YmdHis'),
            'vnp_CurrCode' => (string) config('services.vnpay.curr_code', 'VND'),
            'vnp_IpAddr' => trim($ipAddress) !== '' ? trim($ipAddress) : '127.0.0.1',
            'vnp_Locale' => (string) config('services.vnpay.locale', 'vn'),
            'vnp_OrderInfo' => $orderInfo !== null && trim($orderInfo) !== ''
                ? trim($orderInfo)
                : 'Thanh toan don hang '.$orderCode,
            'vnp_OrderType' => 'fashion',
            'vnp_ReturnUrl' => $this->resolveReturnUrl(),
            'vnp_TxnRef' => trim((string) $transactionReference) !== ''
                ? trim((string) $transactionReference)
                : $orderCode,
            'vnp_ExpireDate' => $now->copy()->addMinutes($expireMinutes)->format('YmdHis'),
        ];

        if ($bankCode !== null && trim($bankCode) !== '') {
            $params['vnp_BankCode'] = trim($bankCode);
        }

        ksort($params);

        return $params;
    }

    /**
     * Tính chữ ký HMAC-SHA512 cho mảng tham số VNPay.
     *
     * @param  array<string, mixed>  $params
     */
    public function generateSignature(array $params): string
    {
        $filtered = $this->extractSignableParameters($params);
        $hashData = $this->buildCanonicalQueryString($filtered);

        return hash_hmac('sha512', $hashData, $this->hashSecret());
    }

    /**
     * Kiểm tra tính hợp lệ của vnp_SecureHash từ callback Return URL / IPN.
     *
     * @param  array<string, mixed>  $query
     */
    public function isValidSignature(array $query): bool
    {
        return $this->verifyCallback($query)['is_valid_signature'];
    }

    /**
     * Xác thực chữ ký callback VNPay và bóc tách dữ liệu giao dịch.
     *
     * @param  array<string, mixed>  $query
     * @return array{
     *     is_valid_signature: bool,
     *     is_success: bool,
     *     transaction_reference: string,
     *     amount: ?int,
     *     raw_amount: string,
     *     response_code: string,
     *     transaction_status: string,
     *     transaction_no: ?string
     * }
     */
    public function verifyCallback(array $query): array
    {
        $providedHash = trim((string) ($query['vnp_SecureHash'] ?? ''));
        $providedTmnCode = trim((string) ($query['vnp_TmnCode'] ?? ''));
        $expectedTmnCode = $this->tmnCode();
        $signable = $this->extractSignableParameters($query);

        $isValidSignature = false;
        if (
            $providedHash !== ''
            && $providedTmnCode !== ''
            && $expectedTmnCode !== ''
            && hash_equals($expectedTmnCode, $providedTmnCode)
            && $signable !== []
            && $this->hashSecret() !== ''
        ) {
            $expectedHash = hash_hmac(
                'sha512',
                $this->buildCanonicalQueryString($signable),
                $this->hashSecret()
            );
            $isValidSignature = hash_equals(
                Str::lower($expectedHash),
                Str::lower($providedHash)
            );
        }

        $rawAmount = trim((string) ($query['vnp_Amount'] ?? ''));
        $amountVnd = null;
        if ($rawAmount !== '' && ctype_digit($rawAmount)) {
            $amountInt = (int) $rawAmount;
            if ($amountInt % 100 === 0) {
                $amountVnd = intdiv($amountInt, 100);
            }
        }

        $responseCode = trim((string) ($query['vnp_ResponseCode'] ?? ''));
        $transactionStatus = trim((string) ($query['vnp_TransactionStatus'] ?? ''));
        $transactionNo = isset($query['vnp_TransactionNo']) && trim((string) $query['vnp_TransactionNo']) !== ''
            ? trim((string) $query['vnp_TransactionNo'])
            : null;

        $isSuccess = $isValidSignature
            && $responseCode === '00'
            && ($transactionStatus === '' || $transactionStatus === '00');

        return [
            'is_valid_signature' => $isValidSignature,
            'is_success' => $isSuccess,
            'transaction_reference' => trim((string) ($query['vnp_TxnRef'] ?? '')),
            'amount' => $amountVnd,
            'raw_amount' => $rawAmount,
            'response_code' => $responseCode,
            'transaction_status' => $transactionStatus,
            'transaction_no' => $transactionNo,
        ];
    }

    public function resolveReturnUrl(): string
    {
        $configured = trim((string) config('services.vnpay.return_url', ''));

        if ($configured !== '' && Str::startsWith($configured, ['http://', 'https://'])) {
            return $configured;
        }

        if ($configured !== '' && Str::startsWith($configured, '/')) {
            return url($configured);
        }

        return route('shop.checkout.vnpay.return');
    }

    private function tmnCode(): string
    {
        return trim((string) config('services.vnpay.tmn_code', ''));
    }

    private function hashSecret(): string
    {
        return trim((string) config('services.vnpay.hash_secret', ''));
    }

    private function paymentEndpoint(): string
    {
        return trim((string) config('services.vnpay.url', ''));
    }

    /**
     * Lọc chỉ các tham số bắt đầu bằng vnp_ (trừ vnp_SecureHash và vnp_SecureHashType) có giá trị khác rỗng.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, scalar>
     */
    private function extractSignableParameters(array $params): array
    {
        $signable = [];

        foreach ($params as $key => $value) {
            $keyStr = (string) $key;
            if (! Str::startsWith($keyStr, 'vnp_')) {
                continue;
            }
            if (in_array($keyStr, ['vnp_SecureHash', 'vnp_SecureHashType'], true)) {
                continue;
            }
            if ($value === null || $value === '' || is_array($value) || is_object($value)) {
                continue;
            }

            $signable[$keyStr] = (string) $value;
        }

        ksort($signable);

        return $signable;
    }

    /**
     * @param  array<string, scalar>  $sortedParams
     */
    private function buildCanonicalQueryString(array $sortedParams): string
    {
        ksort($sortedParams);

        $pairs = [];
        foreach ($sortedParams as $key => $value) {
            $pairs[] = urlencode((string) $key).'='.urlencode((string) $value);
        }

        return implode('&', $pairs);
    }
}
