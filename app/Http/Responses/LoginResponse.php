<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chuyển hướng sau khi đăng nhập thành công.
 *
 * - Khách hàng: quay lại trang đang dở (url.intended, ví dụ /checkout), không có thì về trang chủ.
 * - Admin: vào thẳng trang quản trị, chỉ giữ url.intended nếu đó là một trang trong /admin
 *   (tránh đi vòng qua trang khách hàng rồi mới bị ConfineAdminToPanel đẩy về /admin).
 */
class LoginResponse implements LoginResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false]);
        }

        $user = $request->user();

        if ($user instanceof User && $user->isAdmin()) {
            $intended = $request->session()->pull('url.intended');

            return redirect()->to(
                is_string($intended) && $this->isAdminPath($intended)
                    ? $intended
                    : route('admin.dashboard')
            );
        }

        return redirect()->intended(Fortify::redirects('login'));
    }

    private function isAdminPath(string $url): bool
    {
        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        return $path === '/admin' || str_starts_with($path, '/admin/');
    }
}
