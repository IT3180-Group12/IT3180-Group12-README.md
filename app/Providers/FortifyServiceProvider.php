<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Responses\LoginResponse;
use App\Models\Book;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Đăng nhập xong: khách hàng về trang chủ (hoặc trang đang dở), admin vào thẳng /admin
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configurePasswordConfirmation();
        $this->configureWishlistPendingRedirect();
    }

    /**
     * Automatically add a book to the user's wishlist after logging in
     * from a guest wishlist click.
     */
    private function configureWishlistPendingRedirect(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            $pendingBookId = session()->pull('wishlist.pending_book_id');

            // Không có sách chờ thêm, hoặc người đăng nhập là admin → bỏ qua
            if (! $pendingBookId || ($event->user instanceof User && $event->user->isAdmin())) {
                return;
            }

            $bookExists = Book::query()
                ->visibleToCustomers()
                ->whereKey($pendingBookId)
                ->exists();

            if (! $bookExists) {
                return;
            }

            WishlistItem::query()->firstOrCreate([
                'user_id' => $event->user->getAuthIdentifier(),
                'book_id' => $pendingBookId,
            ]);
        });
    }

    /**
     * Require a recent password confirmation for Livewire requests from pages that require one.
     */
    private function configurePasswordConfirmation(): void
    {
        Livewire::addPersistentMiddleware([
            RequirePassword::class,
        ]);
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('livewire.auth.login'));
        Fortify::confirmPasswordView(fn () => view('livewire.auth.confirm-password'));
        Fortify::registerView(fn () => view('livewire.auth.register'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
        // BR-13: sai 5 lần (theo email + IP) thì khóa 5 phút, báo ngay trên form đăng nhập
        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinutes(5, 5)
                ->by($throttleKey)
                ->response(function (Request $request, array $headers) {
                    $seconds = (int) ($headers['Retry-After'] ?? 300);
                    $minutes = max(1, (int) ceil($seconds / 60));

                    return back()
                        ->withInput($request->only(Fortify::username(), 'remember'))
                        ->withErrors([
                            Fortify::username() => trans_choice(
                                'Too many failed login attempts. Please try again in :count minute.|Too many failed login attempts. Please try again in :count minutes.',
                                $minutes,
                            ),
                        ]);
                });
        });

    }
}
