<x-layouts::app :title="__('Profile')">
    @php
        $messages = [
            'profile-updated' => 'Profile updated successfully.',
            'password-updated' => 'Password changed successfully.',
            'avatar-updated' => 'Profile photo updated successfully.',
            'avatar-removed' => 'Profile photo removed.',
        ];
    @endphp

    @if (session('status') && isset($messages[session('status')]))
        <div id="toast" role="status"
            class="fixed right-4 top-4 z-50 rounded-lg bg-green-600 px-4 py-3 text-white shadow-lg transition-opacity duration-500">
            {{ $messages[session('status')] }}
        </div>
        <script>
            setTimeout(function () {
                var t = document.getElementById('toast');
                if (t) {
                    t.style.opacity = '0';
                    setTimeout(function () { t.remove(); }, 500);
                }
            }, 3000);
        </script>
    @endif

    <div class="mx-auto w-full max-w-2xl space-y-8 p-4">
        <h1 class="text-2xl font-semibold">Profile</h1>

        {{-- Profile photo --}}
        <section class="space-y-4">
            <h2 class="text-xl font-semibold">Profile photo</h2>

            <div class="flex items-center gap-5">
                <div class="shrink-0">
                    <img id="avatar-preview" alt="Profile photo"
                        src="{{ $user->avatar ? asset('storage/' . $user->avatar) : '' }}"
                        class="size-24 rounded-full object-cover ring-2 ring-zinc-200 dark:ring-zinc-700 {{ $user->avatar ? '' : 'hidden' }}">
                    <div id="avatar-initial"
                        class="size-24 items-center justify-center rounded-full bg-zinc-200 text-3xl font-semibold ring-2 ring-zinc-200 dark:bg-zinc-700 dark:ring-zinc-700 {{ $user->avatar ? 'hidden' : 'flex' }}">
                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                    </div>
                </div>

                <form id="avatar-form" method="POST" action="{{ route('account.avatar.update') }}"
                    enctype="multipart/form-data" class="space-y-3">
                    @csrf

                    <input id="avatar" name="avatar" type="file"
                        accept="image/jpeg,image/png,image/webp" class="peer sr-only">
                    <div class="flex flex-wrap items-center gap-3">
                        <label for="avatar"
                            class="cursor-pointer rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-100 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500 dark:border-zinc-600 dark:hover:bg-zinc-800">
                            Choose photo
                        </label>
                        <span id="avatar-name" class="max-w-48 truncate text-sm text-zinc-500">
                            No photo selected
                        </span>
                    </div>

                    <p id="avatar-error" class="hidden text-sm text-red-600"></p>
                    @error('avatar', 'updateAvatar')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-zinc-500">JPG, PNG or WebP, up to 2 MB.</p>

                    <div class="flex items-center gap-4">
                        <button id="avatar-submit" type="submit" disabled
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                            Upload photo
                        </button>
                        @if ($user->avatar)
                            <button type="submit" form="avatar-delete-form"
                                class="text-sm text-red-600 hover:underline">
                                Remove photo
                            </button>
                        @endif
                    </div>
                </form>

                @if ($user->avatar)
                    <form id="avatar-delete-form" method="POST" action="{{ route('account.avatar.destroy') }}">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            </div>

            <script>
                (function () {
                    var input = document.getElementById('avatar');
                    var nameEl = document.getElementById('avatar-name');
                    var errorEl = document.getElementById('avatar-error');
                    var submitBtn = document.getElementById('avatar-submit');
                    var preview = document.getElementById('avatar-preview');
                    var initial = document.getElementById('avatar-initial');
                    var maxBytes = 2 * 1024 * 1024;

                    input.addEventListener('change', function () {
                        var file = input.files[0];
                        errorEl.classList.add('hidden');

                        if (!file) {
                            nameEl.textContent = 'No photo selected';
                            submitBtn.disabled = true;
                            return;
                        }

                        if (file.size > maxBytes) {
                            input.value = '';
                            nameEl.textContent = 'No photo selected';
                            submitBtn.disabled = true;
                            errorEl.textContent = 'The photo must not be larger than 2 MB.';
                            errorEl.classList.remove('hidden');
                            return;
                        }

                        nameEl.textContent = file.name;
                        preview.src = URL.createObjectURL(file);
                        preview.classList.remove('hidden');
                        initial.classList.add('hidden');
                        initial.classList.remove('flex');
                        submitBtn.disabled = false;
                    });
                })();
            </script>
        </section>

        <hr class="border-zinc-300 dark:border-zinc-600">

        {{-- Personal information --}}
        <form method="POST" action="{{ route('account.profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="mb-1 block text-sm font-medium">Full name</label>
                <input id="name" name="name" type="text" required
                    value="{{ old('name', $user->name) }}"
                    class="w-full rounded-lg border border-zinc-300 px-3 py-2 dark:border-zinc-600 dark:bg-zinc-800">
                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="mb-1 block text-sm font-medium">Email</label>
                <input id="email" type="email" value="{{ $user->email }}" disabled
                    class="w-full cursor-not-allowed rounded-lg border border-zinc-300 bg-zinc-100 px-3 py-2 dark:border-zinc-600 dark:bg-zinc-700">
            </div>

            <div>
                <label for="phone" class="mb-1 block text-sm font-medium">Phone number</label>
                <input id="phone" name="phone" type="tel" inputmode="numeric"
                    maxlength="12" placeholder="e.g. 0912345678"
                    value="{{ old('phone', $user->phone) }}"
                    class="w-full rounded-lg border border-zinc-300 px-3 py-2 dark:border-zinc-600 dark:bg-zinc-800">
                @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                Save changes
            </button>
        </form>

        <hr class="border-zinc-300 dark:border-zinc-600">

        {{-- Change password --}}
        <form method="POST" action="{{ route('account.password.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <h2 class="text-xl font-semibold">Change password</h2>

            <div>
                <label for="current_password" class="mb-1 block text-sm font-medium">Current password</label>
                <input id="current_password" name="current_password" type="password" required
                    class="w-full rounded-lg border border-zinc-300 px-3 py-2 dark:border-zinc-600 dark:bg-zinc-800">
                @error('current_password', 'updatePassword')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium">New password</label>
                <input id="password" name="password" type="password" required
                    class="w-full rounded-lg border border-zinc-300 px-3 py-2 dark:border-zinc-600 dark:bg-zinc-800">
                @error('password', 'updatePassword')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                    class="w-full rounded-lg border border-zinc-300 px-3 py-2 dark:border-zinc-600 dark:bg-zinc-800">
            </div>

            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                Change password
            </button>
        </form>
    </div>
</x-layouts::app>