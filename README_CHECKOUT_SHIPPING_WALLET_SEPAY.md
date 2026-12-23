# AOVU Shop – Checkout, địa chỉ 2 cấp, vận chuyển, Ví và SePay

## Phần đã cập nhật

- Sổ địa chỉ và checkout dùng danh mục địa chỉ GHN mới theo mô hình **Tỉnh/Thành → Phường/Xã**, bỏ bước Quận/Huyện. Danh mục được lấy qua backend, không đưa GHN token ra trình duyệt.
- Checkout chỉ còn một ô nhập **số nhà/tên đường**; Tỉnh/Thành và Phường/Xã được chọn riêng. Khi chưa cấu hình GHN, form cho nhập tên địa phương thủ công và dùng biểu phí dự phòng.
- Phí vận chuyển gọi GHN Calculate Fee với `is_new_to_address`, `to_ward_id_v2` và `to_address_v2`; GHN tính theo tuyến giao nhận và thông tin kiện hàng. Đơn đủ ngưỡng miễn phí vẫn theo chính sách hiện tại.
- Bổ sung phương thức **SePay** cho đơn hàng và nạp Ví AOVU. Mỗi lần tạo thanh toán sinh mã tham chiếu riêng và QR VietQR. Ví/đơn chỉ được ghi nhận đã thanh toán khi webhook SePay hợp lệ khớp mã tham chiếu, đúng số tiền, đúng tài khoản nhận và là giao dịch tiền vào.
- Webhook có chống gửi trùng theo `sepay_transaction_id`; hỗ trợ HMAC-SHA256 (khuyến nghị) hoặc API Key.
- Lịch sử Ví hiển thị số dư sau giao dịch (`balance_after`). Lịch sử tích điểm bổ sung snapshot `diem_sau_giao_dich` và backfill theo thứ tự lịch sử hiện có.

## Cấu hình `.env`

Giữ các cấu hình ứng dụng hiện tại và bổ sung/điền các giá trị thật:

```dotenv
# GHN – cần Token và Shop ID để lấy danh mục địa chỉ 2 cấp + tính cước
GHN_TOKEN=YOUR_GHN_TOKEN
GHN_SHOP_ID=YOUR_GHN_SHOP_ID
GHN_BASE_URL=https://online-gateway.ghn.vn/shiip/public-api
GHN_FROM_DISTRICT_ID=YOUR_ORIGIN_DISTRICT_ID
GHN_FROM_WARD_CODE=YOUR_ORIGIN_WARD_CODE

# Tài khoản ngân hàng nhận tiền, dùng để sinh QR
AOVU_BANK_NAME=YOUR_BANK_NAME
AOVU_BANK_BIN=YOUR_BANK_BIN
AOVU_BANK_ACCOUNT=YOUR_BANK_ACCOUNT_NUMBER
AOVU_BANK_ACCOUNT_NAME=YOUR_ACCOUNT_HOLDER
AOVU_BANK_QR_TEMPLATE=compact2

# Chọn MỘT cách xác thực webhook. Ưu tiên HMAC-SHA256.
SEPAY_WEBHOOK_SECRET=YOUR_SEPAY_HMAC_SECRET
# Nếu chọn API Key trong SePay Dashboard thì dùng dòng dưới thay cho HMAC:
SEPAY_API_KEY=YOUR_SEPAY_API_KEY
SEPAY_WEBHOOK_URL=https://your-domain.com/webhooks/sepay
```

Không commit `.env`, không gửi token/secret thật trong ảnh chụp hoặc mã nguồn. Nếu đổi `.env`, chạy:

```bash
php artisan optimize:clear
```

## Thiết lập SePay Dashboard

1. Liên kết tài khoản ngân hàng nhận tiền với SePay.
2. Vào **Tích hợp → Webhooks → Thêm webhook**.
3. URL: `https://your-domain.com/webhooks/sepay` (local cần public tunnel như ngrok; `localhost` không nhận webhook từ SePay).
4. Chỉ chọn giao dịch **tiền vào**, định dạng JSON, chọn đúng tài khoản ngân hàng nhận tiền.
5. Phần bảo mật chọn **HMAC-SHA256**, nhập cùng secret với `SEPAY_WEBHOOK_SECRET`. Nếu chọn API Key thì điền `SEPAY_API_KEY` và để trống HMAC secret.
6. Bật retry khi server trả lỗi và gửi thử webhook. Endpoint phải trả HTTP 200 cùng JSON `{"success":true}` khi xử lý thành công.

Lưu ý: webhook không được SePay gửi cho một số giao dịch QR tĩnh NAPAS/VA của terminal; cần dùng tài khoản ngân hàng được liên kết và loại QR/chuyển khoản mà webhook SePay theo dõi.

## Chạy cập nhật

```bash
php artisan migrate
php artisan optimize:clear
php artisan storage:link
```

`storage:link` chỉ cần chạy nếu `public/storage` chưa tồn tại.

## Kiểm thử đề xuất

1. Địa chỉ: thêm/sửa địa chỉ, chọn tỉnh rồi chọn phường; thử chọn địa chỉ đã lưu trong checkout.
2. Vận chuyển: thay đổi tỉnh/phường và địa chỉ đường; kiểm tra phí GHN, sau đó thử khi GHN timeout để xác nhận fallback.
3. SePay nạp ví: tạo giao dịch 10.000₫, chuyển khoản đúng số tiền + mã nội dung; kiểm tra ví chỉ tăng đúng một lần sau webhook.
4. SePay đơn hàng: đặt đơn bằng SePay, quét QR, kiểm tra trạng thái thanh toán đơn chỉ chuyển sang đã thanh toán sau webhook.
5. Gửi lại cùng webhook: số dư ví không được cộng lần thứ hai.
6. Điểm thưởng: hoàn thành đơn hàng, kiểm tra cột số dư điểm sau giao dịch.

## Giới hạn kiểm thử trong gói này

Source được kiểm tra cú pháp PHP. Gói upload không có thư mục `vendor`, nên không thể chạy `artisan route:list`, compile Blade hoặc chạy test tích hợp trong môi trường đóng gói này. Cần chạy các lệnh ở phần trên trong Laragon trên máy của bạn. SePay và GHN chỉ hoạt động thật sau khi bạn điền credentials hợp lệ và cấu hình webhook public HTTPS.
