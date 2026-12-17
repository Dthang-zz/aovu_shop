<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PromotionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Promotion::query()
            ->with('products:id,ten_san_pham');

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where('ten_chuong_trinh', 'like', "%{$term}%");
        }

        $now = now();
        match ($request->query('status')) {
            'running' => $query->where('trang_thai', true)
                ->where('ngay_bat_dau', '<=', $now)
                ->where('ngay_ket_thuc', '>=', $now),
            'upcoming' => $query->where('trang_thai', true)
                ->where('ngay_bat_dau', '>', $now),
            'ended' => $query->where('trang_thai', true)
                ->where('ngay_ket_thuc', '<', $now),
            'inactive' => $query->where('trang_thai', false),
            default => null,
        };

        return view('admin.promotions.index', [
            'promotions' => $query
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function show(Promotion $promotion): View
    {
        return view('admin.promotions.show', [
            'promotion' => $promotion,
            'products' => $promotion->products()
                ->select('san_phams.id', 'san_phams.ma_san_pham', 'san_phams.ten_san_pham', 'san_phams.gia_san_pham', 'san_phams.trang_thai')
                ->orderBy('san_phams.ten_san_pham')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.promotions.form', [
            'promotion' => new Promotion([
                'trang_thai' => true,
                'loai_giam' => Promotion::TYPE_PERCENT,
            ]),
            'products' => $this->selectableProducts(),
            'selectedProductIds' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        DB::transaction(function () use ($data): void {
            $promotion = Promotion::create($data['promotion']);
            $promotion->products()->sync($data['san_pham_ids']);
        });

        return redirect()
            ->route('admin.promotions.index')
            ->with('success', 'Đã tạo chương trình khuyến mãi.');
    }

    public function edit(Promotion $promotion): View
    {
        $promotion->load('products:id');

        return view('admin.promotions.form', [
            'promotion' => $promotion,
            'products' => $this->selectableProducts(),
            'selectedProductIds' => $promotion->products->modelKeys(),
        ]);
    }

    public function update(Request $request, Promotion $promotion): RedirectResponse
    {
        $data = $this->validatedData($request);

        DB::transaction(function () use ($data, $promotion): void {
            $promotion->update($data['promotion']);
            $promotion->products()->sync($data['san_pham_ids']);
        });

        return redirect()
            ->route('admin.promotions.index')
            ->with('success', 'Đã cập nhật chương trình khuyến mãi.');
    }

    public function destroy(Promotion $promotion): RedirectResponse
    {
        $promotion->delete();

        return redirect()
            ->route('admin.promotions.index')
            ->with('success', 'Đã xóa chương trình khuyến mãi.');
    }

    private function selectableProducts()
    {
        return Product::query()
            ->withCount(['variants' => fn ($query) => $query->where('status', 'active')])
            ->orderBy('ten_san_pham')
            ->get(['id', 'ten_san_pham', 'ma_san_pham', 'gia_san_pham', 'trang_thai']);
    }

    /**
     * @return array{promotion: array<string, mixed>, san_pham_ids: array<int, int>}
     */
    private function validatedData(Request $request): array
    {
        $discountType = (string) ($request->input('loai_giam') ?: Promotion::TYPE_PERCENT);
        $isFixed = $discountType === Promotion::TYPE_FIXED;

        $rules = [
            'ten_chuong_trinh' => ['required', 'string', 'max:255'],
            'loai_giam' => ['nullable', 'string', Rule::in([Promotion::TYPE_PERCENT, Promotion::TYPE_FIXED])],
            'phan_tram_giam' => $isFixed
                ? ['nullable', 'numeric', 'max:0']
                : ['required', 'numeric', 'gt:0', 'lte:100'],
            'so_tien_giam' => $isFixed
                ? ['required', 'numeric', 'gt:0']
                : ['nullable', 'numeric', 'max:0'],
            'san_pham_ids' => ['required', 'array', 'min:1'],
            'san_pham_ids.*' => ['required', 'integer', 'distinct', 'exists:san_phams,id'],
            'ngay_bat_dau' => ['required', 'date'],
            'ngay_ket_thuc' => ['required', 'date', 'after:ngay_bat_dau'],
            'trang_thai' => ['required', 'boolean'],
        ];

        $data = $request->validate($rules, [
            'ten_chuong_trinh.required' => 'Vui lòng nhập tên chương trình.',
            'loai_giam.in' => 'Hình thức giảm giá không hợp lệ.',
            'phan_tram_giam.required' => 'Vui lòng nhập phần trăm giảm.',
            'phan_tram_giam.gt' => 'Phần trăm giảm phải lớn hơn 0.',
            'phan_tram_giam.lte' => 'Phần trăm giảm không được vượt quá 100%.',
            'phan_tram_giam.max' => 'Không được nhập phần trăm giảm khi chọn giảm số tiền cố định.',
            'so_tien_giam.required' => 'Vui lòng nhập số tiền giảm cố định.',
            'so_tien_giam.gt' => 'Số tiền giảm cố định phải lớn hơn 0.',
            'so_tien_giam.max' => 'Không được nhập số tiền cố định khi chọn giảm theo phần trăm.',
            'san_pham_ids.required' => 'Vui lòng chọn ít nhất một sản phẩm.',
            'san_pham_ids.min' => 'Vui lòng chọn ít nhất một sản phẩm.',
            'san_pham_ids.*.exists' => 'Một sản phẩm đã chọn không tồn tại.',
            'ngay_bat_dau.required' => 'Vui lòng chọn thời gian bắt đầu.',
            'ngay_ket_thuc.after' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
        ]);

        $productIds = array_values(array_unique(array_map('intval', $data['san_pham_ids'])));
        if (Product::query()->whereIn('id', $productIds)->count() !== count($productIds)) {
            throw ValidationException::withMessages([
                'san_pham_ids' => 'Danh sách sản phẩm áp dụng không hợp lệ.',
            ]);
        }

        return [
            'promotion' => [
                'ten_chuong_trinh' => trim($data['ten_chuong_trinh']),
                'loai_giam' => $discountType,
                'phan_tram_giam' => $isFixed ? 0 : $data['phan_tram_giam'],
                'so_tien_giam' => $isFixed ? (int) round((float) $data['so_tien_giam']) : 0,
                'ngay_bat_dau' => $data['ngay_bat_dau'],
                'ngay_ket_thuc' => $data['ngay_ket_thuc'],
                'trang_thai' => (bool) $data['trang_thai'],
            ],
            'san_pham_ids' => $productIds,
        ];
    }
}
