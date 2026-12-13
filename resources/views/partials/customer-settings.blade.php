@php
    $input = 'w-full border border-line bg-white px-3 py-2.5 text-sm text-ink focus:outline-none focus:ring-1 focus:ring-brand dark:bg-paper';
    $button = 'cursor-pointer bg-brand px-6 py-2 text-[0.8125rem] text-on-brand hover:opacity-90';
    $head = 'border-b border-line bg-white px-6 py-4 text-base font-bold text-ink dark:bg-surface';
    $body = 'bg-white p-6 dark:bg-surface';

    $hasAddressErrors = $errors->address->isNotEmpty();
@endphp

<div
    class="w-full max-w-4xl"
    x-data="{
        section: @js(session('dashboard_tab')) || location.hash.slice(1) || 'ho-so',
        adding: @js($hasAddressErrors),
        editing: @js(session('dashboard_editing_address')),
        removing: null,
        deletingAccount: @js($errors->accountDeletion->isNotEmpty()),
    }"
    @hashchange.window="section = location.hash.slice(1) || 'ho-so'"
>
    {{-- Hồ sơ --}}
    <section x-show="section === 'ho-so'">
        <h2 class="{{ $head }}">{{ __('Profile') }}</h2>
        <form action="{{ route('dashboard.profile.update') }}" method="POST" enctype="multipart/form-data" class="{{ $body }}">
            @csrf
            @method('PATCH')

            <div class="grid gap-8 md:grid-cols-[minmax(0,1fr)_15rem]">
                {{-- Cột trái: Thông tin cơ bản --}}
                <div class="space-y-4">
                    <label class="block space-y-1.5 text-[0.8125rem] text-ink-muted">
                        {{ __('Full name') }}
                        <input type="text" name="name" value="{{ old('name', $profile['name']) }}" class="{{ $input }}">
                        @error('name')
                            <span class="block text-[0.6875rem] text-brand">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="block space-y-1.5 text-[0.8125rem] text-ink-muted">
                        {{ __('Email') }}
                        <input type="email" value="{{ $profile['email'] }}" readonly disabled class="{{ $input }} text-ink-muted">
                        <span class="block text-[0.6875rem] text-ink-muted">{{ __('Your email address cannot be changed.') }}</span>
                    </label>

                    <label class="block space-y-1.5 text-[0.8125rem] text-ink-muted">
                        {{ __('Phone number') }}
                        <input
                            type="tel"
                            name="phone"
                            value="{{ ($errors->address->isEmpty() && $errors->addressEdit->isEmpty()) ? old('phone', $profile['phone']) : $profile['phone'] }}"
                            class="{{ $input }}"
                        >
                        @error('phone')
                            <span class="block text-[0.6875rem] text-brand">{{ $message }}</span>
                        @enderror
                    </label>

                    <div class="pt-1">
                        <button type="submit" class="{{ $button }}">{{ __('Save changes') }}</button>
                    </div>
                </div>

                {{-- Cột phải: Ảnh đại diện --}}
                <div
                    class="flex flex-col items-center justify-center border-t border-line pt-6 text-center text-sm text-ink md:border-l md:border-t-0 md:pl-8 md:pt-0"
                    x-data="{
                        preview: null,
                        currentAvatar: @js($profile['avatar_url'] ?? null),
                        error: '',
                        pick(event) {
                            const file = event.target.files[0];
                            if (!file) return;
                            this.error = '';
                            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
                                this.error = @js(__('Only JPG, PNG, WEBP images up to 2 MB are accepted.'));
                                event.target.value = '';
                                return;
                            }
                            if (this.preview) URL.revokeObjectURL(this.preview);
                            this.preview = URL.createObjectURL(file);
                        },
                        clear() {
                            if (this.preview) URL.revokeObjectURL(this.preview);
                            this.preview = null;
                            this.error = '';
                            this.$refs.file.value = '';
                        }
                    }"
                >
                    <div
                        class="flex size-24 items-center justify-center overflow-hidden rounded-full text-3xl text-on-brand"
                        :class="(preview || currentAvatar) ? 'bg-surface' : 'bg-brand'"
                    >
                        <img x-cloak x-show="preview || currentAvatar" :src="preview || currentAvatar" alt="{{ __('Avatar') }}" class="size-full object-cover">
                        <span x-show="!preview && !currentAvatar">{{ mb_substr(\Illuminate\Support\Str::afterLast($profile['name'], ' '), 0, 1) }}</span>
                    </div>

                    <input x-ref="file" @change="pick($event)" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="hidden">

                    <div class="mt-4 flex items-center gap-3">
                        <button type="button" @click="$refs.file.click()" class="cursor-pointer border border-line bg-white px-4 py-1.5 text-[0.8125rem] hover:text-brand dark:bg-paper">{{ __('Choose image') }}</button>
                        <button type="button" x-cloak x-show="preview" @click="clear()" class="cursor-pointer text-[0.8125rem] text-brand">{{ __('Deselect') }}</button>
                        @if ($profile['avatar_url'])
                            <button type="submit" form="dashboard-avatar-remove" class="cursor-pointer border border-line bg-white px-4 py-1.5 text-[0.8125rem] hover:text-brand dark:bg-paper">{{ __('Remove photo') }}</button>
                        @endif
                    </div>

                    <p class="mt-2 text-[0.6875rem] text-ink-muted">{{ __('JPG, PNG, WEBP · Max 2 MB') }}</p>
                    <p x-show="error" x-text="error" class="mt-1 text-[0.6875rem] text-brand"></p>
                    @error('avatar')
                        <p class="mt-1 text-[0.6875rem] text-brand">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </form>

        <form id="dashboard-avatar-remove" method="POST" action="{{ route('dashboard.avatar.destroy') }}">
            @csrf
            @method('DELETE')
        </form>
    </section>

    {{-- Sổ địa chỉ --}}
    <section x-cloak x-show="section === 'so-dia-chi'">
        <div class="{{ $head }} flex items-center justify-between">
            <h2>{{ __('Address book') }}</h2>
            <button
                type="button"
                @click="adding = !adding"
                class="cursor-pointer text-[0.8125rem] font-medium text-brand hover:underline"
                x-text="adding ? @js(__('Close')) : @js(__('+ Add address'))"
            ></button>
        </div>

        <form x-show="adding" action="{{ route('dashboard.addresses.store') }}" method="POST" class="{{ $body }} grid gap-4 border-b border-line sm:grid-cols-2">
            @csrf
            <div>
                <input name="recipient_name" value="{{ old('recipient_name') }}" required placeholder="{{ __('Recipient full name') }}" class="{{ $input }}">
                @error('recipient_name', 'address') <p class="mt-1 text-[0.6875rem] text-brand">{{ $message }}</p> @enderror
            </div>
            <div>
                <input name="phone" value="{{ old('phone') }}" required type="tel" placeholder="{{ __('Phone number') }}" class="{{ $input }}">
                @error('phone', 'address') <p class="mt-1 text-[0.6875rem] text-brand">{{ $message }}</p> @enderror
            </div>
            <div>
                <input name="province" value="{{ old('province') }}" required placeholder="{{ __('Province / City') }}" class="{{ $input }}">
                @error('province', 'address') <p class="mt-1 text-[0.6875rem] text-brand">{{ $message }}</p> @enderror
            </div>
            <div>
                <input name="district" value="{{ old('district') }}" placeholder="{{ __('District (optional)') }}" class="{{ $input }}">
                @error('district', 'address') <p class="mt-1 text-[0.6875rem] text-brand">{{ $message }}</p> @enderror
            </div>
            <div>
                <input name="ward" value="{{ old('ward') }}" required placeholder="{{ __('Ward / Commune') }}" class="{{ $input }}">
                @error('ward', 'address') <p class="mt-1 text-[0.6875rem] text-brand">{{ $message }}</p> @enderror
            </div>
            <div>
                <input name="street" value="{{ old('street') }}" required placeholder="{{ __('House number, street name') }}" class="{{ $input }}">
                @error('street', 'address') <p class="mt-1 text-[0.6875rem] text-brand">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-[0.8125rem] text-ink sm:col-span-2">
                <input type="checkbox" name="is_default" value="1" @checked(old('is_default'))>
                {{ __('Set as default address') }}
            </label>

            <div class="flex justify-end sm:col-span-2">
                <button type="submit" class="{{ $button }}">{{ __('Save address') }}</button>
            </div>
        </form>

        @forelse ($addresses as $address)
            <div class="border-b border-line last:border-b-0">
                <div class="{{ $body }} flex flex-wrap items-center justify-between gap-3 text-[0.8125rem] text-ink">
                    <div>
                        <p>{{ $address['name'] }} · {{ $address['phone'] }}</p>
                        <p class="text-ink-muted">{{ $address['line'] }}</p>
                        @if ($address['default'])
                            <span class="mt-1 inline-block border border-brand px-1.5 text-[0.6875rem] text-brand">{{ __('Default') }}</span>
                        @endif
                    </div>
                    <div class="flex gap-4">
                        <button
                            type="button"
                            @click="editing = editing === {{ $address['id'] }} ? null : {{ $address['id'] }}"
                            class="cursor-pointer hover:text-brand"
                        >{{ __('Edit') }}</button>
                        @unless ($address['default'])
                            <form action="{{ route('dashboard.addresses.default', $address['id']) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="cursor-pointer hover:text-brand">{{ __('Set as default') }}</button>
                            </form>
                        @endunless
                        <button type="button" @click="removing = {{ $address['id'] }}" class="cursor-pointer text-brand">{{ __('Delete') }}</button>
                    </div>
                </div>

                <form
                    x-cloak
                    x-show="editing === {{ $address['id'] }}"
                    action="{{ route('dashboard.addresses.update', $address['id']) }}"
                    method="POST"
                    class="{{ $body }} grid gap-4 border-t border-line sm:grid-cols-2"
                >
                    @csrf
                    @method('PATCH')

                    @php
                        $isEditingAddress = session('dashboard_editing_address') == $address['id'];
                    @endphp

                    <div>
                        <input name="recipient_name" value="{{ $isEditingAddress ? old('recipient_name', $address['recipient_name']) : $address['recipient_name'] }}" required placeholder="{{ __('Recipient full name') }}" class="{{ $input }}">
                        @error('recipient_name', 'addressEdit') <p class="mt-1 text-[0.6875rem] text-brand">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <input name="phone" value="{{ $isEditingAddress ? old('phone', $address['phone']) : $address['phone'] }}" required type="tel" placeholder="{{ __('Phone number') }}" class="{{ $input }}">
                        @error('phone', 'addressEdit') <p class="mt-1 text-[0.6875rem] text-brand">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <input name="province" value="{{ $isEditingAddress ? old('province', $address['province']) : $address['province'] }}" required placeholder="{{ __('Province / City') }}" class="{{ $input }}">
                        @error('province', 'addressEdit') <p class="mt-1 text-[0.6875rem] text-brand">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <input name="district" value="{{ $isEditingAddress ? old('district', $address['district']) : $address['district'] }}" placeholder="{{ __('District (optional)') }}" class="{{ $input }}">
                        @error('district', 'addressEdit') <p class="mt-1 text-[0.6875rem] text-brand">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <input name="ward" value="{{ $isEditingAddress ? old('ward', $address['ward']) : $address['ward'] }}" required placeholder="{{ __('Ward / Commune') }}" class="{{ $input }}">
                        @error('ward', 'addressEdit') <p class="mt-1 text-[0.6875rem] text-brand">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <input name="street" value="{{ $isEditingAddress ? old('street', $address['street']) : $address['street'] }}" required placeholder="{{ __('House number, street name') }}" class="{{ $input }}">
                        @error('street', 'addressEdit') <p class="mt-1 text-[0.6875rem] text-brand">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-3 sm:col-span-2">
                        <button type="button" @click="editing = null" class="cursor-pointer border border-line bg-white px-5 py-2 text-[0.8125rem] dark:bg-paper">{{ __('Cancel') }}</button>
                        <button type="submit" class="{{ $button }}">{{ __('Save address') }}</button>
                    </div>
                </form>
            </div>
        @empty
            <div class="{{ $body }} text-center text-sm text-ink-muted">
                {{ __("You haven't saved any shipping addresses yet.") }}
            </div>
        @endforelse
    </section>

    {{-- Bảo mật --}}
    <section x-cloak x-show="section === 'bao-mat'">
        <h2 class="{{ $head }}">{{ __('Change password') }}</h2>
        <form action="{{ route('dashboard.password.update') }}" method="POST" class="{{ $body }}">
            @csrf
            @method('PUT')

            <div class="max-w-md space-y-5">
                @foreach (['current_password' => __('Current password'), 'password' => __('New password'), 'password_confirmation' => __('Confirm new password')] as $name => $label)
                    <label class="block space-y-1.5 text-[0.8125rem] text-ink-muted" x-data="{ show: false }">
                        {{ $label }}
                        <span class="relative block">
                            <input :type="show ? 'text' : 'password'" name="{{ $name }}" required class="{{ $input }} pr-10">
                            <button
                                type="button"
                                @click="show = !show"
                                :aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))"
                                class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-ink-muted hover:text-ink"
                            >
                                <svg x-show="!show" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                                <svg x-cloak x-show="show" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </span>
                        @error($name)
                            <span class="block text-[0.6875rem] text-brand">{{ $message }}</span>
                        @enderror
                    </label>
                @endforeach
                <button type="submit" class="{{ $button }}">{{ __('Change password') }}</button>
            </div>
        </form>

        {{-- Xóa tài khoản --}}
        <div class="mt-6 border border-brand/30 bg-white dark:bg-surface">
            <h2 class="{{ $head }} text-brand">{{ __('Delete account') }}</h2>
            <div class="{{ $body }} flex flex-wrap items-center justify-between gap-4">
                <p class="max-w-lg text-[0.8125rem] text-ink-muted">
                    {{ __('Once your account is deleted, all of your profile information and saved addresses will be permanently deleted and cannot be recovered.') }}
                </p>
                <button
                    type="button"
                    @click="deletingAccount = true"
                    class="cursor-pointer border border-brand bg-white px-5 py-2 text-[0.8125rem] font-medium text-brand hover:bg-brand hover:text-on-brand dark:bg-paper"
                >
                    {{ __('Delete account') }}
                </button>
            </div>
        </div>
    </section>

    {{-- Giao diện --}}
    <section
        x-cloak
        x-show="section === 'giao-dien'"
        x-data="{
            theme: localStorage.theme || (document.documentElement.classList.contains('dark') ? 'dark' : 'light'),
            setTheme(val) {
                this.theme = val;
                localStorage.theme = val;
                document.documentElement.classList.toggle('dark', val === 'dark');
                document.documentElement.style.colorScheme = val;
            }
        }"
    >
        <h2 class="{{ $head }}">{{ __('Appearance') }}</h2>
        <div class="{{ $body }} space-y-4">
            <p class="text-[0.8125rem] text-ink-muted">
                {{ __('Choose how the interface looks to you.') }}
            </p>

            <div class="grid max-w-md grid-cols-2 gap-4">
                {{-- Chế độ Sáng --}}
                <button
                    type="button"
                    @click="setTheme('light')"
                    :class="theme === 'light' ? 'border-brand bg-brand-soft/40 font-semibold text-brand' : 'border-line bg-paper text-ink hover:border-ink-muted'"
                    class="flex cursor-pointer items-center justify-center gap-2.5 border px-4 py-3 text-sm transition"
                >
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364l-1.414-1.414M7.05 7.05L5.636 5.636m12.728 0l-1.414 1.414M7.05 16.95l-1.414 1.414M12 8a4 4 0 100 8 4 4 0 000-8z" />
                    </svg>
                    <span>{{ __('Light') }}</span>
                </button>

                {{-- Chế độ Tối --}}
                <button
                    type="button"
                    @click="setTheme('dark')"
                    :class="theme === 'dark' ? 'border-brand bg-brand-soft/40 font-semibold text-brand' : 'border-line bg-paper text-ink hover:border-ink-muted'"
                    class="flex cursor-pointer items-center justify-center gap-2.5 border px-4 py-3 text-sm transition"
                >
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                    <span>{{ __('Dark') }}</span>
                </button>
            </div>
        </div>
    </section>

    {{-- Xác nhận xóa địa chỉ --}}
    <div x-cloak x-show="removing !== null" @keydown.escape.window="removing = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div role="dialog" aria-modal="true" aria-label="{{ __('Confirm address deletion') }}" class="w-full max-w-sm bg-white p-6 text-sm text-ink dark:bg-surface">
            <p>{{ __('Are you sure you want to delete this address?') }}</p>
            <div class="mt-5 flex justify-end gap-3">
                <button type="button" @click="removing = null" class="cursor-pointer border border-line px-5 py-2">{{ __('Cancel') }}</button>
                <form :action="'{{ url('/dashboard/addresses') }}/' + removing" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="{{ $button }}">{{ __('Delete') }}</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Xác nhận xóa tài khoản --}}
    <div x-cloak x-show="deletingAccount" @keydown.escape.window="deletingAccount = false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div role="dialog" aria-modal="true" aria-label="{{ __('Confirm account deletion') }}" class="w-full max-w-md bg-white p-6 text-sm text-ink dark:bg-surface">
            <h3 class="text-base font-bold text-ink">{{ __('Confirm account deletion') }}</h3>
            <p class="mt-2 text-[0.8125rem] text-ink-muted">
                {{ __('Please enter your current password to confirm you would like to permanently delete your account.') }}
            </p>

            <form action="{{ route('dashboard.account.destroy') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                @method('DELETE')

                <label class="block space-y-1.5 text-[0.8125rem] text-ink-muted" x-data="{ show: false }">
                    {{ __('Current password') }}
                    <span class="relative block">
                        <input :type="show ? 'text' : 'password'" name="password" required class="{{ $input }} pr-10">
                        <button
                            type="button"
                            @click="show = !show"
                            :aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))"
                            class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-ink-muted hover:text-ink"
                        >
                            <svg x-show="!show" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg x-cloak x-show="show" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </span>
                    @error('password', 'accountDeletion')
                        <span class="block text-[0.6875rem] text-brand">{{ $message }}</span>
                    @enderror
                </label>

                <div class="flex justify-end gap-3 pt-1">
                    <button type="button" @click="deletingAccount = false" class="cursor-pointer border border-line px-5 py-2">{{ __('Cancel') }}</button>
                    <button type="submit" class="{{ $button }}">{{ __('Permanently delete') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>