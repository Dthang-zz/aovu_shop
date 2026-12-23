@extends('layouts.admin')

@section('title', 'Quản lý Ví khách hàng')
@section('page-heading', 'Quản lý Ví AOVU')
@section('page-subheading', 'Theo dõi số dư ví, khóa/mở khóa và điều chỉnh số dư ví khách hàng.')

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row mb-3">
        <div class="col-md-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ number_format($totalWallets) }}</h3>
                    <p>Tổng số Ví khách hàng</p>
                </div>
                <div class="icon"><i class="fas fa-wallet"></i></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ number_format($totalBalance, 0, ',', '.') }} ₫</h3>
                    <p>Tổng số dư toàn hệ thống</p>
                </div>
                <div class="icon"><i class="fas fa-coins"></i></div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">Danh sách Ví khách hàng</h3>
            <form method="GET" class="form-inline">
                <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm mr-2" placeholder="Tìm tên hoặc email...">
                <button type="submit" class="btn btn-sm btn-primary">Tìm</button>
            </form>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Khách hàng</th>
                        <th class="text-right">Số dư</th>
                        <th>Trạng thái</th>
                        <th>Điều chỉnh nhanh</th>
                        <th class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($wallets as $wallet)
                        <tr>
                            <td>
                                <strong>{{ $wallet->account?->ho_ten ?? 'Tài khoản #'.$wallet->tai_khoan_id }}</strong>
                                <div class="small text-muted">{{ $wallet->account?->email }}</div>
                            </td>
                            <td class="text-right font-weight-bold text-primary">{{ number_format((int) $wallet->balance, 0, ',', '.') }} ₫</td>
                            <td>
                                <span class="badge badge-{{ $wallet->is_locked ? 'danger' : 'success' }}">
                                    {{ $wallet->is_locked ? 'Đang khóa' : 'Hoạt động' }}
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.wallets.adjust', $wallet) }}" class="form-inline" style="gap:4px;">
                                    @csrf
                                    <select name="action" class="form-control form-control-sm">
                                        <option value="credit">+ Cộng</option>
                                        <option value="debit">- Trừ</option>
                                    </select>
                                    <input type="number" name="amount" min="1000" step="1000" placeholder="Số tiền" class="form-control form-control-sm" style="width:110px;" required>
                                    <input type="text" name="description" placeholder="Lý do..." class="form-control form-control-sm" style="width:140px;" required>
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Áp dụng</button>
                                </form>
                            </td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('admin.wallets.toggle-lock', $wallet) }}" style="display:inline;">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-{{ $wallet->is_locked ? 'success' : 'warning' }}">
                                        {{ $wallet->is_locked ? 'Mở khóa' : 'Khóa ví' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Chưa có ví khách hàng nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($wallets->hasPages())
            <div class="card-footer">{{ $wallets->links() }}</div>
        @endif
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">15 giao dịch Ví gần nhất</h3></div>
        <div class="card-body table-responsive p-0">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Khách hàng</th>
                        <th>Loại</th>
                        <th>Nội dung</th>
                        <th class="text-right">Số tiền</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentTransactions as $tx)
                        <tr>
                            <td>{{ $tx->created_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ $tx->account?->ho_ten ?? '#'.$tx->tai_khoan_id }}</td>
                            <td><span class="badge badge-{{ $tx->isCredit() ? 'success' : 'info' }}">{{ $tx->typeLabel() }}</span></td>
                            <td>{{ $tx->description }}</td>
                            <td class="text-right font-weight-bold {{ $tx->isCredit() ? 'text-success' : 'text-danger' }}">
                                {{ $tx->isCredit() ? '+' : '-' }}{{ number_format((int) $tx->amount, 0, ',', '.') }} ₫
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Chưa có giao dịch nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
