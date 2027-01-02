@extends('layouts.admin')

@section('title', 'Quản lý Liên hệ khách hàng')
@section('page-heading', 'Liên hệ & Phản hồi khách hàng')
@section('page-subheading', 'Theo dõi và xử lý tin nhắn khách hàng gửi từ trang Liên hệ.')

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">Danh sách lời nhắn</h3>
            <form method="GET" class="form-inline" style="gap:8px;">
                <select name="status" class="form-control form-control-sm">
                    <option value="">Tất cả trạng thái</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Chờ phản hồi</option>
                    <option value="replied" {{ $status === 'replied' ? 'selected' : '' }}>Đã phản hồi</option>
                    <option value="resolved" {{ $status === 'resolved' ? 'selected' : '' }}>Đã hoàn tất</option>
                </select>
                <button class="btn btn-sm btn-primary">Lọc</button>
            </form>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Khách hàng</th>
                        <th>Chủ đề & Nội dung</th>
                        <th>Thời gian</th>
                        <th>Trạng thái</th>
                        <th class="text-right">Cập nhật</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($messages as $msg)
                        <tr>
                            <td>
                                <strong>{{ $msg->full_name }}</strong>
                                <div class="small text-muted">{{ $msg->email }} · {{ $msg->phone ?: '—' }}</div>
                            </td>
                            <td>
                                <div class="font-weight-bold">{{ $msg->subject }}</div>
                                <div class="small text-dark">{{ $msg->message }}</div>
                            </td>
                            <td class="small text-muted">{{ $msg->created_at?->format('d/m/Y H:i') }}</td>
                            <td>
                                <span class="badge badge-{{ $msg->status === 'resolved' ? 'success' : ($msg->status === 'replied' ? 'info' : 'warning') }}">
                                    {{ $msg->status === 'resolved' ? 'Đã hoàn tất' : ($msg->status === 'replied' ? 'Đã phản hồi' : 'Chờ phản hồi') }}
                                </span>
                            </td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('admin.contacts.update', $msg) }}" class="d-flex flex-column align-items-end" style="gap:6px;">
                                    @csrf @method('PATCH')
                                    <div class="form-inline justify-content-end" style="gap:4px;">
                                        <a href="{{ route('admin.contacts.show', $msg) }}" class="btn btn-sm btn-default text-primary" title="Xem chi tiết & trả lời">
                                            <i class="far fa-eye"></i> Chi tiết
                                        </a>
                                        <select name="status" class="form-control form-control-sm">
                                            <option value="pending" {{ $msg->status === 'pending' ? 'selected' : '' }}>Chờ phản hồi</option>
                                            <option value="replied" {{ $msg->status === 'replied' ? 'selected' : '' }}>Đã phản hồi</option>
                                            <option value="resolved" {{ $msg->status === 'resolved' ? 'selected' : '' }}>Đã hoàn tất</option>
                                        </select>
                                        <button class="btn btn-sm btn-outline-primary">Lưu</button>
                                    </div>
                                    <input type="text" name="reply_message" class="form-control form-control-sm" style="max-width:260px;" placeholder="Gửi email phản hồi (tuỳ chọn)...">
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Chưa có liên hệ nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($messages instanceof \Illuminate\Pagination\LengthAwarePaginator && $messages->hasPages())
            <div class="card-footer">{{ $messages->links() }}</div>
        @endif
    </div>
@endsection
