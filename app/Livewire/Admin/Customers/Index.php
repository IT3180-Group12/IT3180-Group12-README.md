<?php

namespace App\Livewire\Admin\Customers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Customer management')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $filter = 'all'; // all | ordered | none

    public ?int $selectedCustomerId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function openCustomer(int $customerId): void
    {
        $exists = User::query()
            ->where('role', '!=', 'admin')
            ->whereKey($customerId)
            ->exists();

        $this->selectedCustomerId = $exists ? $customerId : null;
    }

    public function closeCustomer(): void
    {
        $this->selectedCustomerId = null;
    }

    public function render(): View
    {
        $customerBase = User::query()->where('role', '!=', 'admin');

        $stats = [
            'total' => (clone $customerBase)->count(),
            'with_orders' => (clone $customerBase)->has('orders')->count(),
            'new_this_month' => (clone $customerBase)
                ->whereBetween('created_at', [
                    Carbon::now('Asia/Ho_Chi_Minh')->startOfMonth()->utc(),
                    Carbon::now('Asia/Ho_Chi_Minh')->endOfMonth()->utc(),
                ])
                ->count(),
        ];

        $search = trim($this->search);

        $customers = User::query()
            ->select(['id', 'name', 'email', 'phone', 'created_at'])
            ->where('role', '!=', 'admin')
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
            ->when($this->filter === 'ordered', fn ($query) => $query->has('orders'))
            ->when($this->filter === 'none', fn ($query) => $query->doesntHave('orders'))
            ->latest('created_at')
            ->paginate(15);

        $selectedCustomer = null;
        $recentOrders = collect();

        if ($this->selectedCustomerId !== null) {
            $selectedCustomer = User::query()
                ->select(['id', 'name', 'email', 'phone', 'created_at'])
                ->where('role', '!=', 'admin')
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
        ]);
    }
}
