# AOVU Shop — Client UI scaffold

## Phạm vi thay đổi
- Thay mới `resources/views/layouts/client.blade.php` thành layout dùng chung cho khu vực khách hàng.
- Tạo lại các view Client dưới `resources/views/client`, `resources/views/storefront`, `resources/views/auth`, `resources/views/news`.
- Chuyển route `/` sang trang chủ `client.home`.
- Giữ nguyên các Controller, Model, Migration, database, route xử lý nghiệp vụ và toàn bộ view Admin.
- Xóa các layout Client cũ `layouts/auth.blade.php`, `layouts/storefront.blade.php` và widget view cũ không còn được layout mới sử dụng.

## Các trang khung đã tạo
- Trang chủ
- Danh sách sản phẩm
- Chi tiết sản phẩm
- Giỏ hàng
- Thanh toán
- Thông tin chuyển khoản
- Đặt hàng thành công
- Đăng nhập / Đăng ký
- Hồ sơ tài khoản
- Tin tức / Chi tiết tin tức
- Đơn hàng / Chi tiết đơn hàng (view khung, chưa gắn route)
- Yêu thích, Khuyến mãi, Hỗ trợ, Liên hệ, Chính sách (view khung, chưa gắn route)

## Cách dùng
Các view Client sử dụng:
```blade
@extends('layouts.client')
@section('title', 'Tên trang')
@section('eyebrow', 'AOVU / SECTION')
@section('page_heading', 'Page title')
@section('page_subtitle', 'Mô tả ngắn')
@section('content')
    {{-- Nhóm phát triển nội dung trang tại đây --}}
@endsection
```

## Lưu ý
Đây là bộ khung giao diện. Form, xử lý submit, truy vấn dữ liệu, giỏ hàng, thanh toán, yêu thích, đơn hàng và API chưa được triển khai trong các view mới. Các endpoint/controller hiện tại được giữ lại, nhưng các view cũ đã được thay bằng placeholder nên luồng giao diện nghiệp vụ sẽ cần nhóm tích hợp lại.
