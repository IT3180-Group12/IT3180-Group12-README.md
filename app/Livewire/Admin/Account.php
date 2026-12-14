<?php

namespace App\Livewire\Admin;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Trang tài khoản của admin: sửa tên hiển thị và đổi mật khẩu.
 */
#[Layout('layouts.admin')]
class Account extends Component
{
    use PasswordValidationRules;

    /** Số lần nhập sai mật khẩu hiện tại cho phép trong 1 phút */
    public const MAX_PASSWORD_ATTEMPTS = 5;

    public string $name = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?string $profileStatus = null;

    public ?string $passwordStatus = null;

    public function mount(): void
    {
        Gate::authorize('admin');

        $this->name = $this->admin()->name;
    }

    public function updateProfile(): void
    {
        Gate::authorize('admin');

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
        ], [
            'name.required' => __('Please enter your name.'),
            'name.min' => __('Name must be between 2 and 100 characters.'),
            'name.max' => __('Name must be between 2 and 100 characters.'),
        ]);

        $this->admin()->update(['name' => $validated['name']]);

        $this->profileStatus = __('Profile updated.');
    }

    public function updatePassword(): void
    {
        Gate::authorize('admin');

        $admin = $this->admin();
        $throttleKey = 'admin-password:'.$admin->id;

        // Chặn đoán mật khẩu hiện tại bằng cách thử liên tục
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_PASSWORD_ATTEMPTS)) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw ValidationException::withMessages([
                'current_password' => __('Too many attempts. Please try again in :seconds seconds.', [
                    'seconds' => RateLimiter::availableIn($throttleKey),
                ]),
            ]);
        }

        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ], [
                // Thông báo lỗi riêng, dịch được (repo chưa có lang/vi/validation.php)
                'current_password.required' => __('Please enter your current password.'),
                'current_password.current_password' => __('The current password is incorrect.'),
                'password.required' => __('Please enter a new password.'),
                'password.confirmed' => __('The new password confirmation does not match.'),
            ]);
        } catch (ValidationException $exception) {
            // Chỉ tính là "đoán mật khẩu" khi sai mật khẩu hiện tại; mật khẩu mới yếu hay nhập lại không khớp thì không tính
            if ($exception->validator->errors()->has('current_password')) {
                RateLimiter::hit($throttleKey, 60); // tự hết hạn sau 60 giây
            } // tính 1 lần thử sai, tự hết hạn sau 60 giây
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $exception;
        }

        RateLimiter::clear($throttleKey);

        // Cast 'hashed' trong model User tự băm mật khẩu; đổi remember_token để vô hiệu cookie "Ghi nhớ đăng nhập" cũ
        $admin->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        $this->logoutOtherSessions($admin);

        $this->reset('current_password', 'password', 'password_confirmation');
        $this->passwordStatus = __('Password changed. You have been signed out on other devices.');
    }

    public function render(): View
    {
        Gate::authorize('admin');

        return view('livewire.admin.account', [
            'admin' => $this->admin(),
        ])->title(__('My account'));
    }

    private function admin(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    // Xóa các phiên đăng nhập khác của admin (session lưu trong bảng sessions), giữ phiên hiện tại
    private function logoutOtherSessions(User $admin): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table((string) config('session.table', 'sessions'))
            ->where('user_id', $admin->id)
            ->where('id', '!=', session()->getId())
            ->delete();
    }
}
