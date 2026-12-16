<div>
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-ink">{{ __('Inventory management') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">
            {{ __('Monitor stock levels, restock cover variants and review recent stock movements.') }}
        </p>
    </div>

    <x-admin.feedback :message="$feedback" :type="$feedbackType" />

    {{-- Ngưỡng cảnh báo "Sắp hết hàng" (BR-17): áp dụng cho toàn cửa hàng --}}
    <section class="mb-6 rounded-xl border border-line bg-surface p-5" aria-labelledby="low-stock-threshold-heading">
        <h2 id="low-stock-threshold-heading" class="font-semibold text-ink">{{ __('Low-stock warning threshold') }}</h2>
        <p id="low-stock-threshold-help" class="mt-1 text-sm text-ink-muted">
            {{ __('Cover variants with 1 to :count copies left are marked "Low stock" on the store, cart and admin pages.', ['count' => $lowStockThreshold]) }}
        </p>

        <form wire:submit="saveThreshold" class="mt-4 flex flex-wrap items-end gap-3">
            <div>
                <label for="low-stock-threshold" class="mb-1 block text-xs font-medium text-ink-muted">{{ __('Threshold (copies)') }}</label>
                <input
                    id="low-stock-threshold"
                    type="number"
                    min="1"
                    max="{{ \App\Livewire\Admin\Inventory\Index::MAX_LOW_STOCK_THRESHOLD }}"
                    step="1"
                    inputmode="numeric"
                    wire:model="threshold"
                    aria-describedby="low-stock-threshold-help"
                    class="w-32 rounded-lg border border-ink-muted/40 bg-paper px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none"
                >
            </div>
            {{-- Mỗi màn hình một nút đỏ đô: khi modal nhập kho mở thì nút này chuyển thành nút phụ --}}
            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="saveThreshold"
                @class([
                    'cursor-pointer rounded-lg px-4 py-2 text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-50',
                    'bg-brand text-on-brand hover:bg-brand-hover' => ! $showImportModal,
                    'border border-line bg-paper text-ink hover:bg-surface' => $showImportModal,
                ])
            >
                {{ __('Save threshold') }}
            </button>
        </form>

        @error('threshold')
            <p class="mt-2 text-xs text-danger" role="alert">{{ $message }}</p>
        @enderror
    </section>

    {{-- Tóm tắt: bấm ô nào thì lọc nhanh theo ô đó --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <button type="button" wire:click="setFilter('low_stock')"
                class="cursor-pointer rounded-xl border border-line bg-surface p-5 text-left transition hover:border-warning">
            <p class="text-sm font-medium text-ink-muted">{{ __('Low-stock cover variants') }}</p>
            <p class="mt-2 text-2xl font-bold text-warning">{{ number_format($lowStockCount, 0, ',', '.') }}</p>
        </button>
        <button type="button" wire:click="setFilter('out_of_stock')"
                class="cursor-pointer rounded-xl border border-line bg-surface p-5 text-left transition hover:border-danger">
            <p class="text-sm font-medium text-ink-muted">{{ __('Out-of-stock cover variants') }}</p>
            <p class="mt-2 text-2xl font-bold text-danger">{{ number_format($outOfStockCount, 0, ',', '.') }}</p>
        </button>
    </div>

    {{-- Danh sách loại bìa cần theo dõi --}}
    <section class="mb-6 overflow-hidden rounded-xl border border-line bg-surface" aria-labelledby="inventory-list-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
            <h2 id="inventory-list-heading" class="font-semibold text-ink">{{ __('Cover variants to restock') }}</h2>

            @php
                $filterLabels = [
                    'attention' => __('Needs restocking'),
                    'low_stock' => __('Low stock'),
                    'out_of_stock' => __('Out of stock'),
                ];
            @endphp
            <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Filter by inventory status') }}">
                @foreach ($filterLabels as $value => $label)
                    <button type="button" wire:click="setFilter('{{ $value }}')"
                            aria-pressed="{{ $filter === $value ? 'true' : 'false' }}"
                            @class([
                                'cursor-pointer rounded-lg border px-3 py-1.5 text-xs font-medium transition',
                                'border-navy bg-navy-soft text-navy' => $filter === $value,
                                'border-line bg-paper text-ink-muted hover:text-ink' => $filter !== $value,
                            ])>
                        {{ $label }} <span class="ml-1 opacity-75">({{ $filterCounts[$value] }})</span>
                    </button>
                @endforeach
            </div>
        </div>

        @if ($covers->isEmpty())
            <p class="px-5 py-8 text-center text-sm text-ink-muted">{{ __('No cover variants match this filter.') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-line text-left text-xs font-medium uppercase tracking-wide text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3">{{ __('Book') }}</th>
                            <th scope="col" class="px-3 py-3">{{ __('Cover type') }}</th>
                            <th scope="col" class="px-3 py-3 text-right">{{ __('Unit price') }}</th>
                            <th scope="col" class="px-3 py-3 text-center">{{ __('Stock') }}</th>
                            <th scope="col" class="px-5 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($covers as $cover)
                            <tr wire:key="inventory-cover-{{ $cover->id }}">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-ink">{{ $cover->book?->title }}</p>
                                    @if ($cover->book && ! $cover->book->is_active)
                                        <span class="mt-1 inline-block rounded border border-line px-1.5 py-0.5 text-xs text-ink-muted">{{ __('Hidden') }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-ink-muted">{{ $cover->coverLabel() }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right text-navy">{{ number_format($cover->price, 0, ',', '.') }} đ</td>
                                <td class="whitespace-nowrap px-3 py-3 text-center">
                                    {{-- Trạng thái luôn có chữ, không chỉ dựa vào màu --}}
                                    @if ($cover->isOutOfStock())
                                        <span class="rounded-full border border-danger/30 px-2 py-0.5 text-xs font-semibold text-danger">{{ __('Out of stock') }}</span>
                                    @else
                                        <span class="rounded-full border border-warning/30 px-2 py-0.5 text-xs font-semibold text-warning">{{ __('Low stock (:count)', ['count' => $cover->stock]) }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <button type="button" wire:click="openImport({{ $cover->id }})"
                                            class="cursor-pointer rounded-lg border border-line bg-paper px-3 py-1.5 text-xs font-medium text-ink transition hover:bg-surface">
                                        {{ __('Import stock') }}
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-line px-5 py-3">
                {{ $covers->links() }}
            </div>
        @endif
    </section>

    {{-- Lịch sử biến động kho gần nhất để Admin theo dõi tập trung --}}
    <section class="overflow-hidden rounded-xl border border-line bg-surface" aria-labelledby="stock-movements-heading">
        <div class="border-b border-line px-5 py-4">
            <h2 id="stock-movements-heading" class="font-semibold text-ink">{{ __('Recent stock movements') }}</h2>
            <p class="mt-0.5 text-xs text-ink-muted">
                {{ __('Showing the :count most recent movements.', ['count' => \App\Livewire\Admin\Inventory\Index::RECENT_MOVEMENTS_LIMIT]) }}
            </p>
        </div>

        @if ($recentMovements->isEmpty())
            <p class="px-5 py-8 text-center text-sm text-ink-muted">{{ __('No stock movements yet.') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-line text-left text-xs font-medium uppercase tracking-wide text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3">{{ __('Time') }}</th>
                            <th scope="col" class="px-3 py-3">{{ __('Book') }}</th>
                            <th scope="col" class="px-3 py-3">{{ __('Movement type') }}</th>
                            <th scope="col" class="px-3 py-3 text-right">{{ __('Change') }}</th>
                            <th scope="col" class="px-3 py-3">{{ __('Performed by') }}</th>
                            <th scope="col" class="px-3 py-3">{{ __('Order code') }}</th>
                            <th scope="col" class="px-5 py-3">{{ __('Note') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($recentMovements as $movement)
                            <tr wire:key="stock-movement-{{ $movement->id }}">
                                <td class="whitespace-nowrap px-5 py-3 text-ink-muted">{{ $movement->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-3 py-3">
                                    <p class="font-medium text-ink">{{ $movement->book?->title ?? '—' }}</p>
                                    <p class="text-xs text-ink-muted">{{ $movement->bookCover?->coverLabel() ?? '—' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-ink">{{ $movement->typeLabel() }}</td>
                                {{-- Dấu +/− là chữ, màu chỉ để nhấn mạnh --}}
                                <td @class([
                                    'whitespace-nowrap px-3 py-3 text-right font-semibold tabular-nums',
                                    'text-success' => $movement->quantity_change >= 0,
                                    'text-danger' => $movement->quantity_change < 0,
                                ])>
                                    {{ $movement->quantity_change > 0 ? '+'.$movement->quantity_change : $movement->quantity_change }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-ink-muted">{{ $movement->user?->name ?? __('System') }}</td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    @if ($movement->order)
                                        <a href="{{ route('admin.orders.show', $movement->order) }}" class="font-medium text-navy hover:underline">{{ $movement->order->code }}</a>
                                    @else
                                        <span class="text-ink-muted">—</span>
                                    @endif
                                </td>
                                <td class="max-w-xs px-5 py-3 text-ink-muted">{{ $movement->note ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Modal nhập kho nhanh: cộng tồn nguyên tử qua BookCoverService::adjustStock() --}}
    @if ($showImportModal && $importingCover)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="inventory-import-title"
            wire:keydown.escape.window="closeImport"
            class="fixed inset-0 z-50 flex items-center justify-center bg-night/50 p-4 sm:p-6"
        >
            <div class="flex max-h-[calc(100vh-2rem)] w-full max-w-md flex-col overflow-hidden rounded-xl border border-line bg-paper shadow-xl">
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-line px-6 py-4">
                    <div>
                        <h2 id="inventory-import-title" class="text-lg font-bold text-ink">{{ __('Import stock') }}</h2>
                        <p class="mt-0.5 text-sm font-medium text-navy">{{ $importingCover->book?->title }}</p>
                        <p class="text-xs text-ink-muted">
                            {{ $importingCover->coverLabel() }} · {{ __('Current stock: :count', ['count' => $importingCover->stock]) }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeImport" aria-label="{{ __('Close') }}"
                            class="cursor-pointer rounded-md p-1 text-ink-muted transition hover:bg-surface hover:text-ink">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="importStock" class="flex min-h-0 flex-1 flex-col">
                    <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        @error('importCoverId')
                            <p class="text-xs text-danger" role="alert">{{ $message }}</p>
                        @enderror

                        <div>
                            <label for="inventory-import-quantity" class="block text-sm font-medium text-ink">
                                {{ __('Additional quantity to import') }} *
                            </label>
                            <input id="inventory-import-quantity" type="number" min="1" max="100000" step="1" inputmode="numeric"
                                   wire:model="importQuantity"
                                   class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none">
                            <p class="mt-1 text-xs text-ink-muted">{{ __('Quantity will be atomically added to the selected cover variant.') }}</p>
                            @error('importQuantity')
                                <p class="mt-1 text-xs text-danger" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="inventory-import-note" class="block text-sm font-medium text-ink">{{ __('Import note') }}</label>
                            <input id="inventory-import-note" type="text" maxlength="255"
                                   wire:model="importNote"
                                   placeholder="{{ __('e.g., Restock batch from distributor') }}"
                                   class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-navy focus:outline-none">
                            @error('importNote')
                                <p class="mt-1 text-xs text-danger" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center justify-end gap-2.5 border-t border-line bg-paper px-6 py-4">
                        <button type="button" wire:click="closeImport"
                                class="cursor-pointer rounded-lg border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition hover:bg-paper">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="importStock"
                                class="cursor-pointer rounded-lg bg-brand px-4 py-2 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="importStock">{{ __('Confirm stock import') }}</span>
                            <span wire:loading wire:target="importStock">{{ __('Processing...') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
