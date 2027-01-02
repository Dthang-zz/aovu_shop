<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ChucVu;
use App\Models\DonHang;
use App\Models\TaiKhoan;
use App\Services\CartService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function loginForm()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.login');
    }

    public function registerForm()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.register');
    }

    private function redirectByRole(TaiKhoan $account)
    {
        return $account->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('shop.products.index');
    }

    public function profile()
    {
        $account = auth()->user()->load('chucVu');
        $orders = DB::table('don_hangs')
            ->where('tai_khoan_id', $account->id)
            ->orderByDesc('ngay_dat')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $orderStats = [
            'total' => DB::table('don_hangs')->where('tai_khoan_id', $account->id)->count(),
            'pending' => DB::table('don_hangs')->where('tai_khoan_id', $account->id)->where('trang_thai', DonHang::STATUS_PENDING)->count(),
            'shipping' => DB::table('don_hangs')->where('tai_khoan_id', $account->id)->whereIn('trang_thai', [DonHang::STATUS_CONFIRMED, DonHang::STATUS_SHIPPING])->count(),
            'completed' => DB::table('don_hangs')->where('tai_khoan_id', $account->id)->where('trang_thai', DonHang::STATUS_COMPLETED)->count(),
        ];

        return view('auth.profile', compact('account', 'orders', 'orderStats'));
    }

    public function updateProfile(Request $request)
    {
        $account = auth()->user();
        $data = $request->validate([
            'ho_ten' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', Rule::unique('tai_khoans', 'email')->ignore($account->getKey())],
            'so_dien_thoai' => ['nullable', 'string', 'max:15'],
            'ngay_sinh' => ['nullable', 'date', 'before:today'],
            'gioi_tinh' => ['nullable', Rule::in(['0', '1', '2'])],
            'size_thuong_mac' => ['nullable', 'string', 'max:20'],
            'phong_cach' => ['nullable', 'string', 'max:100'],
            'chieu_cao' => ['nullable', 'integer', 'min:80', 'max:250'],
            'can_nang' => ['nullable', 'integer', 'min:20', 'max:300'],
            'anh_dai_dien' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'anh_dai_dien.image' => 'Ảnh đại diện phải là tệp hình ảnh hợp lệ.',
            'anh_dai_dien.max' => 'Ảnh đại diện không được vượt quá 2MB.',
        ]);

        $avatar = $request->file('anh_dai_dien');
        unset($data['anh_dai_dien']);

        if ($avatar) {
            if ($account->anh_dai_dien && ! Str::startsWith($account->anh_dai_dien, ['http://', 'https://'])) {
                Storage::disk('public')->delete($account->anh_dai_dien);
            }
            $data['anh_dai_dien'] = $avatar->store('avatars', 'public');
        }

        $account->update($data);

        return redirect()->route('account.profile')->with('success', 'Thông tin tài khoản đã được cập nhật.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'password_current' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $account = auth()->user();
        if (! Hash::check($data['password_current'], $account->mat_khau)) {
            throw ValidationException::withMessages(['password_current' => 'Mật khẩu hiện tại không đúng.']);
        }
        $account->update(['mat_khau' => $data['password']]);

        return redirect()->route('account.profile')->with('success', 'Đã đổi mật khẩu.');
    }

    public function login(Request $request, CartService $cartService)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $email = Str::lower(trim($credentials['email']));
        $account = TaiKhoan::whereRaw('LOWER(email) = ?', [$email])->first();

        if (
            ! $account || ! $account->trang_thai
            || ! Auth::attempt(['email' => $account->email, 'password' => $credentials['password']], $request->boolean('remember'))
        ) {
            throw ValidationException::withMessages([
                'email' => 'Email hoặc mật khẩu không chính xác, hoặc tài khoản đã bị khóa.',
            ]);
        }

        $request->session()->regenerate();
        $account = Auth::user()->load('chucVu');
        $cartService->mergeSessionToAccount((int) $account->getKey());
        $this->syncGuestWishlistAndVouchers($request, (int) $account->id);

        return $this->redirectByRole($account);
    }

    public function register(Request $request, CartService $cartService)
    {
        $data = $request->validate([
            'ho_ten' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', 'unique:tai_khoans,email'],
            'so_dien_thoai' => ['nullable', 'string', 'max:15'],
            'ngay_sinh' => ['nullable', 'date', 'before:today'],
            'gioi_tinh' => ['nullable', Rule::in(['0', '1', '2'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms' => ['accepted'],
        ], [
            'email.unique' => 'Email này đã được đăng ký.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
            'terms.accepted' => 'Bạn cần đồng ý với điều khoản để đăng ký.',
        ]);
        $customerRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng'], ['mo_ta' => 'Tài khoản khách hàng cửa hàng']);
        $account = TaiKhoan::create([
            'ho_ten' => trim($data['ho_ten']),
            'email' => Str::lower(trim($data['email'])),
            'so_dien_thoai' => $data['so_dien_thoai'] ?? null,
            'ngay_sinh' => $data['ngay_sinh'] ?? null,
            'gioi_tinh' => $data['gioi_tinh'] ?? null,
            'mat_khau' => $data['password'],
            'chuc_vu_id' => $customerRole->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);
        Auth::login($account);
        $request->session()->regenerate();
        $cartService->mergeSessionToAccount((int) $account->getKey());
        $this->syncGuestWishlistAndVouchers($request, (int) $account->id);

        try {
            $account->sendEmailVerificationNotification();
        } catch (\Throwable) {
            // Không làm gián đoạn đăng ký nếu SMTP chưa cấu hình.
        }

        return redirect()->route('shop.products.index')
            ->with('success', 'Đăng ký thành công. Vui lòng kiểm tra email để xác thực tài khoản!');
    }

    public function forgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', 'Đã gửi liên kết đặt lại mật khẩu tới email của bạn.')
            : back()->withErrors(['email' => 'Không tìm thấy tài khoản với địa chỉ email này hoặc không thể gửi email.']);
    }

    public function resetPasswordForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (TaiKhoan $user, string $password): void {
                $user->forceFill([
                    'mat_khau' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Đặt lại mật khẩu thành công. Bạn có thể đăng nhập ngay.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.']);
    }

    public function verificationNotice(Request $request)
    {
        return $request->user()->hasVerifiedEmail()
            ? $this->redirectByRole($request->user())
            : view('auth.verify-email');
    }

    public function verifyEmail(EmailVerificationRequest $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->markEmailAsVerified();
            event(new Verified($request->user()));
        }

        return $this->redirectByRole($request->user())
            ->with('success', 'Xác thực địa chỉ email thành công!');
    }

    public function resendVerification(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return $this->redirectByRole($request->user());
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Đã gửi lại liên kết xác thực email.');
    }

    /**
     * Đồng bộ sản phẩm yêu thích và mã giảm giá đã lưu trong session khách sang tài khoản.
     */
    private function syncGuestWishlistAndVouchers(Request $request, int $accountId): void
    {
        $guestWishlistIds = array_values(array_unique(array_filter(
            array_map('intval', (array) $request->session()->pull('storefront_wishlist', [])),
            fn (int $id): bool => $id > 0
        )));

        if ($guestWishlistIds !== [] && Schema::hasTable('yeu_thichs') && Schema::hasTable('san_phams')) {
            $validProductIds = DB::table('san_phams')
                ->whereIn('id', $guestWishlistIds)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $existingIds = DB::table('yeu_thichs')
                ->where('tai_khoan_id', $accountId)
                ->pluck('san_pham_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            foreach (array_diff($validProductIds, $existingIds) as $productId) {
                DB::table('yeu_thichs')->insert([
                    'tai_khoan_id' => $accountId,
                    'san_pham_id' => $productId,
                    'ngay_them' => now(),
                ]);
            }
        }

        $savedCodes = collect((array) $request->session()->get('saved_voucher_codes', []))
            ->map(fn ($code): string => Str::upper(trim((string) $code)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($savedCodes !== [] && Schema::hasTable('tai_khoan_vouchers') && Schema::hasTable('vouchers')) {
            $voucherIds = DB::table('vouchers')
                ->whereIn('ma_voucher', $savedCodes)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $existingVoucherIds = DB::table('tai_khoan_vouchers')
                ->where('tai_khoan_id', $accountId)
                ->pluck('voucher_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            foreach (array_diff($voucherIds, $existingVoucherIds) as $voucherId) {
                DB::table('tai_khoan_vouchers')->insert([
                    'tai_khoan_id' => $accountId,
                    'voucher_id' => $voucherId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('shop.products.index')->with('success', 'Bạn đã đăng xuất.');
    }
}
