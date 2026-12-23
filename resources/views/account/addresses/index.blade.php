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
                                <label for="new_ten_nguoi_nhan" class="small font-weight-bold">Họ và tên người nhận
                                    *</label>
                                <input type="text" id="new_ten_nguoi_nhan" name="ten_nguoi_nhan" class="form-control"
                                    value="{{ old('ten_nguoi_nhan', $account->ho_ten) }}" maxlength="100" required>
                            </div>

                            <div class="form-group">
                                <label for="new_sdt_nguoi_nhan" class="small font-weight-bold">Số điện thoại nhận hàng
                                    *</label>
                                <input type="tel" id="new_sdt_nguoi_nhan" name="sdt_nguoi_nhan" class="form-control"
                                    value="{{ old('sdt_nguoi_nhan', $account->so_dien_thoai) }}" maxlength="15" required>
                            </div>

                            <div class="form-group">
                                <label class="small font-weight-bold">Tỉnh/Thành phố *</label>
                                <select class="form-control mb-2 js-ghn-province" name="to_province_id"
                                    data-label-target="#new_tinh_thanh" required>
                                    <option value="">Đang tải tỉnh/thành...</option>
                                    @foreach ($ghnProvinces as $province)
                                        <option value="{{ $province['id'] }}" @selected((string)old('to_province_id') === (string)$province['id'])>{{ $province['name'] }}</option>
                                    @endforeach
                                </select>
                                <label class="small font-weight-bold">Phường/Xã *</label>
                                <select class="form-control js-ghn-ward" name="to_ward_id_v2"
                                    data-label-target="#new_phuong_xa" required>
                                    <option value="">Chọn Tỉnh/Thành trước</option>
                                </select>
                                <small class="text-muted">Danh mục địa chỉ 2 cấp được tải trực tiếp từ GHN, không còn cấp Quận/Huyện.</small>
                            </div>
                            <input type="hidden" id="new_tinh_thanh" name="tinh_thanh" value="{{ old('tinh_thanh') }}">
                            <input type="hidden" id="new_phuong_xa" name="phuong_xa" value="{{ old('phuong_xa') }}">

                            <div class="form-group">
                                <label for="new_dia_chi_chi_tiet" class="small font-weight-bold">Địa chỉ chi tiết (số nhà,
                                    tên đường) *</label>
                                <textarea id="new_dia_chi_chi_tiet" name="dia_chi_chi_tiet" rows="2" class="form-control" maxlength="255"
                                    placeholder="Số nhà, ngõ/hẻm, tên đường..." required>{{ old('dia_chi_chi_tiet') }}</textarea>
                            </div>

                            <div class="custom-control custom-checkbox mb-3">
                                <input type="checkbox" class="custom-control-input" id="new_is_default" name="is_default"
                                    value="1" @checked(old('is_default', $addresses->isEmpty()))>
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
                    <div class="card border-0 shadow-sm mb-3"
                        style="border-radius:14px;{{ $isDefault ? 'border:1.5px solid #17212b !important;' : '' }}">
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
                                    <p class="mb-1 mt-2 text-dark">
                                        {{ $address->dia_chi_day_du ?: $address->dia_chi_chi_tiet }}</p>
                                    @if ($address->to_province_id && $address->to_ward_id_v2)
                                        <small class="text-success">
                                            <i class="fas fa-shipping-fast mr-1"></i> Đã liên kết danh mục địa chỉ GHN 2
                                            cấp
                                        </small>
                                    @endif
                                </div>

                                <div class="d-flex align-items-center mt-2 mt-sm-0" style="gap:6px;">
                                    @if (!$isDefault)
                                        <form action="{{ route('account.addresses.default', $address) }}" method="POST"
                                            class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-dark btn-sm">Đặt mặc
                                                định</button>
                                        </form>
                                    @endif
                                    <button type="button" class="btn btn-outline-secondary btn-sm"
                                        data-toggle="collapse" data-target="#edit-address-{{ $address->id }}">
                                        Sửa
                                    </button>
                                    <form action="{{ route('account.addresses.destroy', $address) }}" method="POST"
                                        class="d-inline" onsubmit="return confirm('Bạn có chắc muốn xóa địa chỉ này?');">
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
                                            <input type="text" name="ten_nguoi_nhan"
                                                class="form-control form-control-sm"
                                                value="{{ $address->ten_nguoi_nhan }}" maxlength="100" required>
                                        </div>
                                        <div class="form-group col-sm-6">
                                            <label class="small font-weight-bold">Số điện thoại *</label>
                                            <input type="tel" name="sdt_nguoi_nhan"
                                                class="form-control form-control-sm"
                                                value="{{ $address->sdt_nguoi_nhan }}" maxlength="15" required>
                                        </div>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group col-sm-6">
                                            <label class="small font-weight-bold">Tỉnh/Thành *</label>
                                            <select name="to_province_id" class="form-control form-control-sm js-ghn-province"
                                                data-selected="{{ $address->to_province_id }}"
                                                data-label-target="#edit-province-{{ $address->id }}" required>
                                                <option value="">Đang tải tỉnh/thành...</option>
                                                @foreach ($ghnProvinces as $province)
                                                    <option value="{{ $province['id'] }}" @selected((int)$address->to_province_id === (int)$province['id'])>{{ $province['name'] }}</option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" id="edit-province-{{ $address->id }}" name="tinh_thanh" value="{{ $address->tinh_thanh }}">
                                        </div>
                                        <div class="form-group col-sm-6">
                                            <label class="small font-weight-bold">Phường/Xã *</label>
                                            <select name="to_ward_id_v2" class="form-control form-control-sm js-ghn-ward"
                                                data-selected="{{ $address->to_ward_id_v2 }}"
                                                data-label-target="#edit-ward-{{ $address->id }}" required>
                                                <option value="{{ $address->to_ward_id_v2 }}">{{ $address->phuong_xa ?: 'Chọn Phường/Xã' }}</option>
                                            </select>
                                            <input type="hidden" id="edit-ward-{{ $address->id }}" name="phuong_xa" value="{{ $address->phuong_xa }}">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="small font-weight-bold">Địa chỉ chi tiết *</label>
                                        <input type="text" name="dia_chi_chi_tiet"
                                            class="form-control form-control-sm" value="{{ $address->dia_chi_chi_tiet }}"
                                            maxlength="255" required>
                                    </div>
                                    <div class="custom-control custom-checkbox mb-3">
                                        <input type="hidden" name="is_default" value="0">
                                        <input type="checkbox" class="custom-control-input"
                                            id="edit_default_{{ $address->id }}" name="is_default" value="1"
                                            @checked($isDefault)>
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
                            <p class="mb-0">Bạn chưa lưu địa chỉ giao hàng nào. Hãy thêm địa chỉ đầu tiên ở biểu mẫu bên
                                cạnh.</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const endpoint = @json(route('shop.checkout.ghn-locations'));
            const provinceSelects = document.querySelectorAll('.js-ghn-province');

            async function fetchItems(params) {
                const query = new URLSearchParams(params);
                const response = await fetch(endpoint + '?' + query.toString(), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const result = await response.json();
                if (!response.ok || !result.success || !Array.isArray(result.items)) {
                    throw new Error(result.message || 'Không tải được danh mục địa chỉ GHN.');
                }
                return result.items;
            }

            function setLabel(select) {
                const target = select.dataset.labelTarget ? document.querySelector(select.dataset.labelTarget) : null;
                if (target) target.value = select.selectedOptions[0]?.textContent?.trim() || '';
            }

            async function loadWards(form, province, ward, selectedWard = '') {
                ward.innerHTML = '<option value="">Đang tải phường/xã...</option>';
                ward.disabled = true;
                if (!province.value) {
                    ward.innerHTML = '<option value="">Chọn Tỉnh/Thành trước</option>';
                    return;
                }
                try {
                    const items = await fetchItems({ type: 'wards_new', province_id: province.value });
                    ward.innerHTML = items.length
                        ? '<option value="">Chọn Phường/Xã</option>'
                        : '<option value="">GHN chưa trả danh sách phường/xã - kiểm tra Token/Shop ID</option>';
                    items.forEach(item => {
                        const option = document.createElement('option');
                        option.value = item.id;
                        option.textContent = item.name;
                        option.selected = String(item.id) === String(selectedWard);
                        ward.appendChild(option);
                    });
                    ward.disabled = false;
                    setLabel(ward);
                } catch (error) {
                    ward.innerHTML = '<option value="">Không tải được phường/xã - kiểm tra Token GHN</option>';
                }
            }

            async function initForm(form) {
                const province = form.querySelector('.js-ghn-province');
                const ward = form.querySelector('.js-ghn-ward');
                if (!province || !ward) return;

                const selectedProvince = province.dataset.selected || province.value || '';
                const selectedWard = ward.dataset.selected || ward.value || '';
                if (!province.options.length || province.options.length === 1) {
                    province.innerHTML = '<option value="">Đang tải tỉnh/thành...</option>';
                    try {
                        const items = await fetchItems({ type: 'provinces_new' });
                        province.innerHTML = items.length
                            ? '<option value="">Chọn Tỉnh/Thành phố</option>'
                            : '<option value="">GHN chưa trả danh sách tỉnh/thành - kiểm tra Token/Shop ID</option>';
                        items.forEach(item => {
                            const option = document.createElement('option');
                            option.value = item.id;
                            option.textContent = item.name;
                            option.selected = String(item.id) === String(selectedProvince);
                            province.appendChild(option);
                        });
                    } catch (error) {
                        province.innerHTML = '<option value="">Không tải được tỉnh/thành - kiểm tra Token GHN</option>';
                    }
                }

                province.addEventListener('change', async () => {
                    setLabel(province);
                    await loadWards(form, province, ward);
                    setLabel(ward);
                });
                ward.addEventListener('change', () => setLabel(ward));

                if (selectedProvince) {
                    province.value = selectedProvince;
                    setLabel(province);
                    await loadWards(form, province, ward, selectedWard);
                } else if (province.options.length <= 1) {
                    try {
                        const items = await fetchItems({ type: 'provinces_new' });
                        province.innerHTML = items.length
                            ? '<option value="">Chọn Tỉnh/Thành phố</option>'
                            : '<option value="">GHN chưa trả danh sách tỉnh/thành - kiểm tra Token/Shop ID</option>';
                        items.forEach(item => {
                            const option = document.createElement('option');
                            option.value = item.id;
                            option.textContent = item.name;
                            province.appendChild(option);
                        });
                    } catch (error) {
                        province.innerHTML = '<option value="">Không tải được tỉnh/thành - kiểm tra Token GHN</option>';
                    }
                }
            }

            document.querySelectorAll('form').forEach(initForm);
        });
    </script>
@endpush
