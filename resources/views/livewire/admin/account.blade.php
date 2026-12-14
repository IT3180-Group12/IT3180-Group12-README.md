<div class="max-w-2xl">
    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-ink">{{ __('My account') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __('Manage your administrator profile and password.') }}</p>
    </div>

    {{-- 1. Thông tin tài khoản --}}
    <section class="mb-6 rounded-xl border border-line bg-surface p-6">
        <h2 class="mb-4 font-semibold text-ink">{{ __('Profile') }}</h2>

        <x-admin.feedback :message="$profileStatus" />

        {{-- wire:submit: Livewire chặn gửi form kiểu truyền thống và gọi method updateProfile() --}}
        <form wire:submit="updateProfile" class="space-y-4">
            <div>
                <label for="admin-name" class="mb-1 block text-sm font-medium text-ink">{{ __('Name') }}</label>
                <input id="admin-name" type="text" wire:model="name" autocomplete="name" required
                       class="w-full rounded-lg border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none">
                @error('name') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="admin-email" class="mb-1 block text-sm font-medium text-ink">{{ __('Email') }}</label>
                <input id="admin-email" type="email" value="{{ $admin->email }}" disabled
                       class="w-full cursor-not-allowed rounded-lg border border-line bg-surface px-3 py-2 text-sm text-ink-muted">
            </div>

            <button type="submit" wire:loading.attr="disabled"
                    class="cursor-pointer rounded-lg border border-line bg-paper px-4 py-2 text-sm font-medium text-ink transition hover:border-brand hover:text-brand disabled:opacity-50">
                {{ __('Save') }}
            </button>
        </form>
    </section>

    {{-- 2. Đổi mật khẩu --}}
    <section class="rounded-xl border border-line bg-surface p-6">
        <h2 class="font-semibold text-ink">{{ __('Change password') }}</h2>
        <p class="mb-4 mt-1 text-sm text-ink-muted">
            {{ __('After changing your password, you will be signed out on all other devices.') }}
        </p>

        <x-admin.feedback :message="$passwordStatus" />

        <form wire:submit="updatePassword" class="space-y-4">
            {{-- Ô ẩn giúp trình quản lý mật khẩu biết mật khẩu mới thuộc tài khoản nào --}}
            <input type="email" name="username" value="{{ $admin->email }}" autocomplete="username" readonly hidden>

            <div>
                <label for="current-password" class="mb-1 block text-sm font-medium text-ink">{{ __('Current password') }}</label>
                <input id="current-password" type="password" wire:model="current_password" autocomplete="current-password" required
                       class="w-full rounded-lg border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none">
                @error('current_password') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="new-password" class="mb-1 block text-sm font-medium text-ink">{{ __('New password') }}</label>
                <input id="new-password" type="password" wire:model="password" autocomplete="new-password" required
                       class="w-full rounded-lg border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none">
                @error('password') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="new-password-confirmation" class="mb-1 block text-sm font-medium text-ink">{{ __('Confirm new password') }}</label>
                <input id="new-password-confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required
                       class="w-full rounded-lg border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none">
            </div>

            <button type="submit" wire:loading.attr="disabled"
                    class="cursor-pointer rounded-lg bg-brand px-4 py-2 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:opacity-50">
                {{ __('Change password') }}
            </button>
        </form>
    </section>
</div>