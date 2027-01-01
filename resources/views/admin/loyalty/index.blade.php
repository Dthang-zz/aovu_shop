@extends('layouts.admin')

@section('title', 'Quản lý Tích điểm & Đổi quà')
@section('page-heading', 'Tích điểm & Đổi quà')
@section('page-subheading', 'Quản lý danh mục quà đổi điểm (voucher hoặc quà tặng vật lý) và lịch sử đổi điểm.')

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Thêm phần quà đổi điểm</h3></div>
                <form method="POST" action="{{ route('admin.loyalty.store') }}">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label>Tên phần quà *</label>
                            <input type="text" name="ten_qua" class="form-control" required placeholder="VD: Voucher giảm 50.000₫">
                        </div>
                        <div class="form-group">
                            <label>Loại quà *</label>
                            <select name="loai_qua" class="form-control" required>
                                <option value="voucher">Mã giảm giá (Voucher)</option>
                                <option value="gift">Quà tặng vật lý</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Điểm cần đổi *</label>
                            <input type="number" name="diem_can" class="form-control" min="1" value="50" required>
                        </div>
                        <div class="form-group">
                            <label>Giá trị giảm (nếu là Voucher, VNĐ)</label>
                            <input type="number" name="gia_tri_giam" class="form-control" min="0" value="50000">
                        </div>
                        <div class="form-group">
                            <label>Đơn tối thiểu (VNĐ)</label>
                            <input type="number" name="don_toi_thieu" class="form-control" min="0" value="200000">
                        </div>
                        <div class="form-group">
                            <label>Mô tả ngắn</label>
                            <textarea name="mo_ta" rows="2" class="form-control"></textarea>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary btn-block">Thêm phần quà</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h3 class="card-title">Danh sách phần quà hiện có</h3></div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Phần quà</th>
                                <th>Loại</th>
                                <th class="text-center">Điểm cần</th>
                                <th>Trạng thái</th>
                                <th class="text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rewards as $reward)
                                <tr>
                                    <td>
                                        <strong>{{ $reward->ten_qua }}</strong>
                                        @if ($reward->mo_ta)<div class="small text-muted">{{ $reward->mo_ta }}</div>@endif
                                    </td>
                                    <td><span class="badge badge-info">{{ $reward->loai_qua === 'gift' ? 'Quà tặng' : 'Voucher' }}</span></td>
                                    <td class="text-center font-weight-bold text-primary">{{ number_format((int) $reward->diem_can) }} đ</td>
                                    <td><span class="badge badge-{{ $reward->trang_thai ? 'success' : 'secondary' }}">{{ $reward->trang_thai ? 'Đang mở' : 'Tạm ẩn' }}</span></td>
                                    <td class="text-right">
                                        <form method="POST" action="{{ route('admin.loyalty.toggle', $reward) }}" style="display:inline;">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-xs btn-outline-secondary">{{ $reward->trang_thai ? 'Ẩn' : 'Mở' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.loyalty.destroy', $reward) }}" style="display:inline;" onsubmit="return confirm('Xóa phần quà này?');">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-xs btn-outline-danger">Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">Chưa có phần quà nào.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Lịch sử đổi điểm gần nhất</h3></div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-sm">
                        <thead>
                            <tr><th>Khách hàng</th><th>Quà đã đổi</th><th>Mã nhận quà</th><th class="text-right">Điểm trừ</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($redemptions as $row)
                                <tr>
                                    <td>{{ $row->customer_name ?? '#'.$row->tai_khoan_id }}</td>
                                    <td>{{ $row->reward_name ?? ($row->phan_qua_id ? 'Quà #'.$row->phan_qua_id : ($row->mo_ta ?? 'Đổi điểm')) }}</td>
                                    <td><code>{{ $row->voucher_code ?: '—' }}</code></td>
                                    <td class="text-right text-danger font-weight-bold">-{{ number_format(abs((int) ($row->diem_thay_doi ?? $row->diem_da_dung ?? 0))) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Chưa có lượt đổi điểm nào.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
