# AOVU Shop — Checkout, GHN, SePay, Ví & Tích điểm

## Luồng mua hàng

- Checkout yêu cầu khách đăng nhập.
- Checkout chỉ cho chọn địa chỉ đã lưu; không còn form nhập lại tên, số điện thoại, tỉnh/phường hoặc địa chỉ chi tiết.
- Nếu chưa có địa chỉ, khách dùng nút **Thêm địa chỉ nhận hàng** để mở Sổ địa chỉ. Sau khi lưu địa chỉ, quay lại checkout để chọn.
- Có thể lưu nhiều địa chỉ, đặt một địa chỉ mặc định, sửa/xóa và chọn địa chỉ khác ở checkout.
- Khi đặt hàng, backend lấy người nhận và địa chỉ trực tiếp từ `dia_chis` theo `saved_address_id`, không tin các hidden input gửi từ trình duyệt.

## Địa chỉ GHN 2 cấp

- Danh mục tỉnh/thành lấy từ `GET /v3/master-data/province/all`.
- Danh mục phường/xã lấy từ `GET /v3/master-data/ward/all-by-province-id`.
- Token GHN chỉ được gọi ở backend, không đưa ra JavaScript/trình duyệt.
- Checkout và sổ địa chỉ dùng hai cấp Tỉnh/Thành → Phường/Xã; không còn Quận/Huyện.
- Nếu danh mục không tải được, dropdown hiển thị thông báo kiểm tra Token/Shop ID thay vì đổi ngầm thành ô nhập chữ.
- Danh mục GHN được cache; nếu vừa đổi Token hoặc Shop ID, chạy `php artisan cache:clear`.

## Phí vận chuyển

- Khi đã có địa chỉ 2 cấp, backend gọi GHN `POST /v2/shipping-order/fee`.
- GHN tính cước theo tuyến lấy hàng → giao hàng, địa chỉ 2 cấp, khối lượng và kích thước kiện; không dùng một mức giá cố định theo tỉnh.
- Có thể cấu hình địa chỉ kho lấy hàng theo hệ cũ hoặc hệ 2 cấp bằng các biến `GHN_FROM_*`.
- Chính sách miễn phí vận chuyển từ 499.000₫ hiện tại vẫn được giữ. Khi GHN không trả cước hoặc chưa cấu hình, hệ thống dùng mức dự phòng 30.000₫ và ghi nhận trạng thái fallback.

## Thanh toán và SePay

- Các phương thức thanh toán hiện có được giữ lại, gồm Ví AOVU, chuyển khoản/QR và VNPay nếu đã cấu hình.
- Phương thức `SEPAY` được tạo bởi migration `2026_12_23_000001_create_sepay_payment_intents_table.php`.
- Thanh toán đơn hàng qua SePay tạo payment intent và mã QR VietQR với nội dung tham chiếu duy nhất.
- Ví chỉ được cộng tiền sau khi webhook SePay khớp mã tham chiếu, số tiền, tài khoản nhận và giao dịch ngân hàng chưa được xử lý trước đó.
- Đơn hàng chỉ chuyển sang đã thanh toán sau webhook hợp lệ.

### Biến môi trường SePay

Giữ nguyên thông tin ngân hàng AOVU hiện tại, sau đó bổ sung:

```dotenv
SEPAY_API_KEY=
SEPAY_API_TOKEN=
SEPAY_WEBHOOK_SECRET=
SEPAY_WEBHOOK_URL=${APP_URL}/webhooks/sepay
SEPAY_BANK_BIN=970418
SEPAY_BANK_ACCOUNT=
SEPAY_BANK_ACCOUNT_NAME=
```

`SEPAY_API_TOKEN` là alias tương thích; cấu hình dịch vụ sẽ đọc `SEPAY_API_KEY` trước, nếu trống mới đọc `SEPAY_API_TOKEN`. Điền theo thông tin SePay cấp. Không commit `.env` lên Git.

Trong trang quản trị SePay, cấu hình webhook trỏ tới:

`https://TEN-MIEN-CUA-BAN/webhooks/sepay`

Khi chạy local, SePay không thể gọi trực tiếp `127.0.0.1`/`localhost`. Cần triển khai website lên môi trường có HTTPS công khai hoặc tạo tunnel HTTPS tới máy local. Cấu hình xác thực webhook phải khớp loại thông tin xác thực SePay đang cấp cho tài khoản.

## Biến môi trường GHN

```dotenv
GHN_TOKEN=
GHN_SHOP_ID=6854807
GHN_BASE_URL=https://online-gateway.ghn.vn/shiip/public-api
GHN_SERVICE_TYPE_ID=2
GHN_FROM_DISTRICT_ID=
GHN_FROM_WARD_CODE=
GHN_FROM_WARD_ID_V2=
GHN_FROM_ADDRESS_V2=
GHN_DEFAULT_WEIGHT=500
GHN_DEFAULT_LENGTH=25
GHN_DEFAULT_WIDTH=20
GHN_DEFAULT_HEIGHT=10
GHN_TIMEOUT=10
```

`GHN_FROM_WARD_ID_V2` và `GHN_FROM_ADDRESS_V2` chỉ cần điền nếu cấu hình địa chỉ kho lấy hàng theo mô hình 2 cấp mới. Nếu để trống, GHN dùng địa chỉ shop đã đăng ký hoặc cấu hình địa chỉ lấy hàng hệ cũ.

## Ví và lịch sử điểm

- Lịch sử Ví hiển thị `balance_after` — số dư ví ngay sau từng giao dịch.
- Lịch sử điểm hiển thị `diem_sau_giao_dich` — số điểm còn lại ngay sau từng giao dịch.
- Giao dịch cộng/trừ ví được ghi trong transaction DB cùng với số dư mới.
- Tích điểm từ đơn hàng và đổi quà đều lưu snapshot điểm sau giao dịch.
- Migration `2026_12_23_000003_add_loyalty_balance_snapshot.php` bổ sung và backfill snapshot điểm cho lịch sử cũ.

## Cập nhật source trên máy local

1. Sao lưu database `aovu_shop` và thư mục source hiện tại.
2. Giải nén source mới, giữ nguyên `.env` đang dùng; file `.env` không được đóng gói trong bản phát hành.
3. Kiểm tra các biến GHN/SePay trong `.env`, không dán dấu Markdown hoặc ký tự thừa vào cuối dòng.
4. Chạy:

```bash
composer install
php artisan optimize:clear
php artisan migrate
php artisan storage:link
```

5. Khởi động lại Laravel:

```bash
php artisan serve
```

6. Kiểm thử:
   - Tạo 2 địa chỉ khác nhau, đặt một địa chỉ làm mặc định.
   - Checkout chỉ chọn địa chỉ, đổi địa chỉ và kiểm tra cước GHN cập nhật.
   - Đặt thử đơn COD/QR hoặc SePay sandbox phù hợp.
   - Nạp ví, xác nhận webhook test; kiểm tra ví chỉ cộng tiền một lần.
   - Kiểm tra cột số dư sau giao dịch trong lịch sử Ví và số điểm sau giao dịch trong lịch sử tích điểm.

## Lưu ý kiểm thử

Mã PHP đã được kiểm tra cú pháp. Blade templates đã được biên dịch trực tiếp thành công. Chưa thể chạy PHPUnit trong môi trường đóng gói do PHP runtime thiếu các extension `dom`, `mbstring`, `xmlwriter`; cần chạy bộ test trong Laragon có đủ extension và kiểm tra với database GHN/SePay của bạn.
