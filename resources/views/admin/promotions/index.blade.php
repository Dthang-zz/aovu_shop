@extends('layouts.admin')

@section('title', 'Khuyến mãi')
@section('page-heading', 'Chương trình khuyến mãi')
@section('page-subheading', 'Quản lý chương trình giảm giá theo phần trăm hoặc số tiền cố định cho sản phẩm.')
@section('breadcrumb', 'Khuyến mãi')

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="card-header py-3">
            <div class="row align-items-center">
                <div class="col-md-4">
                    <h3 class="card-title"><i class="fas fa-tags text-primary mr-2"></i>Danh sách chương trình</h3>
                </div>
                <div class="col-md-8 mt-3 mt-md-0">
                    <div class="d-flex flex-wrap justify-content-md-end" style="gap: 8px;">
                        <form method="GET" action="{{ route('admin.promotions.index') }}" class="d-flex flex-wrap" style="gap: 6px;">
                            <div class="input-group input-group-sm" style="max-width: 220px">
                                <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Tìm tên chương trình...">
                                <div class="input-group-append">
                                    <button class="btn btn-default" type="submit" aria-label="Tìm"><i class="fas fa-search"></i></button>
                                </div>
                            </div>
                            <select name="status" class="form-control form-control-sm" style="max-width: 160px" onchange="this.form.requestSubmit()">
                                <option value="">Tất cả trạng thái</option>
                                <option value="running" @selected(request('status') === 'running')>Đang áp dụng</option>
                                <option value="upcoming" @selected(request('status') === 'upcoming')>Sắp diễn ra</option>
                                <option value="ended" @selected(request('status') === 'ended')>Đã kết thúc</option>
                                <option value="inactive" @selected(request('status') === 'inactive')>Đã tắt</option>
                            </select>
                            <a href="{{ route('admin.promotions.index') }}" class="btn btn-default btn-sm" title="Xóa bộ lọc"><i class="fas fa-undo"></i></a>
                        </form>
                        <a href="{{ route('admin.promotions.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus mr-1"></i>Tạo khuyến mãi
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="pl-3">Tên chương trình</th>
                        <th>Mức giảm</th>
                        <th>Sản phẩm áp dụng</th>
                        <th>Thời gian</th>
                        <th>Trạng thái</th>
                        <th class="text-right pr-3">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($promotions as $promotion)
                        @php
                            $isRunning = $promotion->trang_thai
                                && $promotion->ngay_bat_dau->lte(now())
                                && $promotion->ngay_ket_thuc->gte(now());
                            $isUpcoming = $promotion->ngay_bat_dau->gt(now());
                        @endphp
                        <tr>
                            <td class="pl-3 font-weight-bold">{{ $promotion->ten_chuong_trinh }}</td>
                            <td class="font-weight-bold text-primary">{{ $promotion->formattedDiscount() }}</td>
                            <td>
                                @foreach ($promotion->products as $product)
                                    <span class="badge badge-light border">{{ $product->ten_san_pham }}</span>
                                @endforeach
                            </td>
                            <td>{{ $promotion->ngay_bat_dau->format('d/m/Y H:i') }} – {{ $promotion->ngay_ket_thuc->format('d/m/Y H:i') }}</td>
                            <td>
                                @if (! $promotion->trang_thai)
                                    <span class="badge badge-secondary">Đã tắt</span>
                                @elseif ($isRunning)
                                    <span class="badge badge-success">Đang áp dụng</span>
                                @elseif ($isUpcoming)
                                    <span class="badge badge-info">Sắp diễn ra</span>
                                @else
                                    <span class="badge badge-light">Đã kết thúc</span>
                                @endif
                            </td>
                            <td class="text-right pr-3 text-nowrap">
                                <a href="{{ route('admin.promotions.show', $promotion) }}" class="btn btn-default btn-sm text-info" aria-label="Xem chi tiết {{ $promotion->ten_chuong_trinh }}">
                                    <i class="far fa-eye"></i>
                                </a>
                                <a href="{{ route('admin.promotions.edit', $promotion) }}" class="btn btn-default btn-sm text-primary" aria-label="Chỉnh sửa {{ $promotion->ten_chuong_trinh }}">
                                    <i class="far fa-edit"></i>
                                </a>
                                <form method="POST" action="{{ route('admin.promotions.destroy', $promotion) }}" class="d-inline" onsubmit="return confirm('Bạn có chắc muốn xóa chương trình này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-default btn-sm text-danger" aria-label="Xóa {{ $promotion->ten_chuong_trinh }}">
                                        <i class="far fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">Chưa có chương trình khuyến mãi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($promotions->hasPages())
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <span class="text-muted small">Hiển thị {{ $promotions->firstItem() }}–{{ $promotions->lastItem() }} trên {{ $promotions->total() }} chương trình</span>
                {{ $promotions->links() }}
            </div>
        @endif
    </div>
@endsection
