<?php

namespace App\Livewire\Admin\Customers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Index extends Component
{
    use WithPagination;

    /** @var list<string> */
    public const FILTERS = ['all', 'ordered', 'none'];

    #[Url]
    public string $search = '';

    #[Url]
    public string $filter = 'all'; // all | ordered | none

    public ?int $selectedCustomerId = null;

    public function mount(): void
    {
        Gate::authorize('admin');

        $this->filter = $this->normalizeFilter($this->filter);
    }

    public function updatedSearch(): void
    {
        Gate::authorize('admin');

        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        Gate::authorize('admin');

        $this->filter = $this->normalizeFilter($this->filter);
        $this->resetPage();
    }

    public function openCustomer(int $customerId): void
    {
        Gate::authorize('admin');

        $exists = User::query()
            ->where('role', 'customer')
            ->whereKey($customerId)
            ->exists();

        $this->selectedCustomerId = $exists ? $customerId : null;
    }

    public function closeCustomer(): void
    {
        Gate::authorize('admin');

        $this->selectedCustomerId = null;
    }

    public function render(): View
    {
        Gate::authorize('admin');

        $filter = $this->normalizeFilter($this->filter);
        $customerBase = User::query()->where('role', 'customer');

        $stats = [
            'total' => (clone $customerBase)->count(),
            'with_orders' => (clone $customerBase)->has('orders')->count(),
            // config('app.timezone') = Asia/Ho_Chi_Minh: created_at lưu theo giờ VN, không quy đổi về UTC
            'new_this_month' => (clone $customerBase)
                ->whereBetween('created_at', [
                    now()->startOfMonth(),
                    now()->endOfMonth(),
                ])
                ->count(),
        ];

        $search = trim($this->search);

        $customers = User::query()
            ->select(['id', 'name', 'email', 'phone', 'created_at'])
            ->where('role', 'customer')
            ->withCount('orders')
            ->withSum([
                'orders as total_spent' => fn ($query) => $query->where('status', '!=', Order::STATUS_CANCELLED),
            ], 'total')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->when($filter === 'ordered', fn ($query) => $query->has('orders'))
            ->when($filter === 'none', fn ($query) => $query->doesntHave('orders'))
            ->latest('created_at')
            ->paginate(15);

        $selectedCustomer = null;
        $recentOrders = collect();

        if ($this->selectedCustomerId !== null) {
            $selectedCustomer = User::query()
                ->select(['id', 'name', 'email', 'phone', 'created_at'])
                ->where('role', 'customer')
                ->withCount('orders')
                ->withSum([
                    'orders as total_spent' => fn ($query) => $query->where('status', '!=', Order::STATUS_CANCELLED),
                ], 'total')
                ->find($this->selectedCustomerId);

            if ($selectedCustomer !== null) {
                $recentOrders = Order::query()
                    ->select(['id', 'code', 'user_id', 'status', 'payment_status', 'total', 'created_at'])
                    ->where('user_id', $selectedCustomer->id)
                    ->latest('created_at')
                    ->take(10)
                    ->get();
            } else {
                $this->selectedCustomerId = null;
            }
        }

        return view('livewire.admin.customers.index', [
            'stats' => $stats,
            'customers' => $customers,
            'selectedCustomer' => $selectedCustomer,
            'recentOrders' => $recentOrders,
        ])->title(__('Customer management'));
    }

    private function normalizeFilter(string $filter): string
    {
        return in_array($filter, self::FILTERS, true) ? $filter : 'all';
    }
}
