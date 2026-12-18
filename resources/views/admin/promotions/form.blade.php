@extends('layouts.admin')

@section('title', $promotion->exists ? 'Chỉnh sửa khuyến mãi' : 'Tạo khuyến mãi')
@section('page-heading', $promotion->exists ? 'Chỉnh sửa khuyến mãi' : 'Tạo chương trình khuyến mãi')
@section('breadcrumb')
    <a href="{{ route('admin.promotions.index') }}">Khuyến mãi</a>
@endsection

@section('content')
    @php
        $currentType = old('loai_giam', $promotion->loai_giam ?: \App\Models\Promotion::TYPE_PERCENT);
        $isFixedType = $currentType === \App\Models\Promotion::TYPE_FIXED;
        $selectedIds = array_map('intval', (array) old('san_pham_ids', $selectedProductIds));
    @endphp
    <div class="row">
        <div class="col-lg-9">
            <form method="POST" action="{{ $promotion->exists ? route('admin.promotions.update', $promotion) : route('admin.promotions.store') }}">
                @csrf
                @if ($promotion->exists)
                    @method('PUT')
                @endif
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Thông tin chương trình</h3></div>
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                            </div>
                        @endif
                        <div class="form-group">
                            <label for="ten_chuong_trinh">Tên chương trình <span class="text-danger">*</span></label>
                            <input id="ten_chuong_trinh" name="ten_chuong_trinh" class="form-control" maxlength="255" required value="{{ old('ten_chuong_trinh', $promotion->ten_chuong_trinh) }}">
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="loai_giam">Hình thức giảm giá <span class="text-danger">*</span></label>
                                <select id="loai_giam" name="loai_giam" class="form-control" required>
                                    @foreach (\App\Models\Promotion::discountTypes() as $typeKey => $typeLabel)
                                        <option value="{{ $typeKey }}" @selected($currentType === $typeKey)>{{ $typeLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 form-group" id="percentDiscountGroup" @if($isFixedType) style="display: none;" @endif>
                                <label for="phan_tram_giam">Mức giảm (%) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input id="phan_tram_giam" type="number" name="phan_tram_giam" class="form-control" min="0.01" max="100" step="0.01" value="{{ $isFixedType ? '' : old('phan_tram_giam', ($promotion->phan_tram_giam && (float) $promotion->phan_tram_giam > 0) ? $promotion->phan_tram_giam : '') }}" @disabled($isFixedType) @required(! $isFixedType)>
                                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                                </div>
                                <small class="form-text text-muted">Nhập tỷ lệ giảm từ 0.01 đến 100%.</small>
                            </div>

                            <div class="col-md-6 form-group" id="fixedDiscountGroup" @if(! $isFixedType) style="display: none;" @endif>
                                <label for="so_tien_giam">Số tiền giảm cố định (đ) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input id="so_tien_giam" type="number" name="so_tien_giam" class="form-control" min="1" step="1" value="{{ ! $isFixedType ? '' : old('so_tien_giam', ($promotion->so_tien_giam && (int) $promotion->so_tien_giam > 0) ? $promotion->so_tien_giam : '') }}" @disabled(! $isFixedType) @required($isFixedType)>
                                    <div class="input-group-append"><span class="input-group-text">đ</span></div>
                                </div>
                                <small class="form-text text-muted">Giảm trực tiếp số tiền cố định trên mỗi sản phẩm (không vượt quá giá bán).</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="mb-0">Sản phẩm áp dụng <span class="text-danger">*</span></label>
                                <div class="d-flex align-items-center" style="gap: 8px;">
                                    <span class="badge badge-info" id="selectedProductCount">Đã chọn: {{ count($selectedIds) }}</span>
                                    <button type="button" class="btn btn-xs btn-outline-primary" id="selectAllProducts">Chọn tất cả</button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary" id="clearAllProducts">Bỏ chọn</button>
                                </div>
                            </div>
                            <input type="search" id="productFilterInput" class="form-control form-control-sm mb-2" placeholder="Tìm nhanh theo tên hoặc mã sản phẩm...">
                            <div class="border rounded p-2" style="max-height: 280px; overflow-y: auto;">
                                @forelse ($products as $product)
                                    @php
                                        $checked = in_array((int) $product->id, $selectedIds, true);
                                    @endphp
                                    <div class="custom-control custom-checkbox py-1 border-bottom product-picker-row" data-search="{{ mb_strtolower($product->ten_san_pham.' '.$product->ma_san_pham) }}">
                                        <input type="checkbox" class="custom-control-input product-picker-checkbox" id="product_{{ $product->id }}" name="san_pham_ids[]" value="{{ $product->id }}" @checked($checked)>
                                        <label class="custom-control-label d-flex justify-content-between align-items-center w-100" for="product_{{ $product->id }}" style="cursor: pointer;">
                                            <span>
                                                <strong>{{ $product->ten_san_pham }}</strong>
                                                <small class="text-muted">({{ $product->ma_san_pham }})</small>
                                                @if (($product->variants_count ?? 0) > 0)
                                                    <span class="badge badge-light border ml-1">{{ $product->variants_count }} biến thể</span>
                                                @endif
                                                @if (! $product->trang_thai)
                                                    <span class="badge badge-secondary ml-1">Đang ẩn</span>
                                                @endif
                                            </span>
                                            <span class="text-muted small">{{ number_format((float) $product->gia_san_pham, 0, ',', '.') }} đ</span>
                                        </label>
                                    </div>
                                @empty
                                    <div class="text-muted text-center py-3">Chưa có sản phẩm nào.</div>
                                @endforelse
                            </div>
                            <small class="form-text text-muted">Chọn một hoặc nhiều sản phẩm áp dụng. Giá khuyến mãi sẽ áp dụng cho sản phẩm và các biến thể của sản phẩm đó.</small>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="ngay_bat_dau">Bắt đầu <span class="text-danger">*</span></label>
                                <input id="ngay_bat_dau" type="datetime-local" name="ngay_bat_dau" class="form-control" required value="{{ old('ngay_bat_dau', $promotion->ngay_bat_dau?->format('Y-m-d\TH:i')) }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="ngay_ket_thuc">Kết thúc <span class="text-danger">*</span></label>
                                <input id="ngay_ket_thuc" type="datetime-local" name="ngay_ket_thuc" class="form-control" required value="{{ old('ngay_ket_thuc', $promotion->ngay_ket_thuc?->format('Y-m-d\TH:i')) }}">
                            </div>
                        </div>
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="trang_thai" value="0">
                            <input id="trang_thai" type="checkbox" name="trang_thai" value="1" class="custom-control-input" @checked(old('trang_thai', $promotion->trang_thai ?? true))>
                            <label class="custom-control-label" for="trang_thai">Bật chương trình</label>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between">
                        <a href="{{ route('admin.promotions.index') }}" class="btn btn-default">Hủy</a>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Lưu chương trình</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        function initPromotionForm() {
            const typeSelect = document.getElementById('loai_giam');
            if (!typeSelect) return;
            const percentGroup = document.getElementById('percentDiscountGroup');
            const percentInput = document.getElementById('phan_tram_giam');
            const fixedGroup = document.getElementById('fixedDiscountGroup');
            const fixedInput = document.getElementById('so_tien_giam');

            function syncDiscountType() {
                const isFixed = typeSelect.value === '{{ \App\Models\Promotion::TYPE_FIXED }}';
                if (isFixed) {
                    percentGroup.style.display = 'none';
                    percentInput.disabled = true;
                    percentInput.required = false;
                    percentInput.value = '';

                    fixedGroup.style.display = '';
                    fixedInput.disabled = false;
                    fixedInput.required = true;
                } else {
                    fixedGroup.style.display = 'none';
                    fixedInput.disabled = true;
                    fixedInput.required = false;
                    fixedInput.value = '';

                    percentGroup.style.display = '';
                    percentInput.disabled = false;
                    percentInput.required = true;
                }
            }

            typeSelect.addEventListener('change', syncDiscountType);
            syncDiscountType();

            const filterInput = document.getElementById('productFilterInput');
            const rows = document.querySelectorAll('.product-picker-row');
            const checkboxes = document.querySelectorAll('.product-picker-checkbox');
            const countBadge = document.getElementById('selectedProductCount');

            function updateSelectedCount() {
                const count = document.querySelectorAll('.product-picker-checkbox:checked').length;
                countBadge.textContent = 'Đã chọn: ' + count;
            }

            filterInput?.addEventListener('input', function() {
                const q = this.value.trim().toLowerCase();
                rows.forEach(function(row) {
                    const text = row.getAttribute('data-search') || '';
                    row.style.display = q === '' || text.includes(q) ? '' : 'none';
                });
            });

            checkboxes.forEach(function(cb) {
                cb.addEventListener('change', updateSelectedCount);
            });

            document.getElementById('selectAllProducts')?.addEventListener('click', function() {
                rows.forEach(function(row) {
                    if (row.style.display !== 'none') {
                        const cb = row.querySelector('.product-picker-checkbox');
                        if (cb) cb.checked = true;
                    }
                });
                updateSelectedCount();
            });

            document.getElementById('clearAllProducts')?.addEventListener('click', function() {
                checkboxes.forEach(function(cb) { cb.checked = false; });
                updateSelectedCount();
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initPromotionForm);
        } else {
            initPromotionForm();
        }
    </script>
@endsection
