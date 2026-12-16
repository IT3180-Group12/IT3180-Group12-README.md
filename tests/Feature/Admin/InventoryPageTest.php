<?php

use App\Livewire\Admin\Inventory\Index as InventoryIndex;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Order;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create();
});

// ---------- Ngưỡng sắp hết hàng (BR-17) ----------

test('trang tồn kho hiện ngưỡng sắp hết hàng đang áp dụng', function (): void {
    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->assertOk()
        ->assertSet('threshold', '5')
        ->assertSee(__('Low-stock warning threshold'))
        ->assertSee('Loại bìa còn từ 1 đến 5 cuốn');
});

test('admin lưu ngưỡng sắp hết hàng mới thì cả hệ thống dùng ngưỡng đó', function (): void {
    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->set('threshold', '8')
        ->call('saveThreshold')
        ->assertHasNoErrors()
        ->assertSet('threshold', '8')
        ->assertSee('Đã cập nhật ngưỡng sắp hết hàng thành 8.')
        ->assertSee('Loại bìa còn từ 1 đến 8 cuốn');

    expect(Setting::query()->where('key', 'low_stock_threshold')->value('value'))->toBe('8')
        ->and(BookCover::lowStockThreshold())->toBe(8);
});

test('ngưỡng sắp hết hàng không hợp lệ bị chặn và giữ nguyên ngưỡng cũ', function (string $invalid): void {
    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->set('threshold', $invalid)
        ->call('saveThreshold')
        ->assertHasErrors(['threshold']);

    expect(BookCover::lowStockThreshold())->toBe(5);
})->with([
    'để trống' => [''],
    'số 0' => ['0'],
    'số âm' => ['-1'],
    'vượt quá 1000' => ['1001'],
    'chữ' => ['abc'],
    'số thập phân' => ['7.5'],
]);

test('khách hàng không gọi được thao tác lưu ngưỡng dù gửi request trực tiếp', function (): void {
    $component = Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->set('threshold', '50');

    $this->actingAs(User::factory()->create());

    $component->call('saveThreshold')
        ->assertForbidden();

    expect(BookCover::lowStockThreshold())->toBe(5);
});

// ---------- Tóm tắt và bộ lọc nhanh ----------

/**
 * Tạo 4 sách 1 loại bìa: hết hàng (0), sắp hết (3), sắp hết đúng ngưỡng (5), còn nhiều (20).
 *
 * @return array<string, Book>
 */
function inventoryTestBooks(): array
{
    return [
        'out' => Book::factory()->create(['title' => 'Sách đã hết hàng', 'stock' => 0]),
        'low3' => Book::factory()->create(['title' => 'Sách còn ba cuốn', 'stock' => 3]),
        'low5' => Book::factory()->create(['title' => 'Sách còn năm cuốn', 'stock' => 5]),
        'plenty' => Book::factory()->create(['title' => 'Sách còn nhiều hàng', 'stock' => 20]),
    ];
}

test('tóm tắt đếm đúng số loại bìa sắp hết và hết hàng', function (): void {
    inventoryTestBooks();

    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->assertViewHas('lowStockCount', 2)
        ->assertViewHas('outOfStockCount', 1)
        ->assertViewHas('filterCounts', ['attention' => 3, 'low_stock' => 2, 'out_of_stock' => 1]);
});

test('mặc định liệt kê loại bìa cần nhập, tồn ít nhất lên đầu', function (): void {
    inventoryTestBooks();

    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->assertSet('filter', 'attention')
        ->assertSeeInOrder(['Sách đã hết hàng', 'Sách còn ba cuốn', 'Sách còn năm cuốn'])
        ->assertSee('Sắp hết (3)')
        ->assertDontSee('Sách còn nhiều hàng');
});

test('lọc nhanh Sắp hết và Hết hàng chỉ hiện đúng loại bìa', function (): void {
    inventoryTestBooks();

    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->call('setFilter', 'low_stock')
        ->assertSet('filter', 'low_stock')
        ->assertSee('Sách còn ba cuốn')
        ->assertSee('Sách còn năm cuốn')
        ->assertDontSee('Sách đã hết hàng')
        ->assertDontSee('Sách còn nhiều hàng')
        ->call('setFilter', 'out_of_stock')
        ->assertSet('filter', 'out_of_stock')
        ->assertSee('Sách đã hết hàng')
        ->assertDontSee('Sách còn ba cuốn');
});

test('bộ lọc không hợp lệ trên URL hoặc từ request thì quay về mặc định', function (): void {
    Livewire::withQueryParams(['filter' => 'xyz'])
        ->actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->assertSet('filter', 'attention')
        ->call('setFilter', 'khong-hop-le')
        ->assertSet('filter', 'attention');
});

test('khách hàng không gọi được thao tác lọc tồn kho dù gửi request trực tiếp', function (): void {
    $component = Livewire::actingAs($this->admin)->test(InventoryIndex::class);

    $this->actingAs(User::factory()->create());

    $component->call('setFilter', 'out_of_stock')
        ->assertForbidden();
});

test('danh sách cần nhập đổi theo ngưỡng Admin vừa lưu', function (): void {
    inventoryTestBooks();

    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->assertDontSee('Sách còn nhiều hàng')
        ->set('threshold', '25')
        ->call('saveThreshold')
        ->assertSee('Sách còn nhiều hàng')
        ->assertViewHas('lowStockCount', 3);
});

test('loại bìa của sách đang ẩn vẫn được liệt kê kèm nhãn Đang ẩn', function (): void {
    Book::factory()->create(['title' => 'Sách đang ẩn sắp hết', 'stock' => 2, 'is_active' => false]);

    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->assertSee('Sách đang ẩn sắp hết')
        ->assertSee('Đang ẩn');
});

// ---------- Nhập kho nhanh ----------

test('nhập kho nhanh cộng tồn nguyên tử và ghi đúng một dòng nhật ký kho', function (): void {
    $book = Book::factory()->create(['title' => 'Sách cần nhập thêm', 'stock' => 3]);
    $cover = $book->covers()->firstOrFail();

    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->call('openImport', $cover->id)
        ->assertSet('showImportModal', true)
        ->assertSee('Tồn hiện tại: 3')
        ->set('importQuantity', '7')
        ->set('importNote', 'Lô nhập tháng 12')
        ->call('importStock')
        ->assertHasNoErrors()
        ->assertSet('showImportModal', false)
        ->assertSee(__('Imported +:qty for ":title" (:cover). Current stock: :stock.', [
            'qty' => 7,
            'title' => 'Sách cần nhập thêm',
            'cover' => $cover->coverLabel(),
            'stock' => 10,
        ]))
        ->assertViewHas('covers', fn ($covers): bool => ! $covers->contains('id', $cover->id));

    expect($cover->refresh()->stock)->toBe(10)
        ->and(StockMovement::query()->where('book_cover_id', $cover->id)->count())->toBe(1);

    $movement = StockMovement::query()->where('book_cover_id', $cover->id)->firstOrFail();
    expect($movement->type)->toBe('import')
        ->and($movement->quantity_change)->toBe(7)
        ->and($movement->user_id)->toBe($this->admin->id)
        ->and($movement->order_id)->toBeNull()
        ->and($movement->note)->toBe('Lô nhập tháng 12');
});

test('số lượng nhập kho không hợp lệ bị chặn, tồn kho không đổi', function (string $invalid): void {
    $cover = Book::factory()->create(['stock' => 3])->covers()->firstOrFail();

    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->call('openImport', $cover->id)
        ->set('importQuantity', $invalid)
        ->call('importStock')
        ->assertHasErrors(['importQuantity'])
        ->assertSet('showImportModal', true);

    expect($cover->refresh()->stock)->toBe(3)
        ->and(StockMovement::query()->count())->toBe(0);
})->with([
    'để trống' => [''],
    'số 0' => ['0'],
    'số âm' => ['-5'],
    'vượt quá 100000' => ['100001'],
    'chữ' => ['abc'],
]);

test('ghi chú nhập kho dài quá 255 ký tự bị chặn', function (): void {
    $cover = Book::factory()->create(['stock' => 3])->covers()->firstOrFail();

    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->call('openImport', $cover->id)
        ->set('importNote', str_repeat('a', 256))
        ->call('importStock')
        ->assertHasErrors(['importNote']);

    expect($cover->refresh()->stock)->toBe(3);
});

test('nhập kho cho loại bìa không tồn tại thì báo lỗi, không mở modal', function (): void {
    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->call('openImport', 999999)
        ->assertSet('showImportModal', false)
        ->assertSet('feedbackType', 'error')
        ->set('importCoverId', 999999)
        ->call('importStock')
        ->assertHasErrors(['importCoverId']);

    expect(StockMovement::query()->count())->toBe(0);
});

test('khách hàng không nhập kho được dù gửi request trực tiếp', function (): void {
    $cover = Book::factory()->create(['stock' => 3])->covers()->firstOrFail();
    $component = Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->call('openImport', $cover->id)
        ->set('importQuantity', '50');

    $this->actingAs(User::factory()->create());

    $component->call('importStock')
        ->assertForbidden();

    expect($cover->refresh()->stock)->toBe(3)
        ->and(StockMovement::query()->count())->toBe(0);
});

test('màn hình luôn chỉ có một nút chính đỏ đô, kể cả khi mở modal nhập kho', function (): void {
    $cover = Book::factory()->create(['stock' => 3])->covers()->firstOrFail();

    // Đếm phần tử có class bg-brand đứng riêng (không tính hover:bg-brand-hover)
    $brandButtons = fn (string $html): int => preg_match_all('/class="[^"]*(?<![\w:-])bg-brand(?![\w-])[^"]*"/', $html);

    $component = Livewire::actingAs($this->admin)->test(InventoryIndex::class);
    expect($brandButtons($component->html()))->toBe(1)
        ->and($component->html())->toContain(__('Save threshold'));

    $component->call('openImport', $cover->id);
    expect($brandButtons($component->html()))->toBe(1);
});

// ---------- Lịch sử biến động kho ----------

function inventoryTestOrder(string $code): Order
{
    return Order::query()->create([
        'code' => $code,
        'user_id' => User::factory()->create()->id,
        'recipient_name' => 'Khách thử kho',
        'phone' => '0900000001',
        'shipping_address' => 'Hà Nội',
        'subtotal' => 100000,
        'shipping_fee' => 30000,
        'total' => 130000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        'status' => Order::STATUS_PENDING,
    ]);
}

test('lịch sử kho hiện đúng loại, dấu số lượng, người thao tác và mã đơn', function (): void {
    $book = Book::factory()->create(['title' => 'Sách có biến động kho', 'stock' => 50]);
    $cover = $book->covers()->firstOrFail();
    $order = inventoryTestOrder('BS2612160001');

    StockMovement::query()->create(['book_cover_id' => $cover->id, 'type' => 'import', 'quantity_change' => 10, 'user_id' => $this->admin->id, 'note' => 'Lô nhập A']);
    StockMovement::query()->create(['book_cover_id' => $cover->id, 'type' => 'sale', 'quantity_change' => -2, 'order_id' => $order->id]);
    StockMovement::query()->create(['book_cover_id' => $cover->id, 'type' => 'adjust', 'quantity_change' => -1]);

    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->assertSee(__('Recent stock movements'))
        ->assertSee('Sách có biến động kho')
        // Mới nhất lên đầu: điều chỉnh -1, bán hàng -2, nhập kho +10
        ->assertSeeInOrder([__('Adjustment'), '-1', __('System'), __('Sale'), '-2', 'BS2612160001', __('Import'), '+10', $this->admin->name, 'Lô nhập A'])
        ->assertSeeHtml('href="'.route('admin.orders.show', $order).'"');
});

test('lịch sử kho sắp theo thời gian xảy ra, không theo thứ tự ghi vào CSDL', function (): void {
    $cover = Book::factory()->create(['stock' => 50])->covers()->firstOrFail();
    $newer = StockMovement::query()->create(['book_cover_id' => $cover->id, 'type' => 'import', 'quantity_change' => 1, 'note' => 'xay-ra-hom-nay']);
    $older = StockMovement::query()->create(['book_cover_id' => $cover->id, 'type' => 'import', 'quantity_change' => 1, 'note' => 'xay-ra-hom-qua']);
    $older->forceFill(['created_at' => now()->subDay()])->save();

    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->assertSeeInOrder(['xay-ra-hom-nay', 'xay-ra-hom-qua']);

    expect($older->id)->toBeGreaterThan($newer->id);
});

test('ghi chú trong lịch sử kho được escape, không chạy được mã', function (): void {
    $cover = Book::factory()->create(['stock' => 50])->covers()->firstOrFail();
    StockMovement::query()->create(['book_cover_id' => $cover->id, 'type' => 'import', 'quantity_change' => 1, 'note' => '<script>alert(1)</script>']);

    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;');
});

test('lịch sử kho chỉ hiện 20 biến động gần nhất', function (): void {
    $cover = Book::factory()->create(['stock' => 50])->covers()->firstOrFail();
    StockMovement::query()->create(['book_cover_id' => $cover->id, 'type' => 'import', 'quantity_change' => 1, 'note' => 'ghi-chu-cu-nhat']);
    foreach (range(1, 20) as $i) {
        StockMovement::query()->create(['book_cover_id' => $cover->id, 'type' => 'import', 'quantity_change' => 1, 'note' => 'ghi-chu-moi-'.$i]);
    }

    Livewire::actingAs($this->admin)
        ->test(InventoryIndex::class)
        ->assertViewHas('recentMovements', fn ($movements): bool => $movements->count() === 20)
        ->assertSee('ghi-chu-moi-20')
        ->assertDontSee('ghi-chu-cu-nhat');
});

test('số truy vấn của trang tồn kho không tăng theo số dòng lịch sử (không N+1)', function (): void {
    $countQueries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::actingAs($this->admin)->test(InventoryIndex::class);
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    $sequence = 0;
    $createMovements = function (int $count) use (&$sequence): void {
        foreach (range(1, $count) as $i) {
            $sequence++;
            $book = Book::factory()->create(['stock' => 50]);
            StockMovement::query()->create([
                'book_cover_id' => $book->covers()->firstOrFail()->id,
                'type' => 'sale',
                'quantity_change' => -1,
                'order_id' => inventoryTestOrder('BS26121699'.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT))->id,
                'user_id' => User::factory()->create()->id,
            ]);
        }
    };

    $createMovements(2);
    $countQueries(); // làm nóng cache settings để hai lần đếm cùng điều kiện
    $fewRows = $countQueries();

    $createMovements(13);
    $manyRows = $countQueries();

    expect($manyRows)->toBe($fewRows);
});
