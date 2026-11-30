<?php

namespace App\Livewire\Settings;

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Address book')]
class Addresses extends Component
{
    use ProfileValidationRules;

    public string $recipientName = '';

    public string $phone = '';

    public string $province = '';

    public string $district = '';

    public string $ward = '';

    public string $street = '';

    #[Locked]
    public ?int $editingAddressId = null;

    public function editAddress(int $addressId): void
    {
        $address = Auth::user()->addresses()->findOrFail($addressId);

        $this->resetValidation();

        $this->editingAddressId = $address->id;
        $this->recipientName = $address->recipient_name;
        $this->phone = $address->phone;
        $this->province = $address->province;
        $this->district = $address->district ?? '';
        $this->ward = $address->ward;
        $this->street = $address->street;
    }

    public function cancelEdit(): void
    {
        $this->reset(
            'editingAddressId',
            'recipientName',
            'phone',
            'province',
            'district',
            'ward',
            'street',
        );

        $this->resetValidation();
    }

    public function saveAddress(): void
    {
        $this->phone = $this->normalizePhone($this->phone) ?? '';

        $validated = $this->validate([
            'recipientName' => ['required', 'string', 'max:255'],
            'phone' => ['required', ...$this->phoneRules()],
            'province' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'ward' => ['required', 'string', 'max:100'],
            'street' => ['required', 'string', 'max:255'],
        ], [
            'phone.regex' => __('The phone number must have 10 digits and start with 03, 05, 07, 08 or 09.'),
        ]);

        $data = [
            'recipient_name' => $validated['recipientName'],
            'phone' => $validated['phone'],
            'province' => $validated['province'],
            'district' => filled($validated['district']) ? $validated['district'] : null,
            'ward' => $validated['ward'],
            'street' => $validated['street'],
        ];

        DB::transaction(function () use ($data): void {
            $user = User::query()->lockForUpdate()->findOrFail(Auth::id());

            if ($this->editingAddressId !== null) {
                $user->addresses()->findOrFail($this->editingAddressId)->update($data);

                return;
            }

            $user->addresses()->create([
                ...$data,
                'is_default' => $user->addresses()->doesntExist(),
            ]);
        });

        $this->cancelEdit();
    }

    public function setDefaultAddress(int $addressId): void
    {
        DB::transaction(function () use ($addressId): void {
            $user = User::query()->lockForUpdate()->findOrFail(Auth::id());
            $address = $user->addresses()->findOrFail($addressId);

            $user->addresses()
                ->where('is_default', true)
                ->where('id', '!=', $address->id)
                ->update(['is_default' => false]);

            $address->update(['is_default' => true]);
        });
    }

    public function deleteAddress(int $addressId): void
    {
        DB::transaction(function () use ($addressId): void {
            $user = User::query()->lockForUpdate()->findOrFail(Auth::id());
            $address = $user->addresses()->findOrFail($addressId);
            $wasDefault = $address->is_default;

            $address->delete();

            if ($wasDefault) {
                $nextDefault = $user->addresses()
                    ->latest('created_at')
                    ->orderByDesc('id')
                    ->first();

                $nextDefault?->update(['is_default' => true]);
            }
        });
    }

    public function render(): View
    {
        return view('livewire.settings.addresses', [
            'addresses' => Auth::user()->addresses()
                ->orderByDesc('is_default')
                ->orderByDesc('id')
                ->get(),
        ]);
    }
}
