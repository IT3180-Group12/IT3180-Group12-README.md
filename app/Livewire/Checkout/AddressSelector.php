<?php

namespace App\Livewire\Checkout;

use App\Concerns\ProfileValidationRules;
use App\Models\Address;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AddressSelector extends Component
{
    use ProfileValidationRules;

    public ?int $selectedAddressId = null;

    public bool $showCreateForm = false;

    public bool $showAllAddresses = false;

    public string $recipientName = '';

    public string $phone = '';

    public string $province = '';

    public string $district = '';

    public string $ward = '';

    public string $street = '';

    public ?string $statusMessage = null;

    public function mount(?int $initialAddressId = null): void
    {
        /** @var User $user */
        $user = Auth::user();

        $addresses = $user->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        if ($initialAddressId !== null && $addresses->contains('id', $initialAddressId)) {
            $this->selectedAddressId = $initialAddressId;
        } else {
            $defaultAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();
            $this->selectedAddressId = $defaultAddress?->id;
        }

        $this->showCreateForm = $addresses->isEmpty();
    }

    public function selectAddress(int $addressId): void
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user->addresses()->whereKey($addressId)->exists()) {
            return;
        }

        $this->selectedAddressId = $addressId;
        $this->showCreateForm = false;
        $this->statusMessage = null;

        $this->dispatch('checkout-address-selected', addressId: $addressId);
    }

    public function toggleCreateForm(): void
    {
        $this->showCreateForm = ! $this->showCreateForm;
        $this->statusMessage = null;
        $this->resetValidation();
    }

    public function toggleShowAll(): void
    {
        $this->showAllAddresses = ! $this->showAllAddresses;
    }

    public function saveNewAddress(): void
    {
        $this->phone = $this->normalizePhone($this->phone) ?? '';

        /** @var array{recipientName: string, phone: string, province: string, district: ?string, ward: string, street: string} $validated */
        $validated = $this->validate($this->addressRules(), $this->addressMessages());

        $data = [
            'recipient_name' => trim($validated['recipientName']),
            'phone' => trim($validated['phone']),
            'province' => trim($validated['province']),
            'district' => filled($validated['district']) ? trim((string) $validated['district']) : null,
            'ward' => trim($validated['ward']),
            'street' => trim($validated['street']),
        ];

        $address = DB::transaction(function () use ($data): Address {
            /** @var User $user */
            $user = User::query()->lockForUpdate()->findOrFail(Auth::id());

            return $user->addresses()->create([
                ...$data,
                'is_default' => $user->addresses()->doesntExist(),
            ]);
        });

        $this->selectedAddressId = $address->id;
        $this->showCreateForm = false;
        $this->reset('recipientName', 'phone', 'province', 'district', 'ward', 'street');
        $this->resetValidation();
        $this->statusMessage = 'Đã thêm và chọn địa chỉ nhận hàng mới.';

        $this->dispatch('checkout-address-selected', addressId: $address->id);
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        /** @var Collection<int, Address> $addresses */
        $addresses = $user->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        $visibleAddresses = $addresses;

        if (! $this->showAllAddresses && $addresses->count() > 3) {
            $visibleAddresses = $addresses->take(3);

            if ($this->selectedAddressId !== null && ! $visibleAddresses->contains('id', $this->selectedAddressId)) {
                $selectedAddress = $addresses->firstWhere('id', $this->selectedAddressId);

                if ($selectedAddress instanceof Address) {
                    $visibleAddresses = $addresses->take(2)->push($selectedAddress);
                }
            }
        }

        $hiddenCount = max(0, $addresses->count() - $visibleAddresses->count());

        return view('livewire.checkout.address-selector', [
            'addresses' => $addresses,
            'visibleAddresses' => $visibleAddresses,
            'hiddenCount' => $hiddenCount,
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function addressRules(): array
    {
        return [
            'recipientName' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', ...$this->phoneRules()],
            'province' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'ward' => ['required', 'string', 'max:100'],
            'street' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function addressMessages(): array
    {
        return [
            'recipientName.required' => 'Vui lòng nhập họ và tên người nhận.',
            'recipientName.min' => 'Họ và tên người nhận phải có ít nhất 2 ký tự.',
            'recipientName.max' => 'Họ và tên người nhận không được vượt quá 100 ký tự.',
            'phone.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 03, 05, 07, 08 hoặc 09.',
            'province.required' => 'Vui lòng nhập Tỉnh / Thành phố.',
            'province.max' => 'Tỉnh / Thành phố không được vượt quá 100 ký tự.',
            'district.max' => 'Quận / Huyện không được vượt quá 100 ký tự.',
            'ward.required' => 'Vui lòng nhập Phường / Xã.',
            'ward.max' => 'Phường / Xã không được vượt quá 100 ký tự.',
            'street.required' => 'Vui lòng nhập địa chỉ cụ thể (số nhà, tên đường).',
            'street.max' => 'Địa chỉ cụ thể không được vượt quá 255 ký tự.',
        ];
    }
}
