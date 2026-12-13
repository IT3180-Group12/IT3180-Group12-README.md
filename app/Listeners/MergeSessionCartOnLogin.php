<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\CartService;
use Illuminate\Auth\Events\Login;

/**
 * Tự động gộp giỏ hàng từ phiên khách vãng lai vào tài khoản khi đăng nhập hoặc đăng ký thành công.
 */
class MergeSessionCartOnLogin
{
    public function __construct(private readonly CartService $cartService) {}

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User || $event->user->isAdmin()) {
            return;
        }

        $this->cartService->mergeSessionCartToUser($event->user);
    }
}
