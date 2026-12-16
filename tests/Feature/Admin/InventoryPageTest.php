<?php

use App\Livewire\Admin\Inventory\Index as InventoryIndex;
use App\Models\BookCover;
use App\Models\Setting;
use App\Models\User;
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
    $component = Livewire::actingAs($this->admin)->test(InventoryIndex::class);

    $this->actingAs(User::factory()->create());

    $component->set('threshold', '50')
        ->call('saveThreshold')
        ->assertForbidden();

    expect(BookCover::lowStockThreshold())->toBe(5);
});
