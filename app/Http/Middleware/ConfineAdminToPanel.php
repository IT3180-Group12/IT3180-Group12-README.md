<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin chỉ dùng trang quản trị: mọi trang/thao tác dành cho khách hàng đều bị chặn.
 */
class ConfineAdminToPanel
{
    /**
     * Tên các route admin vẫn được dùng ngoài /admin (dấu * = khớp mọi phần phía sau).
     *
     * @var list<string>
     */
    public const ALLOWED_ROUTES = [
        'admin.*',           // các trang quản trị
        'logout',            // đăng xuất
        'locale.switch',     // đổi ngôn ngữ VI/EN
        '*livewire*',       // endpoint nội bộ của Livewire (v3: livewire.update, v4 có tiền tố khác) — trang admin cũng dùng Livewire)
        'password.confirm*', // xác nhận lại mật khẩu (Fortify)
        'verification.*',    // xác thực email (Fortify)
        'storage.*',         // phục vụ file trong storage
    ];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Không phải admin, hoặc route nằm trong danh sách cho phép -> đi tiếp bình thường
        if (! $user instanceof User || ! $user->isAdmin() || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        // Thao tác ghi dữ liệu (POST/PATCH/DELETE) → chặn hẳn bằng 403
        abort_unless($request->isMethodSafe(), 403);

        // Mở trang (GET) → đưa về trang quản trị
        return redirect()->route('admin.dashboard');
    }
}
