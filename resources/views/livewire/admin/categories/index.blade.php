<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <flux:heading size="xl" class="font-bold text-zinc-900 dark:text-white">
                    Quản lý danh mục sản phẩm
                </flux:heading>
                <flux:badge color="indigo" size="sm">Task 1.4.1</flux:badge>
            </div>
            <flux:subheading class="mt-1 text-zinc-500 dark:text-zinc-400">
                Thêm mới, cập nhật, ẩn/hiện danh mục hàng hóa và kiểm soát ràng buộc toàn vẹn (BR-09).
            </flux:subheading>
        </div>

        <div class="flex items-center gap-2">
            <flux:button variant="primary" icon="plus" wire:click="openCreateModal" class="cursor-pointer">
                Thêm danh mục mới
            </flux:button>
        </div>
    </div>

    <!-- Quy tắc nghiệp vụ BR-09 Callout -->
    <div class="rounded-xl border border-amber-200 bg-amber-50/80 p-4 dark:border-amber-900/50 dark:bg-amber-950/30">
        <div class="flex items-start gap-3">
            <div class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-amber-500/20 text-amber-600 dark:text-amber-400">
                <flux:icon icon="information-circle" class="size-4" />
            </div>
            <div class="text-sm">
                <span class="font-semibold text-amber-900 dark:text-amber-300">Quy tắc nghiệp vụ BR-09:</span>
                <span class="text-amber-800 dark:text-amber-400">
                    Danh mục chỉ được phép xóa khi không có bất kỳ sách nào thuộc về nó. Nếu danh mục đang có sách, hệ thống áp dụng ràng buộc khóa ngoại (RESTRICT) và yêu cầu chuyển sang trạng thái <strong>Ẩn</strong> thay vì xóa. Khi danh mục bị ẩn, toàn bộ sách thuộc danh mục đó sẽ không hiển thị ở phía khách mua hàng.
                </span>
            </div>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-700/60 dark:bg-zinc-800">
            <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Tổng danh mục</div>
            <div class="mt-1 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-zinc-900 dark:text-white">{{ $totalCategories }}</div>
                <flux:badge color="blue" size="sm">Tất cả</flux:badge>
            </div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-700/60 dark:bg-zinc-800">
            <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Đang hiển thị (Active)</div>
            <div class="mt-1 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $activeCategories }}</div>
                <flux:badge color="green" size="sm">Hiển thị cho khách</flux:badge>
            </div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-700/60 dark:bg-zinc-800">
            <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Đang tạm ẩn (Inactive)</div>
            <div class="mt-1 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $inactiveCategories }}</div>
                <flux:badge color="amber" size="sm">Ẩn khỏi khách</flux:badge>
            </div>
        </div>
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-4 shadow-xs sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700/60 dark:bg-zinc-800">
        <div class="w-full sm:max-w-xs">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                placeholder="Tìm theo tên danh mục, slug..."
                clearable
            />
        </div>

        <div class="flex items-center gap-2">
            <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Trạng thái:</span>
            <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-50 p-1 dark:border-zinc-700 dark:bg-zinc-900">
                <button
                    type="button"
                    wire:click="$set('statusFilter', 'all')"
                    class="rounded-md px-3 py-1 text-xs font-medium transition {{ $statusFilter === 'all' ? 'bg-white shadow-xs text-zinc-900 dark:bg-zinc-800 dark:text-white' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white' }}"
                >
                    Tất cả ({{ $totalCategories }})
                </button>
                <button
                    type="button"
                    wire:click="$set('statusFilter', 'active')"
                    class="rounded-md px-3 py-1 text-xs font-medium transition {{ $statusFilter === 'active' ? 'bg-white shadow-xs text-emerald-600 dark:bg-zinc-800 dark:text-emerald-400' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white' }}"
                >
                    Đang hiện ({{ $activeCategories }})
                </button>
                <button
                    type="button"
                    wire:click="$set('statusFilter', 'inactive')"
                    class="rounded-md px-3 py-1 text-xs font-medium transition {{ $statusFilter === 'inactive' ? 'bg-white shadow-xs text-amber-600 dark:bg-zinc-800 dark:text-amber-400' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white' }}"
                >
                    Đang ẩn ({{ $inactiveCategories }})
                </button>
            </div>
        </div>
    </div>

    <!-- Categories Table -->
    <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-700/60 dark:bg-zinc-800">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50/75 text-xs font-semibold text-zinc-600 uppercase dark:border-zinc-700 dark:bg-zinc-900/50 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3.5 text-start w-16">ID</th>
                        <th class="px-4 py-3.5 text-start">Tên danh mục & Đường dẫn (Slug)</th>
                        <th class="px-4 py-3.5 text-center w-36">Số lượng sách</th>
                        <th class="px-4 py-3.5 text-center w-36">Trạng thái</th>
                        <th class="px-4 py-3.5 text-start w-40">Ngày tạo</th>
                        <th class="px-4 py-3.5 text-end w-44">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700/60">
                    @forelse ($categories as $category)
                        <tr class="transition hover:bg-zinc-50/50 dark:hover:bg-zinc-750">
                            <!-- ID -->
                            <td class="px-4 py-3.5 text-zinc-500 dark:text-zinc-400 font-mono text-xs">
                                #{{ $category->id }}
                            </td>

                            <!-- Name & Slug -->
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-zinc-900 dark:text-white">
                                    {{ $category->name }}
                                </div>
                                <div class="mt-0.5 flex items-center gap-1.5 text-xs text-zinc-500 font-mono dark:text-zinc-400">
                                    <span>/danh-muc/{{ $category->slug }}</span>
                                </div>
                            </td>

                            <!-- Books count -->
                            <td class="px-4 py-3.5 text-center">
                                @if ($category->books_count > 0)
                                    <flux:badge color="indigo" size="sm" icon="book-open">
                                        {{ $category->books_count }} cuốn
                                    </flux:badge>
                                @else
                                    <flux:badge color="zinc" size="sm">
                                        0 cuốn
                                    </flux:badge>
                                @endif
                            </td>

                            <!-- Status (Active / Inactive) with Toggle Button -->
                            <td class="px-4 py-3.5 text-center">
                                <button
                                    type="button"
                                    wire:click="toggleStatus({{ $category->id }})"
                                    title="Bấm để {{ $category->is_active ? 'Ẩn' : 'Hiện' }} danh mục"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold transition {{ $category->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300 dark:ring-emerald-500/30' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300 dark:ring-amber-500/30' }}"
                                >
                                    <span class="size-1.5 rounded-full {{ $category->is_active ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                                    {{ $category->is_active ? 'Đang hiện' : 'Đang ẩn' }}
                                </button>
                            </td>

                            <!-- Created At -->
                            <td class="px-4 py-3.5 text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $category->created_at ? $category->created_at->format('d/m/Y H:i') : '—' }}
                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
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
                                            class="cursor-pointer text-amber-600 hover:text-amber-700 hover:bg-amber-50 dark:text-amber-400 dark:hover:bg-amber-950/30"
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
                                            class="cursor-pointer text-red-600 hover:text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/30"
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
                                    <flux:icon icon="tag" class="size-10 text-zinc-300 dark:text-zinc-600 mb-2" />
                                    <p class="font-medium">Không tìm thấy danh mục nào.</p>
                                    <p class="text-xs text-zinc-400 mt-1">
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
                        description="Nếu tắt (Ẩn), sách thuộc danh mục sẽ tạm thời không xuất hiện ngoài cửa hàng (BR-09)"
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

    <!-- Modal 3: Cảnh báo BR-09 (Chặn xóa danh mục đang có sách) -->
    <flux:modal wire:model="showBlockedModal" class="max-w-md">
        <div class="space-y-5">
            <div class="flex items-start gap-3">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600 dark:bg-red-950/50 dark:text-red-400">
                    <flux:icon icon="exclamation-triangle" class="size-6" />
                </div>
                <div>
                    <flux:heading size="lg" class="text-zinc-900 dark:text-white">
                        Không thể xóa danh mục này!
                    </flux:heading>
                    <flux:subheading class="mt-1">
                        Ràng buộc nghiệp vụ BR-09 & Toàn vẹn dữ liệu
                    </flux:subheading>
                </div>
            </div>

            <div class="rounded-lg border border-red-200 bg-red-50/70 p-3.5 text-sm text-red-900 dark:border-red-900/40 dark:bg-red-950/30 dark:text-red-300">
                Danh mục <strong>"{{ $blockedCategoryName }}"</strong> hiện đang liên kết với <strong>{{ $blockedCategoryBooksCount }} cuốn sách</strong> trong cơ sở dữ liệu.
            </div>

            <div class="text-sm text-zinc-600 dark:text-zinc-400 space-y-2 leading-relaxed">
                <p>
                    Theo quy định <strong>BR-09</strong> và ràng buộc khóa ngoại (RESTRICT), hệ thống nghiêm cấm xóa danh mục đang chứa sách để tránh mất dữ liệu liên kết.
                </p>
                <p class="font-medium text-zinc-900 dark:text-zinc-200">
                    💡 Giải pháp đề xuất: Bạn có thể chuyển danh mục này sang trạng thái <strong>Ẩn</strong>. Sách của danh mục sẽ tự động biến mất khỏi phía khách mua hàng mà vẫn an toàn dữ liệu.
                </p>
            </div>

            <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-2">
                <flux:button variant="filled" type="button" wire:click="$set('showBlockedModal', false)">
                    Đóng
                </flux:button>
                <flux:button variant="primary" icon="eye-slash" type="button" wire:click="hideBlockedCategory" class="bg-amber-600 hover:bg-amber-700 text-white">
                    Chuyển sang Ẩn danh mục
                </flux:button>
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
