<div class="space-y-6" style="font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif;">
    <!-- Header Section -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl" class="font-bold tracking-tight text-zinc-900 dark:text-white">
                Quản lý danh mục sản phẩm
            </flux:heading>
            <flux:subheading class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">
                Tổ chức, phân loại đầu sách theo chủ đề và quản lý hiển thị cửa hàng.
            </flux:subheading>
        </div>

        <div class="flex items-center gap-2">
            <flux:button variant="primary" icon="plus" wire:click="openCreateModal" class="cursor-pointer font-medium">
                Thêm danh mục mới
            </flux:button>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm font-medium text-zinc-600 dark:text-zinc-300">Tổng danh mục</div>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <span class="text-3xl font-bold tracking-tight text-zinc-900 tabular-nums dark:text-white">
                    {{ $totalCategories }}
                </span>
                <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Danh mục toàn hệ thống</span>
            </div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm font-medium text-zinc-600 dark:text-zinc-300">Đang hiển thị</div>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <span class="text-3xl font-bold tracking-tight text-emerald-600 tabular-nums dark:text-emerald-400">
                    {{ $activeCategories }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                    <span class="size-2 rounded-full bg-emerald-500"></span>
                    Đang mở cho khách xem
                </span>
            </div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm font-medium text-zinc-600 dark:text-zinc-300">Đang tạm ẩn</div>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <span class="text-3xl font-bold tracking-tight text-amber-600 tabular-nums dark:text-amber-400">
                    {{ $inactiveCategories }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-amber-600 dark:text-amber-400">
                    <span class="size-2 rounded-full bg-amber-500"></span>
                    Đang ẩn khỏi cửa hàng
                </span>
            </div>
        </div>
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-4 shadow-xs sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700 dark:bg-zinc-900">
        <div class="w-full sm:max-w-xs">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                placeholder="Tìm theo tên danh mục, slug..."
                clearable
            />
        </div>

        <div class="flex items-center gap-2">
            <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-100 p-1 dark:border-zinc-700 dark:bg-zinc-800">
                <button
                    type="button"
                    wire:click="$set('statusFilter', 'all')"
                    class="rounded-md px-3 py-1.5 text-xs font-medium transition cursor-pointer {{ $statusFilter === 'all' ? 'bg-white text-zinc-900 shadow-xs dark:bg-zinc-700 dark:text-white' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white' }}"
                >
                    Tất cả ({{ $totalCategories }})
                </button>
                <button
                    type="button"
                    wire:click="$set('statusFilter', 'active')"
                    class="rounded-md px-3 py-1.5 text-xs font-medium transition cursor-pointer {{ $statusFilter === 'active' ? 'bg-white text-emerald-700 shadow-xs dark:bg-zinc-700 dark:text-emerald-300' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white' }}"
                >
                    Đang hiện ({{ $activeCategories }})
                </button>
                <button
                    type="button"
                    wire:click="$set('statusFilter', 'inactive')"
                    class="rounded-md px-3 py-1.5 text-xs font-medium transition cursor-pointer {{ $statusFilter === 'inactive' ? 'bg-white text-amber-700 shadow-xs dark:bg-zinc-700 dark:text-amber-300' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white' }}"
                >
                    Đang ẩn ({{ $inactiveCategories }})
                </button>
            </div>
        </div>
    </div>

    <!-- Categories Table -->
    <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-700 dark:bg-zinc-900">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-100/80 text-xs font-semibold text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                    <tr>
                        <th class="px-4 py-3.5 text-start whitespace-nowrap w-14">ID</th>
                        <th class="px-4 py-3.5 text-start min-w-[220px]">Tên danh mục & Đường dẫn (Slug)</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">Số lượng sách</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">Trạng thái</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">Ngày tạo</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700/80">
                    @forelse ($categories as $category)
                        <tr class="transition hover:bg-zinc-50 dark:hover:bg-zinc-800/60">
                            <!-- ID -->
                            <td class="px-4 py-3.5 text-start whitespace-nowrap w-14 text-xs font-medium text-zinc-500 tabular-nums dark:text-zinc-400">
                                #{{ $category->id }}
                            </td>

                            <!-- Name & Slug -->
                            <td class="px-4 py-3.5 text-start min-w-[220px]">
                                <div class="text-sm font-semibold text-zinc-900 dark:text-white">
                                    {{ $category->name }}
                                </div>
                                <div class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                    /danh-muc/{{ $category->slug }}
                                </div>
                            </td>

                            <!-- Books count -->
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                @if ($category->books_count > 0)
                                    <span class="inline-flex items-center gap-1.5 rounded-md bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-800 tabular-nums dark:bg-zinc-800 dark:text-zinc-200">
                                        <flux:icon icon="book-open" class="size-3.5 text-zinc-500 dark:text-zinc-400" />
                                        {{ $category->books_count }} cuốn
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md px-2.5 py-1 text-xs text-zinc-500 tabular-nums dark:text-zinc-400">
                                        0 cuốn
                                    </span>
                                @endif
                            </td>

                            <!-- Status (Active / Inactive) -->
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <button
                                    type="button"
                                    wire:click="toggleStatus({{ $category->id }})"
                                    title="Bấm để {{ $category->is_active ? 'Ẩn' : 'Hiện' }} danh mục"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold transition {{ $category->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-500/40 dark:hover:bg-emerald-900/60' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20 hover:bg-amber-100 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-500/40 dark:hover:bg-amber-900/60' }}"
                                >
                                    <span class="size-1.5 rounded-full {{ $category->is_active ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                                    {{ $category->is_active ? 'Đang hiện' : 'Đang ẩn' }}
                                </button>
                            </td>

                            <!-- Created At -->
                            <td class="px-4 py-3.5 text-center whitespace-nowrap text-xs text-zinc-600 tabular-nums dark:text-zinc-300">
                                {{ $category->created_at ? $category->created_at->format('d/m/Y H:i') : '—' }}
                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <!-- Edit Button -->
                                    <flux:button
                                        variant="ghost"
                                        size="sm"
                                        icon="pencil-square"
                                        wire:click="openEditModal({{ $category->id }})"
                                        title="Chỉnh sửa danh mục"
                                        class="cursor-pointer text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white"
                                    >
                                        Sửa
                                    </flux:button>

                                    <!-- Delete Button with BR-09 protection check -->
                                    @if ($category->books_count > 0)
                                        <flux:button
                                            variant="ghost"
                                            size="sm"
                                            icon="lock-closed"
                                            wire:click="confirmDelete({{ $category->id }})"
                                            title="Danh mục có {{ $category->books_count }} sách (BR-09: chỉ được Ẩn, không thể xóa)"
                                            class="cursor-pointer text-amber-600 hover:text-amber-700 hover:bg-amber-50 dark:text-amber-400 dark:hover:bg-amber-950/40"
                                        >
                                            Xóa
                                        </flux:button>
                                    @else
                                        <flux:button
                                            variant="ghost"
                                            size="sm"
                                            icon="trash"
                                            wire:click="confirmDelete({{ $category->id }})"
                                            title="Xóa danh mục trống"
                                            class="cursor-pointer text-red-600 hover:text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/40"
                                        >
                                            Xóa
                                        </flux:button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-zinc-500 dark:text-zinc-400">
                                <div class="flex flex-col items-center justify-center">
                                    <flux:icon icon="tag" class="size-8 text-zinc-400 dark:text-zinc-500 mb-2" />
                                    <p class="font-medium text-zinc-700 dark:text-zinc-200">Không tìm thấy danh mục nào.</p>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">
                                        {{ $search !== '' ? 'Thử tìm kiếm với từ khóa khác hoặc xóa bộ lọc.' : 'Bắt đầu bằng cách bấm "Thêm danh mục mới".' }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="border-t border-zinc-200 p-4 dark:border-zinc-700">
                {{ $categories->links() }}
            </div>
        @endif
    </div>

    <!-- Modal 1: Thêm mới danh mục -->
    <flux:modal wire:model="showCreateModal" class="max-w-md">
        <form wire:submit="createCategory" class="space-y-5">
            <div>
                <flux:heading size="lg">Thêm danh mục sản phẩm mới</flux:heading>
                <flux:subheading>Tên danh mục và đường dẫn URL đại diện cho nhóm sách.</flux:subheading>
            </div>

            <div class="space-y-4">
                <flux:input
                    wire:model.live.debounce.300ms="name"
                    label="Tên danh mục *"
                    placeholder="VD: Sách Lập trình, Văn học Việt Nam..."
                    required
                    autofocus
                />

                <flux:input
                    wire:model="slug"
                    label="Đường dẫn tĩnh (Slug) *"
                    placeholder="VD: sach-lap-trinh"
                    description="Tự động sinh từ tên danh mục, dùng trên URL /danh-muc/{slug}"
                    required
                />

                <div class="flex items-center gap-3 pt-2">
                    <flux:checkbox
                        wire:model="is_active"
                        label="Kích hoạt hiển thị ngay"
                        description="Nếu bỏ chọn, danh mục và sách bên trong sẽ tạm ẩn với khách mua hàng"
                    />
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <flux:button variant="filled" type="button" wire:click="$set('showCreateModal', false)">
                    Hủy
                </flux:button>
                <flux:button variant="primary" type="submit">
                    Tạo danh mục
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Modal 2: Chỉnh sửa danh mục -->
    <flux:modal wire:model="showEditModal" class="max-w-md">
        <form wire:submit="updateCategory" class="space-y-5">
            <div>
                <flux:heading size="lg">Cập nhật danh mục sản phẩm</flux:heading>
                <flux:subheading>Chỉnh sửa tên danh mục, đường dẫn URL hoặc trạng thái hiển thị.</flux:subheading>
            </div>

            <div class="space-y-4">
                <flux:input
                    wire:model.live.debounce.300ms="name"
                    label="Tên danh mục *"
                    required
                    autofocus
                />

                <flux:input
                    wire:model="slug"
                    label="Đường dẫn tĩnh (Slug) *"
                    description="Đường dẫn duy nhất trên thanh địa chỉ"
                    required
                />

                <div class="flex items-center gap-3 pt-2">
                    <flux:checkbox
                        wire:model="is_active"
                        label="Kích hoạt hiển thị cho khách"
                        description="Nếu tắt, sách thuộc danh mục sẽ tạm thời không xuất hiện ngoài cửa hàng"
                    />
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <flux:button variant="filled" type="button" wire:click="$set('showEditModal', false)">
                    Hủy
                </flux:button>
                <flux:button variant="primary" type="submit">
                    Lưu thay đổi
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Modal 3: Cảnh báo không thể xóa danh mục đang có sách -->
    <flux:modal wire:model="showBlockedModal" class="max-w-md">
        <div class="space-y-5">
            <div class="flex items-start gap-3">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-danger/25 bg-brand-soft text-danger">
                    <flux:icon icon="exclamation-triangle" class="size-5" aria-hidden="true" />
                </div>
                <div>
                    <flux:heading size="lg" class="text-ink">
                        {{ __('Cannot delete this category') }}
                    </flux:heading>
                    <p class="mt-1 text-sm text-ink-muted">
                        {{ __('This category still contains books.') }}
                    </p>
                </div>
            </div>

            <div class="rounded-xl border border-danger/25 bg-brand-soft/50 px-4 py-3 text-sm leading-relaxed text-ink">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-medium text-ink">"{{ $blockedCategoryName }}"</span>
                    <span class="rounded-full border border-danger/30 bg-paper px-2.5 py-0.5 text-xs font-semibold text-danger">
                        {{ trans_choice(':count book|:count books', $blockedCategoryBooksCount, ['count' => $blockedCategoryBooksCount]) }}
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-ink-muted">
                    {{ __('Remove or move all books from this category before deleting it permanently.') }}
                </p>
            </div>

            <div class="flex items-start gap-3 rounded-xl border border-line bg-surface px-4 py-3 text-sm leading-relaxed text-ink-muted">
                <flux:icon icon="eye-slash" class="mt-0.5 size-4 shrink-0 text-navy" aria-hidden="true" />
                <p>
                    <span class="font-medium text-ink">{{ __('Suggested action:') }}</span>
                    {{ __('Hide this category instead. Its books will no longer appear to customers while keeping all data intact.') }}
                </p>
            </div>

            <div class="flex flex-col-reverse justify-end gap-2.5 border-t border-line pt-4 sm:flex-row">
                <button
                    type="button"
                    wire:click="$set('showBlockedModal', false)"
                    class="cursor-pointer rounded-[10px] border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition hover:bg-paper focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                >
                    {{ __('Close') }}
                </button>
                <button
                    type="button"
                    wire:click="hideBlockedCategory"
                    wire:loading.attr="disabled"
                    wire:target="hideBlockedCategory"
                    class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-[10px] bg-brand px-4 py-2 text-sm font-medium text-on-brand transition hover:bg-brand-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <flux:icon icon="eye-slash" class="size-4" aria-hidden="true" />
                    <span>{{ __('Hide category') }}</span>
                </button>
            </div>
        </div>
    </flux:modal>

    <!-- Modal 4: Xác nhận xóa danh mục an toàn (khi không có sách) -->
    <flux:modal wire:model="showDeleteModal" class="max-w-md">
        <div class="space-y-5">
            <div class="flex items-start gap-3">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600 dark:bg-red-950/50 dark:text-red-400">
                    <flux:icon icon="trash" class="size-6" />
                </div>
                <div>
                    <flux:heading size="lg" class="text-zinc-900 dark:text-white">
                        Xác nhận xóa danh mục
                    </flux:heading>
                    <flux:subheading class="mt-1">
                        Thao tác này sẽ xóa vĩnh viễn danh mục khỏi CSDL.
                    </flux:subheading>
                </div>
            </div>

            <p class="text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed">
                Bạn có chắc chắn muốn xóa danh mục <strong>"{{ $deletingCategoryName }}"</strong>? Danh mục này hiện không có cuốn sách nào liên kết.
            </p>

            <div class="flex justify-end gap-2 pt-2">
                <flux:button variant="filled" type="button" wire:click="$set('showDeleteModal', false)">
                    Hủy bỏ
                </flux:button>
                <flux:button variant="danger" type="button" wire:click="deleteCategory">
                    Xác nhận xóa
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
