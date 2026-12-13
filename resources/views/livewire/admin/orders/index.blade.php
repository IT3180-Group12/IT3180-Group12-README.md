<div>
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-ink">{{ __('Orders') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __('Track, confirm and update the status of customer orders.') }}</p>
    </div>

    <x-admin.feedback :message="$feedback" :type="$feedbackType" />

    {{-- Tab trạng thái: wire:click đổi $status → Livewire tải lại danh sách, không reload trang --}}
    @php
        // ['all' => 'Tất cả', 'pending' => 'Chờ xác nhận', ...]
        $tabs = ['all' => __('All')];
        foreach (\App\Livewire\Admin\Orders\Index::STATUSES as $statusValue) {
            $tabs[$statusValue] = \App\Models\Order::labelForStatus($statusValue);
        }
    @endphp
    <div class="mb-4 flex flex-wrap gap-2" role="tablist" aria-label="{{ __('Filter by status') }}">
        @foreach ($tabs as $value => $label)
            @php
                $count = $value === 'all' ? (int) $statusCounts->sum() : (int) ($statusCounts[$value] ?? 0);
                $isActive = $status === $value;
            @endphp
            <button type="button" role="tab" aria-selected="{{ $isActive ? 'true' : 'false' }}"
                    wire:click="$set('status', '{{ $value }}')"
                    @class([
                        'cursor-pointer rounded-lg border px-3 py-1.5 text-xs font-medium transition',
                        'border-brand bg-brand text-on-brand' => $isActive,
                        'border-line bg-paper text-ink-muted hover:text-ink' => ! $isActive,
                    ])>
                {{ $label }} <span class="ml-1 opacity-75">({{ $count }})</span>
            </button>
        @endforeach
    </div>

    {{-- Tìm kiếm + lọc ngày --}}
    <div class="mb-6 grid gap-3 rounded-xl border border-line bg-surface p-4 sm:grid-cols-[1fr_auto_auto_auto] sm:items-end">
        <div>
            <label for="orders-search" class="mb-1 block text-xs font-medium text-ink-muted">{{ __('Search') }}</label>
            {{-- wire:model.live.debounce.400ms: gửi lên server sau khi ngừng gõ 0,4 giây --}}
            <input id="orders-search" type="search" wire:model.live.debounce.400ms="search"
                   placeholder="{{ __('Search order code, customer...') }}"
                   class="w-full rounded-lg border border-line bg-paper px-3 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-navy focus:outline-none">
        </div>
        <div>
            <label for="orders-from" class="mb-1 block text-xs font-medium text-ink-muted">{{ __('From date') }}</label>
            <input id="orders-from" type="date" wire:model.live="from"
                   class="rounded-lg border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none">
        </div>
        <div>
            <label for="orders-to" class="mb-1 block text-xs font-medium text-ink-muted">{{ __('To date') }}</label>
            <input id="orders-to" type="date" wire:model.live="to"
                   class="rounded-lg border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none">
        </div>
        <button type="button" wire:click="clearFilters"
                class="cursor-pointer rounded-lg border border-line bg-paper px-3 py-2 text-sm font-medium text-ink-muted hover:text-ink">
            {{ __('Clear filters') }}
        </button>
    </div>

    {{-- Bảng đơn hàng --}}
    <div class="overflow-hidden rounded-xl border border-line bg-surface" wire:loading.class="opacity-60">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-left text-sm">
                <thead class="bg-paper text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3">{{ __('Order Code') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Customer') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('Items') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('Total (incl. shipping)') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Payment') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Status') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Update Status') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Created At') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($orders as $order)
                        {{-- wire:key: giúp Livewire nhận đúng dòng khi danh sách thay đổi --}}
                        <tr wire:key="order-{{ $order->id }}" class="align-top hover:bg-paper">
                            <td class="whitespace-nowrap px-4 py-3">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-navy hover:underline">
                                    {{ $order->code }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-ink">{{ $order->recipient_name }}</p>
                                <p class="text-xs text-ink-muted">{{ $order->phone }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-ink-muted">{{ (int) $order->items_sum_quantity }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-ink">
                                {{ number_format($order->total, 0, ',', '.') }} đ
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <p class="text-ink">{{ $order->isBankQr() ? __('Bank QR') : __('COD') }}</p>
                                <p @class(['text-success' => $order->isPaid(), 'text-ink-muted' => ! $order->isPaid()])>
                                    {{ $order->paymentStatusLabel() }}
                                </p>
                            </td>
                            <td class="px-4 py-3"><x-admin.order-status-badge :order="$order" /></td>
                            <td class="px-4 py-3">
                                <x-admin.order-status-actions :order="$order" :next="$orderStatusService->nextStatuses($order)" />
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">{{ $order->created_at?->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No matching orders found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $orders->links() }}
    </div>
</div>