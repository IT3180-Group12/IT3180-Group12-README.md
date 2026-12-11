<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\BookCover;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $orders = $user->orders()
            ->with(['items.book'])
            ->latest('id')
            ->get()
            ->map(function (Order $order): array {
                $statusLabel = match ($order->status) {
                    Order::STATUS_PENDING => 'Pending',
                    Order::STATUS_CONFIRMED => 'Confirmed',
                    Order::STATUS_SHIPPING => 'Shipping',
                    Order::STATUS_COMPLETED => 'Completed',
                    default => 'Cancelled',
                };

                $paymentStatusLabel = $order->isBankQr()
                    ? match ($order->payment_status) {
                        'paid' => 'Paid',
                        'unpaid' => 'Unpaid',
                        default => $order->paymentStatusLabel(),
                    }
                : null;

                return [
                    'id' => $order->id,
                    'code' => $order->code,
                    'status_key' => $order->status,
                    'status_label' => $statusLabel,
                    'payment_status_label' => $paymentStatusLabel,
                    'total' => $order->total,
                    'detail_url' => route('orders.show', $order->code),
                    'items' => $order->items->map(function (OrderItem $item): array {
                        $book = $item->book;
                        $coverType = match ($item->cover_type) {
                            'paperback', 'soft' => 'Paperback',
                            'hardcover', 'hard' => 'Hardcover',
                            default => BookCover::labelForType($item->cover_type),
                        };

                        return [
                            'title' => $item->book_title,
                            'publisher' => $book->publisher ?? '',
                            'cover_type' => $coverType,
                            'price' => $item->unit_price,
                            'qty' => $item->quantity,
                            'url' => $book ? route('books.show', $book->slug) : route('books.index'),
                            'cover_url' => $book ? $book->coverUrl() : asset('images/book-placeholder.svg'),
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();

        $profile = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? '',
            'avatar_url' => $user->avatarUrl(),
        ];

        $addresses = $user->addresses()
            ->orderByDesc('is_default')
            ->latest('id')
            ->get()
            ->map(function (Address $address): array {
                $parts = array_filter([
                    $address->street,
                    $address->ward,
                    $address->district,
                    $address->province,
                ]);

                return [
                    'id' => $address->id,
                    'name' => $address->recipient_name,
                    'phone' => $address->phone,
                    'line' => implode(', ', $parts),
                    'default' => (bool) $address->is_default,
                ];
            })
            ->values()
            ->all();

        return view('dashboard', [
            'orders' => $orders,
            'profile' => $profile,
            'addresses' => $addresses,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:15'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $avatarPath !== false ? $avatarPath : null;
        }

        if ($user->email !== $validated['email']) {
            $user->email_verified_at = null;
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        $user->save();

        return back()
            ->with('dashboard_tab', 'ho-so')
            ->with('status', __('Profile information updated.'));
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:15'],
            'province' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'ward' => ['required', 'string', 'max:100'],
            'street' => ['required', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($user, $validated): void {
            $hasAny = $user->addresses()->exists();
            $makeDefault = ! $hasAny || (bool) ($validated['is_default'] ?? false);

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create([
                'recipient_name' => $validated['recipient_name'],
                'phone' => $validated['phone'],
                'province' => $validated['province'],
                'district' => $validated['district'] ?? null,
                'ward' => $validated['ward'],
                'street' => $validated['street'],
                'is_default' => $makeDefault,
            ]);
        });

        return back()
            ->with('dashboard_tab', 'so-dia-chi')
            ->with('status', __('New address added.'));
    }

    public function setDefaultAddress(Request $request, Address $address): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_if($address->user_id !== $user->id, 403);

        DB::transaction(function () use ($user, $address): void {
            $user->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return back()
            ->with('dashboard_tab', 'so-dia-chi')
            ->with('status', __('Default address updated.'));
    }

    public function destroyAddress(Request $request, Address $address): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_if($address->user_id !== $user->id, 403);

        DB::transaction(function () use ($user, $address): void {
            $wasDefault = (bool) $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $next = $user->addresses()->latest('id')->first();
                if ($next) {
                    $next->update(['is_default' => true]);
                }
            }
        });

        return back()
            ->with('dashboard_tab', 'so-dia-chi')
            ->with('status', __('Address deleted.'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        return back()
            ->with('dashboard_tab', 'bao-mat')
            ->with('status', __('Password changed successfully.'));
    }

    public function showOrder(Request $request, Order $order): View
    {
        abort_if($order->user_id !== $request->user()->id, 403);

        $order->load(['items.book']);

        return view('orders.show', [
            'order' => $order,
        ]);
    }

    public function destroyAccount(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->validateWithBag('accountDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $hasActiveOrders = $user->orders()
            ->whereIn('status', [
                Order::STATUS_PENDING,
                Order::STATUS_CONFIRMED,
                Order::STATUS_SHIPPING,
            ])
            ->exists();

        if ($hasActiveOrders) {
            return back()
                ->with('dashboard_tab', 'bao-mat')
                ->withErrors(['password' => __('Cannot delete your account while you still have active or shipping orders.')], 'accountDeletion');
        }

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
