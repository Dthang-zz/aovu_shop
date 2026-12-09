{{-- Yêu cầu đổi / trả hàng: form gửi yêu cầu hoặc card theo dõi tiến trình --}}
@if ($returnRequests->isNotEmpty() || $canRequestReturn)
    <section class="detail-panel" aria-labelledby="order-return-heading">
        <h2 id="order-return-heading" class="detail-panel-title">
            <i class="fas fa-exchange-alt text-muted"></i>
            <span>Đổi / trả hàng</span>
        </h2>

        @foreach ($returnRequests as $returnRequest)
            @php
                $evidenceUrls = collect(\App\Models\Review::parseImagePaths($returnRequest->hinh_anh))
                    ->map(fn (string $path): string => \Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])
                        ? $path
                        : \Illuminate\Support\Facades\Storage::disk('public')->url($path));
            @endphp
            <div class="border rounded p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                    <strong>{{ $returnRequest->typeLabel() }} · #DT-{{ str_pad((string) $returnRequest->id, 6, '0', STR_PAD_LEFT) }}</strong>
                    <span class="badge badge-{{ $returnRequest->statusBadge() }} px-2 py-1">{{ $returnRequest->statusLabel() }}</span>
                </div>
                <div class="small text-muted mb-1">
                    Gửi lúc {{ $returnRequest->ngay_tao?->format('d/m/Y H:i') }} · Số lượng: {{ $returnRequest->so_luong }}
                </div>
                <p class="mb-2 text-break">{{ $returnRequest->ly_do }}</p>

                @if ($evidenceUrls->isNotEmpty())
                    <div class="d-flex flex-wrap mb-2" style="gap: 8px;">
                        @foreach ($evidenceUrls as $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener">
                                <img src="{{ $url }}" alt="Ảnh minh chứng" class="rounded border" style="width: 72px; height: 72px; object-fit: cover;">
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($returnRequest->phan_hoi)
                    <div class="bg-light border rounded p-2 small mb-2">
                        <strong class="text-primary">Phản hồi từ AOVU Shop:</strong> {{ $returnRequest->phan_hoi }}
                    </div>
                @endif

                <ul class="timeline-list mt-3">
                    @foreach ($returnRequest->history->sortByDesc(fn ($h) => $h->created_at?->timestamp . str_pad((string) $h->id, 10, '0', STR_PAD_LEFT)) as $historyItem)
                        <li class="timeline-item">
                            <span class="timeline-dot"></span>
                            <div class="font-weight-bold small">{{ \App\Models\ReturnRequest::statuses()[$historyItem->to_status] ?? 'Cập nhật' }}</div>
                            <div class="text-muted small">{{ $historyItem->actor_name }} · {{ $historyItem->created_at?->format('d/m/Y H:i') }}</div>
                            @if ($historyItem->note)
                                <div class="small text-break">{{ $historyItem->note }}</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        @if ($canRequestReturn)
            <button class="btn btn-outline-dark btn-sm font-weight-bold" type="button" data-toggle="collapse"
                data-target="#returnRequestForm" aria-expanded="{{ $errors->any() && old('loai_yeu_cau') ? 'true' : 'false' }}" aria-controls="returnRequestForm">
                <i class="fas fa-undo mr-1"></i>Yêu cầu đổi / trả hàng
            </button>

            <div class="collapse {{ $errors->any() && old('loai_yeu_cau') ? 'show' : '' }} mt-3" id="returnRequestForm">
                <form action="{{ route('account.orders.return-requests.store', $order->id) }}" method="POST" enctype="multipart/form-data" class="review-box mt-0">
                    @csrf
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="rr-type" class="small font-weight-bold">Loại yêu cầu</label>
                            <select id="rr-type" name="loai_yeu_cau" class="form-control form-control-sm" required>
                                <option value="{{ \App\Models\ReturnRequest::TYPE_EXCHANGE }}" @selected((int) old('loai_yeu_cau', \App\Models\ReturnRequest::TYPE_EXCHANGE) === \App\Models\ReturnRequest::TYPE_EXCHANGE)>Đổi hàng</option>
                                <option value="{{ \App\Models\ReturnRequest::TYPE_RETURN }}" @selected((int) old('loai_yeu_cau') === \App\Models\ReturnRequest::TYPE_RETURN)>Trả hàng hoàn tiền</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="rr-reason" class="small font-weight-bold">Lý do</label>
                            <select id="rr-reason" name="ly_do_loai" class="form-control form-control-sm" required>
                                @foreach (\App\Services\CustomerOrderService::RETURN_REASONS as $key => $label)
                                    <option value="{{ $key }}" @selected(old('ly_do_loai') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-9">
                            <label for="rr-item" class="small font-weight-bold">Sản phẩm</label>
                            <select id="rr-item" name="chi_tiet_don_hang_id" class="form-control form-control-sm" required>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}" @selected((int) old('chi_tiet_don_hang_id') === (int) $item->id)>
                                        {{ $item->display_name }}@if ($item->variant_label !== '') ({{ $item->variant_label }})@endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="rr-qty" class="small font-weight-bold">Số lượng</label>
                            <input id="rr-qty" type="number" name="so_luong" min="1" value="{{ old('so_luong', 1) }}" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="rr-desc" class="small font-weight-bold">Mô tả chi tiết</label>
                        <textarea id="rr-desc" name="mo_ta" rows="3" maxlength="2000" class="form-control form-control-sm" required
                            placeholder="Mô tả vấn đề bạn gặp phải với sản phẩm...">{{ old('mo_ta') }}</textarea>
                    </div>
                    <div class="form-group">
                        <label for="rr-images" class="small font-weight-bold">Ảnh minh chứng (tùy chọn, tối đa 3 ảnh jpg/png/webp, 2MB mỗi ảnh)</label>
                        <input type="file" id="rr-images" name="images[]" class="form-control-file small js-review-images"
                            accept="image/jpeg,image/png,image/webp" multiple data-preview="#rr-preview">
                        <div id="rr-preview" class="d-flex flex-wrap mt-2" style="gap: 8px;"></div>
                    </div>
                    <div class="text-right">
                        <button type="submit" class="btn btn-dark btn-sm font-weight-bold px-3">Gửi yêu cầu</button>
                    </div>
                </form>
            </div>
        @endif
    </section>
@endif
