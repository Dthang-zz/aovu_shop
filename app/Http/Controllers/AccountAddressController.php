<?php

namespace App\Http\Controllers;

use App\Models\DiaChi;
use App\Services\AddressBookService;
use App\Services\GhnShippingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class AccountAddressController extends Controller
{
    public function index(AddressBookService $addressBook, GhnShippingService $ghnShipping): View
    {
        $accountId = (int) auth()->id();
        $addresses = $addressBook->listForAccount($accountId);

        return view('account.addresses.index', [
            'account' => auth()->user(),
            'addresses' => $addresses,
            'ghnConfigured' => $ghnShipping->isConfigured(),
            'ghnProvinces' => $ghnShipping->getProvincesNew(),
        ]);
    }

    public function store(Request $request, AddressBookService $addressBook): JsonResponse|RedirectResponse
    {
        $validated = $this->validateAddress($request);
        $validated['is_default'] = $request->boolean('is_default') || $request->boolean('mac_dinh');

        $address = $addressBook->createAddress((int) auth()->id(), $validated);
        Session::forget('checkout_shipping_address');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã thêm địa chỉ giao hàng mới.',
                'address' => $this->serializeAddress($address),
            ], 201);
        }

        return redirect()
            ->route('account.addresses.index')
            ->with('success', 'Đã thêm địa chỉ giao hàng mới.');
    }

    public function update(Request $request, DiaChi $address, AddressBookService $addressBook): JsonResponse|RedirectResponse
    {
        abort_unless((int) $address->tai_khoan_id === (int) auth()->id(), 403);

        $validated = $this->validateAddress($request);
        if ($request->hasAny(['is_default', 'mac_dinh'])) {
            $validated['is_default'] = $request->boolean('is_default') || $request->boolean('mac_dinh');
        }

        $updated = $addressBook->updateAddress((int) auth()->id(), $address, $validated);
        Session::forget('checkout_shipping_address');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã cập nhật địa chỉ giao hàng.',
                'address' => $this->serializeAddress($updated),
            ]);
        }

        return redirect()
            ->route('account.addresses.index')
            ->with('success', 'Đã cập nhật địa chỉ giao hàng.');
    }

    public function destroy(Request $request, DiaChi $address, AddressBookService $addressBook): JsonResponse|RedirectResponse
    {
        abort_unless((int) $address->tai_khoan_id === (int) auth()->id(), 403);

        $addressBook->deleteAddress((int) auth()->id(), $address);
        Session::forget('checkout_shipping_address');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã xóa địa chỉ khỏi sổ địa chỉ.',
            ]);
        }

        return redirect()
            ->route('account.addresses.index')
            ->with('success', 'Đã xóa địa chỉ khỏi sổ địa chỉ.');
    }

    public function setDefault(Request $request, DiaChi $address, AddressBookService $addressBook): JsonResponse|RedirectResponse
    {
        abort_unless((int) $address->tai_khoan_id === (int) auth()->id(), 403);

        $updated = $addressBook->setDefault((int) auth()->id(), $address);
        Session::forget('checkout_shipping_address');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã đặt làm địa chỉ giao hàng mặc định.',
                'address' => $this->serializeAddress($updated),
            ]);
        }

        return redirect()
            ->route('account.addresses.index')
            ->with('success', 'Đã đặt làm địa chỉ giao hàng mặc định.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAddress(Request $request): array
    {
        return $request->validate([
            'ten_nguoi_nhan' => ['required', 'string', 'max:100'],
            'sdt_nguoi_nhan' => ['required', 'string', 'max:15', 'regex:/^(0|\+84)[0-9]{8,10}$/'],
            'dia_chi_chi_tiet' => ['required', 'string', 'max:255'],
            'tinh_thanh' => ['nullable', 'string', 'max:100'],
            'quan_huyen' => ['nullable', 'string', 'max:100'],
            'phuong_xa' => ['nullable', 'string', 'max:100'],
            'to_province_id' => [(app(GhnShippingService::class)->isConfigured() && app(GhnShippingService::class)->getProvincesNew() !== []) ? 'required' : 'nullable', 'integer', 'min:1'],
            'to_ward_id_v2' => [(app(GhnShippingService::class)->isConfigured() && app(GhnShippingService::class)->getProvincesNew() !== []) ? 'required' : 'nullable', 'integer', 'min:1'],
            'to_district_id' => ['nullable', 'integer', 'min:1'],
            'to_ward_code' => ['nullable', 'string', 'max:30'],
            'is_default' => ['nullable', 'boolean'],
            'mac_dinh' => ['nullable', 'boolean'],
        ], [
            'ten_nguoi_nhan.required' => 'Vui lòng nhập họ tên người nhận.',
            'ten_nguoi_nhan.max' => 'Tên người nhận không vượt quá 100 ký tự.',
            'sdt_nguoi_nhan.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'sdt_nguoi_nhan.max' => 'Số điện thoại không vượt quá 15 ký tự.',
            'sdt_nguoi_nhan.regex' => 'Số điện thoại không đúng định dạng Việt Nam (bắt đầu bằng 0 hoặc +84, gồm 9-11 chữ số).',
            'dia_chi_chi_tiet.required' => 'Vui lòng nhập địa chỉ chi tiết.',
            'dia_chi_chi_tiet.max' => 'Địa chỉ chi tiết không vượt quá 255 ký tự.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeAddress(DiaChi $address): array
    {
        return [
            'id' => $address->id,
            'ten_nguoi_nhan' => $address->ten_nguoi_nhan,
            'sdt_nguoi_nhan' => $address->sdt_nguoi_nhan,
            'dia_chi_chi_tiet' => $address->dia_chi_chi_tiet,
            'dia_chi_day_du' => $address->dia_chi_day_du,
            'tinh_thanh' => $address->tinh_thanh,
            'quan_huyen' => $address->quan_huyen,
            'phuong_xa' => $address->phuong_xa,
            'to_province_id' => $address->to_province_id,
            'to_district_id' => $address->to_district_id,
            'to_ward_code' => $address->to_ward_code,
            'to_ward_id_v2' => $address->to_ward_id_v2,
            'is_default' => $address->isDefaultAddress(),
        ];
    }
}
