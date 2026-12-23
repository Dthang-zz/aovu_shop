# AOVU Checkout Payment Methods Update

Checkout now exposes only these payment methods:
- COD (cash on delivery)
- AOVU Wallet
- SePay online payment

Legacy manual bank transfer and VNPay methods remain in the database for historical order references, but are hidden from checkout and rejected by the new-order handler.

After replacing files, run:

```powershell
php artisan optimize:clear
```

No database migration is required for this UI/validation change. SePay must be configured and the SePay payment method must be active for online payment to be selectable. Wallet payment continues to use the existing WalletService balance/PIN validation.
