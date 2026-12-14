@extends('layouts.admin')

@section('title', 'Thống kê từ khóa tìm kiếm')
@section('page-heading', 'Phân tích từ khóa tìm kiếm')
@section('page-subheading', 'Nắm bắt xu hướng tìm kiếm của khách hàng và các từ khóa chưa có sản phẩm đáp ứng.')

@section('content')
    <div class="row mb-3">
        <div class="col-md-6">
            <div class="small-box bg-primary">
                <div class="inner">
                    <h3>{{ number_format($totalSearches) }}</h3>
                    <p>Tổng lượt tìm kiếm</p>
                </div>
                <div class="icon"><i class="fas fa-search"></i></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ number_format($uniqueKeywords) }}</h3>
                    <p>Từ khóa khác nhau</p>
                </div>
                <div class="icon"><i class="fas fa-hashtag"></i></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Top từ khóa được tìm nhiều nhất</h3></div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover">
                        <thead>
                            <tr><th>Từ khóa</th><th class="text-center">Số lượt tìm</th><th class="text-center">KQ trung bình</th><th>Lần cuối</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($topKeywords as $row)
                                <tr>
                                    <td><strong>{{ $row->keyword }}</strong></td>
                                    <td class="text-center"><span class="badge badge-primary">{{ number_format((int) $row->search_count) }}</span></td>
                                    <td class="text-center">{{ number_format((float) $row->avg_results, 1) }}</td>
                                    <td class="small text-muted">{{ $row->last_searched_at ? \Illuminate\Support\Carbon::parse($row->last_searched_at)->format('d/m/Y H:i') : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">Chưa có dữ liệu tìm kiếm.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Từ khóa chưa có kết quả (0 sản phẩm)</h3></div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-sm">
                        <thead>
                            <tr><th>Từ khóa</th><th class="text-center">Số lượt</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($zeroResultKeywords as $row)
                                <tr>
                                    <td>{{ $row->keyword }}</td>
                                    <td class="text-center"><span class="badge badge-warning">{{ number_format((int) $row->search_count) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted py-4">Không có từ khóa rỗng nào.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
