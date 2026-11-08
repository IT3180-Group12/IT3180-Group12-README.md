<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        // Strip spaces, dots and dashes; convert +84 / 84 prefixes to 0
        $phone = preg_replace('/[\s.\-]/', '', (string) $request->input('phone'));
        $phone = preg_replace('/^(\+84|84)/', '0', $phone);
        $request->merge(['phone' => $phone === '' ? null : $phone]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'regex:/^0(3|5|7|8|9)[0-9]{8}$/'],
        ], [
            'name.required' => 'Please enter your full name.',
            'name.max' => 'Your name must not exceed 255 characters.',
            'phone.regex' => 'The phone number must have 10 digits and start with 03, 05, 07, 08 or 09.',
        ]);

        $user = $request->user();
        $user->name = $data['name'];
        $user->phone = $data['phone'] ?? null;
        $user->save();

        return redirect()->route('account.profile.edit')
            ->with('status', 'profile-updated');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'current_password.required' => 'Please enter your current password.',
            'current_password.current_password' => 'The current password is incorrect.',
            'password.required' => 'Please enter a new password.',
            'password.confirmed' => 'The password confirmation does not match.',
        ]);

        $request->user()->update([
            'password' => Hash::make($request->input('password')),
        ]);

        return redirect()->route('account.profile.edit')
            ->with('status', 'password-updated');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validateWithBag('updateAvatar', [
            'avatar' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.required' => 'Please choose a photo.',
            'avatar.mimes' => 'The photo must be a JPG, PNG or WebP image.',
            'avatar.max' => 'The photo must not be larger than 2 MB.',
            'avatar.uploaded' => 'Upload failed. The photo may exceed the allowed size.',
        ]);

        $user = $request->user();
        $path = $request->file('avatar')->store('avatars', 'public');

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->avatar = $path;
        $user->save();

        return redirect()->route('account.profile.edit')
            ->with('status', 'avatar-updated');
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->avatar = null;
            $user->save();
        }

        return redirect()->route('account.profile.edit')
            ->with('status', 'avatar-removed');
    }
}
