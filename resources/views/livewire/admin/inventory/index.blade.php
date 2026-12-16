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
            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="saveThreshold"
                class="cursor-pointer rounded-lg bg-brand px-4 py-2 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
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
</div>
