<?php

namespace App\Livewire\Settings;

use App\Concerns\ProfileValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('Profile settings')]
class Profile extends Component
{
    use ProfileValidationRules;
    use WithFileUploads;

    public string $name = '';

    public ?string $phone = null;

    public ?TemporaryUploadedFile $avatar = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->phone = Auth::user()->phone;
    }

    /**
     * Update the name and phone number of the authenticated user.
     * The email address is intentionally not editable here (SRS TK-04).
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $this->phone = $this->normalizePhone($this->phone);

        $validated = $this->validate([
            'name' => $this->nameRules(),
            'phone' => $this->phoneRules(),
        ], [
            'phone.regex' => __('The phone number must have 10 digits and start with 03, 05, 07, 08 or 09.'),
        ]);

        $user->name = $validated['name'];
        $user->phone = $validated['phone'];
        $user->save();

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /**
     * Store the uploaded profile photo and delete the previous one.
     */
    public function saveAvatar(): void
    {
        $this->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.required' => __('Please choose a photo.'),
            'avatar.image' => __('The photo must be an image.'),
            'avatar.mimes' => __('The photo must be a JPG, PNG or WebP image.'),
            'avatar.max' => __('The photo must not be larger than 2 MB.'),
        ]);
        assert($this->avatar instanceof TemporaryUploadedFile);
        $user = Auth::user();
        $path = $this->avatar->store('avatars', 'public');

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->avatar = $path;
        $user->save();

        $this->reset('avatar');

        Flux::toast(variant: 'success', text: __('Profile photo updated.'));
    }

    /**
     * Remove the current profile photo.
     */
    public function removeAvatar(): void
    {
        $user = Auth::user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->avatar = null;
            $user->save();
        }

        Flux::toast(variant: 'success', text: __('Profile photo removed.'));
    }
}
