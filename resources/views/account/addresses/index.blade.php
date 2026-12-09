@extends('layouts.client')

@section('title', 'Sổ địa chỉ giao hàng')
@section('eyebrow', 'AOVU / TÀI KHOẢN')
@section('page_heading', 'Sổ địa chỉ giao hàng')
@section('page_subtitle', 'Quản lý địa chỉ nhận hàng và chọn địa chỉ mặc định để thanh toán nhanh hơn.')

@push('styles')
    @include('partials.storefront-bootstrap')
@endpush

@section('content')
    <div style="max-width:1040px;margin:0 auto;">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 font-weight-bold mb-1">Sổ địa chỉ giao hàng</h1>
                <p class="text-muted mb-0">Quản lý địa chỉ nhận hàng và chọn địa chỉ mặc định để thanh toán nhanh hơn.</p>
            </div>
            <div class="mt-2 mt-sm-0">
                <a href="{{ route('account.profile') }}" class="btn btn-outline-secondary btn-sm mr-2">
                    <i class="fas fa-user mr-1"></i> Hồ sơ tài khoản
                </a>
                <a href="{{ route('shop.checkout') }}" class="btn btn-dark btn-sm">
                    <i class="fas fa-credit-card mr-1"></i> Đến trang thanh toán
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Vui lòng kiểm tra lại thông tin:</strong>
                <ul class="mb-0 pl-3 mt-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row">
            <div class="col-lg-5 mb-4">
                <div class="card border-0 shadow-sm" style="border-radius:14px;">
                    <div class="card-body p-4">
                        <h2 class="h5 font-weight-bold mb-3">Thêm địa chỉ mới</h2>
                        <form action="{{ route('account.addresses.store') }}" method="POST" id="create-address-form">
                            @csrf
                            <div class="form-group">
                                <label for="new_ten_nguoi_nhan" class="small font-weight-bold">Họ và tên người nhận *</label>
                                <input type="text" id="new_ten_nguoi_nhan" name="ten_nguoi_nhan" class="form-control"
                                    value="{{ old('ten_nguoi_nhan', $account->ho_ten) }}" maxlength="100" required>
                            </div>

                            <div class="form-group">
                                <label for="new_sdt_nguoi_nhan" class="small font-weight-bold">Số điện thoại nhận hàng *</label>
                                <input type="tel" id="new_sdt_nguoi_nhan" name="sdt_nguoi_nhan" class="form-control"
                                    value="{{ old('sdt_nguoi_nhan', $account->so_dien_thoai) }}" maxlength="15" required>
                            </div>

                            @if ($ghnConfigured && count($ghnProvinces) > 0)
                                <div class="form-group">
                                    <label class="small font-weight-bold">Khu vực Giao Hàng Nhanh (Tỉnh / Quận / Phường)</label>
                                    <select class="form-control mb-2 js-ghn-province" name="to_province_id" data-label-target="#new_tinh_thanh">
                                        <option value="">Chọn Tỉnh/Thành phố</option>
                                        @foreach ($ghnProvinces as $province)
                                            <option value="{{ $province['id'] }}">{{ $province['name'] }}</option>
                                        @endforeach
                                    </select>
                                    <select class="form-control mb-2 js-ghn-district" name="to_district_id" data-label-target="#new_quan_huyen">
                                        <option value="">Chọn Quận/Huyện</option>
                                    </select>
                                    <select class="form-control js-ghn-ward" name="to_ward_code" data-label-target="#new_phuong_xa">
                                        <option value="">Chọn Phường/Xã</option>
                                    </select>
                                </div>
                            @endif

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label for="new_tinh_thanh" class="small font-weight-bold">Tỉnh/Thành</label>
                                    <input type="text" id="new_tinh_thanh" name="tinh_thanh" class="form-control"
                                        value="{{ old('tinh_thanh') }}" maxlength="100" placeholder="VD: TP.HCM">
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="new_quan_huyen" class="small font-weight-bold">Quận/Huyện</label>
                                    <input type="text" id="new_quan_huyen" name="quan_huyen" class="form-control"
                                        value="{{ old('quan_huyen') }}" maxlength="100" placeholder="VD: Quận 1">
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="new_phuong_xa" class="small font-weight-bold">Phường/Xã</label>
                                    <input type="text" id="new_phuong_xa" name="phuong_xa" class="form-control"
                                        value="{{ old('phuong_xa') }}" maxlength="100" placeholder="VD: Bến Nghé">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="new_dia_chi_chi_tiet" class="small font-weight-bold">Địa chỉ chi tiết (số nhà, tên đường) *</label>
                                <textarea id="new_dia_chi_chi_tiet" name="dia_chi_chi_tiet" rows="2" class="form-control" maxlength="255"
                                    placeholder="Số nhà, ngõ/hẻm, tên đường..." required>{{ old('dia_chi_chi_tiet') }}</textarea>
                            </div>

                            <div class="custom-control custom-checkbox mb-3">
                                <input type="checkbox" class="custom-control-input" id="new_is_default" name="is_default" value="1"
                                    @checked(old('is_default', $addresses->isEmpty()))>
                                <label class="custom-control-label small" for="new_is_default">
                                    Đặt làm địa chỉ mặc định
                                </label>
                            </div>

                            <button type="submit" class="btn btn-dark btn-block font-weight-bold">
                                <i class="fas fa-plus mr-1"></i> Lưu địa chỉ mới
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <h2 class="h5 font-weight-bold mb-3">Địa chỉ đã lưu ({{ $addresses->count() }})</h2>

                @forelse ($addresses as $address)
                    @php
                        $isDefault = $address->isDefaultAddress();
                    @endphp
                    <div class="card border-0 shadow-sm mb-3" style="border-radius:14px;{{ $isDefault ? 'border:1.5px solid #17212b !important;' : '' }}">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start flex-wrap">
                                <div>
                                    <div class="d-flex align-items-center flex-wrap" style="gap:8px;">
                                        <strong style="font-size:16px;">{{ $address->ten_nguoi_nhan }}</strong>
                                        <span class="text-muted">| {{ $address->sdt_nguoi_nhan }}</span>
                                        @if ($isDefault)
                                            <span class="badge badge-dark px-2 py-1">Mặc định</span>
                                        @endif
                                    </div>
                                    <p class="mb-1 mt-2 text-dark">{{ $address->dia_chi_day_du ?: $address->dia_chi_chi_tiet }}</p>
                                    @if ($address->to_district_id && $address->to_ward_code)
                                        <small class="text-success">
                                            <i class="fas fa-shipping-fast mr-1"></i> Đã gắn mã vùng GHN (Quận #{{ $address->to_district_id }} · Phường #{{ $address->to_ward_code }})
                                        </small>
                                    @endif
                                </div>

                                <div class="d-flex align-items-center mt-2 mt-sm-0" style="gap:6px;">
                                    @if (! $isDefault)
                                        <form action="{{ route('account.addresses.default', $address) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-dark btn-sm">Đặt mặc định</button>
                                        </form>
                                    @endif
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle="collapse"
                                        data-target="#edit-address-{{ $address->id }}">
                                        Sửa
                                    </button>
                                    <form action="{{ route('account.addresses.destroy', $address) }}" method="POST" class="d-inline"
                                        onsubmit="return confirm('Bạn có chắc muốn xóa địa chỉ này?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Xóa</button>
                                    </form>
                                </div>
                            </div>

                            <div class="collapse mt-3 pt-3 border-top" id="edit-address-{{ $address->id }}">
                                <form action="{{ route('account.addresses.update', $address) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="form-row">
                                        <div class="form-group col-sm-6">
                                            <label class="small font-weight-bold">Người nhận *</label>
                                            <input type="text" name="ten_nguoi_nhan" class="form-control form-control-sm"
                                                value="{{ $address->ten_nguoi_nhan }}" maxlength="100" required>
                                        </div>
                                        <div class="form-group col-sm-6">
                                            <label class="small font-weight-bold">Số điện thoại *</label>
                                            <input type="tel" name="sdt_nguoi_nhan" class="form-control form-control-sm"
                                                value="{{ $address->sdt_nguoi_nhan }}" maxlength="15" required>
                                        </div>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group col-sm-4">
                                            <label class="small font-weight-bold">Tỉnh/Thành</label>
                                            <input type="text" name="tinh_thanh" class="form-control form-control-sm"
                                                value="{{ $address->tinh_thanh }}" maxlength="100">
                                        </div>
                                        <div class="form-group col-sm-4">
                                            <label class="small font-weight-bold">Quận/Huyện</label>
                                            <input type="text" name="quan_huyen" class="form-control form-control-sm"
                                                value="{{ $address->quan_huyen }}" maxlength="100">
                                        </div>
                                        <div class="form-group col-sm-4">
                                            <label class="small font-weight-bold">Phường/Xã</label>
                                            <input type="text" name="phuong_xa" class="form-control form-control-sm"
                                                value="{{ $address->phuong_xa }}" maxlength="100">
                                        </div>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group col-sm-4">
                                            <label class="small text-muted">Mã Tỉnh GHN</label>
                                            <input type="number" name="to_province_id" class="form-control form-control-sm"
                                                value="{{ $address->to_province_id }}" min="1">
                                        </div>
                                        <div class="form-group col-sm-4">
                                            <label class="small text-muted">Mã Quận GHN</label>
                                            <input type="number" name="to_district_id" class="form-control form-control-sm"
                                                value="{{ $address->to_district_id }}" min="1">
                                        </div>
                                        <div class="form-group col-sm-4">
                                            <label class="small text-muted">Mã Phường GHN</label>
                                            <input type="text" name="to_ward_code" class="form-control form-control-sm"
                                                value="{{ $address->to_ward_code }}" maxlength="30">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="small font-weight-bold">Địa chỉ chi tiết *</label>
                                        <input type="text" name="dia_chi_chi_tiet" class="form-control form-control-sm"
                                            value="{{ $address->dia_chi_chi_tiet }}" maxlength="255" required>
                                    </div>
                                    <div class="custom-control custom-checkbox mb-3">
                                        <input type="hidden" name="is_default" value="0">
                                        <input type="checkbox" class="custom-control-input" id="edit_default_{{ $address->id }}"
                                            name="is_default" value="1" @checked($isDefault)>
                                        <label class="custom-control-label small" for="edit_default_{{ $address->id }}">
                                            Đặt làm địa chỉ mặc định
                                        </label>
                                    </div>
                                    <button type="submit" class="btn btn-dark btn-sm">Cập nhật địa chỉ</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="card border-0 shadow-sm" style="border-radius:14px;">
                        <div class="card-body p-5 text-center text-muted">
                            <i class="fas fa-map-marker-alt mb-3" style="font-size:2rem;"></i>
                            <p class="mb-0">Bạn chưa lưu địa chỉ giao hàng nào. Hãy thêm địa chỉ đầu tiên ở biểu mẫu bên cạnh.</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @if ($ghnConfigured)
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const ghnUrl = @json(route('shop.checkout.ghn-locations'));
                const form = document.getElementById('create-address-form');
                if (!form) return;

                const provinceSelect = form.querySelector('.js-ghn-province');
                const districtSelect = form.querySelector('.js-ghn-district');
                const wardSelect = form.querySelector('.js-ghn-ward');

                function syncLabel(selectEl) {
                    const targetSelector = selectEl?.dataset?.labelTarget;
                    if (!targetSelector) return;
                    const input = document.querySelector(targetSelector);
                    if (!input) return;
                    const selectedOption = selectEl.options[selectEl.selectedIndex];
                    input.value = selectEl.value && selectedOption ? selectedOption.textContent.trim() : '';
                }

                function resetSelect(selectEl, placeholder) {
                    if (!selectEl) return;
                    selectEl.innerHTML = '';
                    const opt = document.createElement('option');
                    opt.value = '';
                    opt.textContent = placeholder;
                    selectEl.appendChild(opt);
                }

                async function loadOptions(type, params, selectEl, placeholder, valueKey, labelKey) {
                    resetSelect(selectEl, placeholder);
                    const query = new URLSearchParams({ type, ...params });
                    try {
                        const res = await fetch(`${ghnUrl}?${query.toString()}`, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        const data = await res.json();
                        if (!res.ok || !data.success || !Array.isArray(data.items)) return;
                        data.items.forEach(function(item) {
                            const opt = document.createElement('option');
                            opt.value = String(item[valueKey]);
                            opt.textContent = item[labelKey];
                            selectEl.appendChild(opt);
                        });
                    } catch (e) {}
                }

                if (provinceSelect && districtSelect && wardSelect) {
                    provinceSelect.addEventListener('change', async function() {
                        syncLabel(provinceSelect);
                        resetSelect(wardSelect, 'Chọn Phường/Xã');
                        syncLabel(wardSelect);
                        if (provinceSelect.value) {
                            await loadOptions('districts', { province_id: provinceSelect.value }, districtSelect, 'Chọn Quận/Huyện', 'id', 'name');
                        } else {
                            resetSelect(districtSelect, 'Chọn Quận/Huyện');
                        }
                        syncLabel(districtSelect);
                    });

                    districtSelect.addEventListener('change', async function() {
                        syncLabel(districtSelect);
                        if (districtSelect.value) {
                            await loadOptions('wards', { district_id: districtSelect.value }, wardSelect, 'Chọn Phường/Xã', 'code', 'name');
                        } else {
                            resetSelect(wardSelect, 'Chọn Phường/Xã');
                        }
                        syncLabel(wardSelect);
                    });

                    wardSelect.addEventListener('change', function() {
                        syncLabel(wardSelect);
                    });
                }
            });
        </script>
    @endif
@endpush
