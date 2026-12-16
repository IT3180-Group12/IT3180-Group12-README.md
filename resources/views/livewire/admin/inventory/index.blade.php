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
</div>
