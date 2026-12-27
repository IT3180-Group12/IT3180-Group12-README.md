<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Revenue extends Component
{
    private const TZ = 'Asia/Ho_Chi_Minh';

    #[Url]
    public string $mode = 'daily';

    #[Url]
    public string $selectedDate = '';

    #[Url]
    public string $selectedMonth = '';

    #[Url]
    public string $fromDate = '';

    #[Url]
    public string $toDate = '';

    #[Url]
    public string $sortDir = 'desc';

    public function mount(): void
    {
        Gate::authorize('admin');

        $now = CarbonImmutable::now(self::TZ);
        $this->selectedMonth = $this->validMonth($this->selectedMonth) ?? $now->format('Y-m');
        $this->selectedDate = $this->validDate($this->selectedDate) ?? '';
        $this->fromDate = $this->validDate($this->fromDate) ?? $now->startOfMonth()->toDateString();
        $this->toDate = $this->validDate($this->toDate) ?? $now->toDateString();
        $this->mode = in_array($this->mode, ['daily', 'month', 'monthly', 'range'], true) ? $this->mode : 'daily';
        $this->sortDir = in_array($this->sortDir, ['asc', 'desc'], true) ? $this->sortDir : 'desc';
    }

    public function setMode(string $mode): void
    {
        Gate::authorize('admin');

        if (! in_array($mode, ['daily', 'month', 'monthly', 'range'], true)) {
            return;
        }

        $this->mode = $mode;
        $this->sortDir = match ($mode) {
            'month' => 'asc',
            'daily' => 'desc',
            default => $this->sortDir,
        };
    }

    public function viewMonth(string $month): void
    {
        Gate::authorize('admin');

        $valid = $this->validMonth($month);
        if ($valid === null) {
            return;
        }

        $this->selectedMonth = $valid;
        $this->mode = 'month';
        $this->sortDir = 'asc';
    }

    public function updatedSelectedMonth(): void
    {
        Gate::authorize('admin');

        $valid = $this->validMonth($this->selectedMonth);
        if ($valid === null) {
            $this->selectedMonth = CarbonImmutable::now(self::TZ)->format('Y-m');

            return;
        }

        $this->selectedMonth = $valid;
        $this->mode = 'month';
        $this->sortDir = 'asc';
    }

    public function updatedSelectedDate(): void
    {
        Gate::authorize('admin');

        $this->selectedDate = $this->validDate($this->selectedDate) ?? '';
        $this->mode = 'daily';
    }

    public function render(): View
    {
        Gate::authorize('admin');

        $completedQuery = Order::query()->where('status', Order::STATUS_COMPLETED);

        $dailyRows = collect();
        $monthlyRows = collect();
        $periodRevenue = 0;
        $periodOrders = 0;
        $peakLabel = '-';
        $peakRevenue = 0;
        $rangeStart = null;
        $rangeEnd = null;

        if ($this->mode === 'month') {
            $month = $this->validMonth($this->selectedMonth) ?? CarbonImmutable::now(self::TZ)->format('Y-m');
            $start = CarbonImmutable::createFromFormat('!Y-m', $month, self::TZ)->startOfMonth();
            $end = $start->endOfMonth();
            $rangeStart = $start;
            $rangeEnd = $end;

            $rowsByDay = $this->aggregateByDay($completedQuery, $start, $end);
            $days = [];

            for ($d = $start; $d->lte($end); $d = $d->addDay()) {
                $key = $d->toDateString();
                $stat = $rowsByDay->get($key, ['revenue' => 0, 'orders' => 0]);
                $days[] = [
                    'date' => $key,
                    'label' => $d->format('d/m/Y'),
                    'revenue' => (int) $stat['revenue'],
                    'orders' => (int) $stat['orders'],
                ];
            }

            if ($this->sortDir === 'desc') {
                $days = array_reverse($days);
            }

            $dailyRows = collect($days);
            $periodRevenue = (int) $dailyRows->sum('revenue');
            $periodOrders = (int) $dailyRows->sum('orders');
            $peak = $dailyRows->sortByDesc('revenue')->first();
            if ($peak && $peak['revenue'] > 0) {
                $peakLabel = $peak['label'];
                $peakRevenue = (int) $peak['revenue'];
            }
        } elseif ($this->mode === 'monthly') {
            $rangeEnd = CarbonImmutable::now(self::TZ)->endOfDay();
            $rangeStart = $rangeEnd->startOfMonth()->subMonths(11);
            $completedQuery->whereBetween('updated_at', [$rangeStart, $rangeEnd]);
            $monthlyRows = $this->aggregateByMonth($completedQuery, $this->sortDir === 'asc' ? 'asc' : 'desc');
            $periodRevenue = (int) $monthlyRows->sum('revenue');
            $periodOrders = (int) $monthlyRows->sum('orders');
            $peak = $monthlyRows->sortByDesc('revenue')->first();
            if ($peak && $peak['revenue'] > 0) {
                $peakLabel = $peak['label'];
                $peakRevenue = (int) $peak['revenue'];
            }
        } elseif ($this->mode === 'range') {
            $start = CarbonImmutable::parse(
                $this->validDate($this->fromDate) ?? CarbonImmutable::now(self::TZ)->startOfMonth()->toDateString(),
                self::TZ
            )->startOfDay();
            $end = CarbonImmutable::parse(
                $this->validDate($this->toDate) ?? CarbonImmutable::now(self::TZ)->toDateString(),
                self::TZ
            )->endOfDay();

            if ($start->gt($end)) {
                [$start, $end] = [$end->startOfDay(), $start->endOfDay()];
            }

            $rangeStart = $start;
            $rangeEnd = $end;

            $rowsByDay = $this->aggregateByDay($completedQuery, $start, $end);
            $dailyRows = $rowsByDay->map(fn (array $stat, string $key): array => [
                'date' => $key,
                'label' => CarbonImmutable::parse($key, self::TZ)->format('d/m/Y'),
                'revenue' => (int) $stat['revenue'],
                'orders' => (int) $stat['orders'],
            ])->values();

            $dailyRows = $this->sortDir === 'desc'
                ? $dailyRows->sortByDesc('date')->values()
                : $dailyRows->sortBy('date')->values();

            $periodRevenue = (int) $dailyRows->sum('revenue');
            $periodOrders = (int) $dailyRows->sum('orders');
            $peak = $dailyRows->sortByDesc('revenue')->first();
            if ($peak && $peak['revenue'] > 0) {
                $peakLabel = $peak['label'];
                $peakRevenue = (int) $peak['revenue'];
            }
        } else {
            $query = clone $completedQuery;
            $validDay = $this->validDate($this->selectedDate);

            if ($validDay === null) {
                $rangeEnd = CarbonImmutable::now(self::TZ)->endOfDay();
                $rangeStart = $rangeEnd->subDays(29)->startOfDay();
                $query->whereBetween('updated_at', [$rangeStart, $rangeEnd]);
            } else {
                $rangeStart = CarbonImmutable::parse($validDay, self::TZ)->startOfDay();
                $rangeEnd = CarbonImmutable::parse($validDay, self::TZ)->endOfDay();
                // BR-12: config('app.timezone') là Asia/Ho_Chi_Minh nên DB lưu sẵn giờ VN;
                // đơn Hoàn thành là trạng thái cuối nên updated_at phản ánh thời điểm hoàn thành.
                $query->whereBetween('updated_at', [$rangeStart->toDateTimeString(), $rangeEnd->toDateTimeString()]);
            }

            $dailyRows = $this->groupOrdersByDay($query, 'desc');
            $periodRevenue = (int) $dailyRows->sum('revenue');
            $periodOrders = (int) $dailyRows->sum('orders');
            $peak = $dailyRows->sortByDesc('revenue')->first();
            if ($peak && $peak['revenue'] > 0) {
                $peakLabel = $peak['label'];
                $peakRevenue = (int) $peak['revenue'];
            }
        }

        $avgOrderValue = $periodOrders > 0 ? (int) round($periodRevenue / $periodOrders) : 0;
        $topBooks = $this->topSellingBooks($rangeStart, $rangeEnd);

        return view('livewire.admin.revenue', [
            'dailyRows' => $dailyRows,
            'monthlyRows' => $monthlyRows,
            'periodRevenue' => $periodRevenue,
            'periodOrders' => $periodOrders,
            'avgOrderValue' => $avgOrderValue,
            'peakLabel' => $peakLabel,
            'peakRevenue' => $peakRevenue,
            'topBooks' => $topBooks,
        ])->title(__('Revenue'));
    }

    /**
     * @return Collection<int, array{rank: int, title: string, qty: int, revenue: int}>
     */
    private function topSellingBooks(?CarbonImmutable $start, ?CarbonImmutable $end): Collection
    {
        $query = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('books', 'books.id', '=', 'order_items.book_id')
            // BR-12: sách bán chạy tính trên mọi đơn không ở trạng thái "Đã hủy"
            ->where('orders.status', '!=', Order::STATUS_CANCELLED);

        if ($start !== null && $end !== null) {
            $query->whereBetween('orders.created_at', [$start->toDateTimeString(), $end->toDateTimeString()]);
        }

        /** @var Collection<int, object{book_title: ?string, qty_sold: int|string, revenue: int|string}> $rows */
        $rows = $query
            ->selectRaw('COALESCE(books.title, MAX(order_items.book_title)) as book_title, COALESCE(SUM(order_items.quantity), 0) as qty_sold, COALESCE(SUM(order_items.quantity * order_items.unit_price), 0) as revenue')
            ->groupBy('order_items.book_id', 'books.title')
            ->orderByDesc('qty_sold')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        return $rows->values()->map(fn (object $row, int $index): array => [
            'rank' => $index + 1,
            'title' => (string) ($row->book_title ?? __('Unknown book')),
            'qty' => (int) $row->qty_sold,
            'revenue' => (int) $row->revenue,
        ]);
    }

    /**
     * @param  Builder<Order>  $baseQuery
     * @return Collection<string, array{revenue: int, orders: int}>
     */
    private function aggregateByDay(Builder $baseQuery, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        // BR-12: config('app.timezone') là Asia/Ho_Chi_Minh nên lọc trực tiếp trên updated_at
        $query = (clone $baseQuery)
            ->whereBetween('updated_at', [$start->startOfDay()->toDateTimeString(), $end->endOfDay()->toDateTimeString()]);

        $rows = $this->groupOrdersByDay($query, 'asc');
        $result = collect();

        foreach ($rows as $row) {
            $result->put($row['date'], [
                'revenue' => $row['revenue'],
                'orders' => $row['orders'],
            ]);
        }

        return $result;
    }

    /**
     * @param  Builder<Order>  $query
     * @return Collection<int, array{date: string, label: string, revenue: int, orders: int}>
     */
    private function groupOrdersByDay(Builder $query, string $dir): Collection
    {
        $driver = DB::connection(DB::getDefaultConnection())->getDriverName();

        $dayExpr = match ($driver) {
            'sqlite' => "strftime('%Y-%m-%d', updated_at)",
            default => 'DATE(updated_at)',
        };

        /** @var Collection<int, object{day_key: string, revenue: int|string, orders_count: int|string}> $rows */
        $rows = $query
            ->toBase()
            ->selectRaw("{$dayExpr} as day_key, COALESCE(SUM(subtotal), 0) as revenue, COUNT(*) as orders_count")
            ->groupBy('day_key')
            ->orderBy('day_key', $dir === 'asc' ? 'asc' : 'desc')
            ->get();

        return $rows->map(fn (object $row): array => [
            'date' => (string) $row->day_key,
            'label' => CarbonImmutable::parse((string) $row->day_key, self::TZ)->format('d/m/Y'),
            'revenue' => (int) $row->revenue,
            'orders' => (int) $row->orders_count,
        ]);
    }

    /**
     * @param  Builder<Order>  $baseQuery
     * @return Collection<int, array{month: string, label: string, revenue: int, orders: int}>
     */
    private function aggregateByMonth(Builder $baseQuery, string $dir): Collection
    {
        $query = clone $baseQuery;
        $driver = DB::connection(DB::getDefaultConnection())->getDriverName();

        $monthExpr = match ($driver) {
            'sqlite' => "strftime('%Y-%m', updated_at)",
            default => "DATE_FORMAT(updated_at, '%Y-%m')",
        };

        /** @var Collection<int, object{month_key: string, revenue: int|string, orders_count: int|string}> $rows */
        $rows = $query
            ->toBase()
            ->selectRaw("{$monthExpr} as month_key, COALESCE(SUM(subtotal), 0) as revenue, COUNT(*) as orders_count")
            ->groupBy('month_key')
            ->orderBy('month_key', $dir === 'asc' ? 'asc' : 'desc')
            ->get();

        return $rows->map(fn (object $row): array => [
            'month' => (string) $row->month_key,
            'label' => CarbonImmutable::createFromFormat('!Y-m', (string) $row->month_key, self::TZ)->format('m/Y'),
            'revenue' => (int) $row->revenue,
            'orders' => (int) $row->orders_count,
        ]);
    }

    private function validDate(string $value): ?string
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $dt = CarbonImmutable::createFromFormat('Y-m-d', $value, self::TZ);

            return $dt->format('Y-m-d') === $value ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function validMonth(string $value): ?string
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $dt = CarbonImmutable::createFromFormat('!Y-m', $value, self::TZ);

            return $dt->format('Y-m') === $value ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
