<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ContactController extends Controller
{
    /**
     * Danh sách chủ đề liên hệ.
     *
     * @return array<string, string>
     */
    public static function subjects(): array
    {
        return [
            'tu-van-san-pham' => 'Tư vấn sản phẩm & chọn size',
            'ho-tro-don-hang' => 'Hỗ trợ đơn hàng & vận chuyển',
            'doi-tra-bao-hanh' => 'Chính sách đổi trả & bảo hành',
            'hop-tac-gop-y' => 'Hợp tác & góp ý dịch vụ',
        ];
    }

    /**
     * Hiển thị trang liên hệ AOVU Shop.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('client.contact', [
            'subjects' => self::subjects(),
            'prefill' => [
                'full_name' => $user ? (string) ($user->ho_ten ?? '') : '',
                'email' => $user ? (string) ($user->email ?? '') : '',
                'phone' => $user ? (string) ($user->so_dien_thoai ?? '') : '',
            ],
        ]);
    }

    /**
     * Lưu yêu cầu liên hệ từ khách hàng.
     */
    public function store(Request $request): RedirectResponse
    {
        $subjects = self::subjects();

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'subject' => ['required', 'string', Rule::in(array_keys($subjects))],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'full_name.required' => 'Vui lòng nhập họ và tên của bạn.',
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'subject.required' => 'Vui lòng chọn chủ đề liên hệ.',
            'subject.in' => 'Chủ đề liên hệ không hợp lệ.',
            'message.required' => 'Vui lòng nhập nội dung cần hỗ trợ.',
            'message.min' => 'Nội dung liên hệ cần ít nhất 10 ký tự.',
        ]);

        if (Schema::hasTable('contact_messages')) {
            ContactMessage::query()->create([
                'tai_khoan_id' => Auth::id(),
                'full_name' => trim($validated['full_name']),
                'email' => trim($validated['email']),
                'phone' => isset($validated['phone']) && trim($validated['phone']) !== ''
                    ? trim($validated['phone'])
                    : null,
                'subject' => $subjects[$validated['subject']],
                'message' => trim($validated['message']),
                'status' => 'pending',
            ]);
        }

        return redirect()
            ->route('contact')
            ->with('success', 'Cảm ơn bạn đã liên hệ AOVU Shop! Đội ngũ CSKH đã ghi nhận yêu cầu và sẽ phản hồi qua email hoặc số điện thoại sớm nhất.');
    }
}
