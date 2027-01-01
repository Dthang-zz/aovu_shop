@extends('layouts.admin')

@section('title', 'Chi tiết liên hệ #' . $contact->id)
@section('page-heading', 'Chi tiết & Phản hồi liên hệ #' . $contact->id)
@section('page-subheading', 'Xem nội dung khách hàng gửi và phản hồi trực tiếp qua email.')
@section('breadcrumb', 'Chi tiết liên hệ')

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-envelope-open-text text-primary mr-2"></i>Thông tin lời nhắn</h3>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Khách hàng</dt>
                        <dd class="col-sm-8">{{ $contact->full_name }}</dd>

                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8">{{ $contact->email }}</dd>

                        <dt class="col-sm-4">Số điện thoại</dt>
                        <dd class="col-sm-8">{{ $contact->phone ?: '—' }}</dd>

                        <dt class="col-sm-4">Chủ đề</dt>
                        <dd class="col-sm-8 font-weight-bold">{{ $contact->subject }}</dd>

                        <dt class="col-sm-4">Thời gian gửi</dt>
                        <dd class="col-sm-8">{{ $contact->created_at?->format('d/m/Y H:i') }}</dd>

                        <dt class="col-sm-4">Nội dung</dt>
                        <dd class="col-sm-8">{!! nl2br(e($contact->message)) !!}</dd>
                    </dl>

                    @if (!empty($contact->reply_message))
                        <hr>
                        <div class="p-3 bg-light rounded border">
                            <div class="small text-muted mb-1">
                                <strong>Đã phản hồi</strong>
                                @if ($contact->replied_at)
                                    lúc {{ $contact->replied_at->format('d/m/Y H:i') }}
                                @endif
                                @if ($contact->repliedBy)
                                    bởi {{ $contact->repliedBy->ho_ten }}
                                @endif
                            </div>
                            <div>{!! nl2br(e($contact->reply_message)) !!}</div>
                        </div>
                    @endif
                </div>
                <div class="card-footer">
                    <a href="{{ route('admin.contacts.index') }}" class="btn btn-default btn-sm">Quay lại danh sách</a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-reply text-primary mr-2"></i>Gửi phản hồi qua email</h3>
                </div>
                <form method="POST" action="{{ route('admin.contacts.update', $contact) }}">
                    @csrf
                    @method('PATCH')
                    <div class="card-body">
                        <div class="form-group">
                            <label for="status">Trạng thái xử lý</label>
                            <select name="status" id="status" class="form-control">
                                <option value="pending" @selected($contact->status === 'pending')>Chờ phản hồi</option>
                                <option value="replied" @selected($contact->status === 'replied')>Đã phản hồi</option>
                                <option value="resolved" @selected($contact->status === 'resolved')>Đã hoàn tất</option>
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label for="reply_message">Nội dung phản hồi gửi tới {{ $contact->email }}</label>
                            <textarea name="reply_message" id="reply_message" rows="6" maxlength="5000"
                                class="form-control @error('reply_message') is-invalid @enderror"
                                placeholder="Nhập nội dung phản hồi cho khách hàng...">{{ old('reply_message', $contact->reply_message) }}</textarea>
                            @error('reply_message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane mr-1"></i> Lưu &amp; Gửi phản hồi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
