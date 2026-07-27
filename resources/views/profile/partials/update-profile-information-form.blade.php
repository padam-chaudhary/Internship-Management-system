<section>
    <header>
        <h2 class="text-sm font-semibold text-slate-800">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-xs text-slate-500">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    {{-- ---------- Profile photo ---------- --}}
    <div class="mt-5 pb-5 border-b border-slate-100" x-data="{ preview: null }">
        <form method="post" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="flex items-center gap-4">
            @csrf

            <img
                :src="preview ?? '{{ $user->profile_photo_url ?? 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=2563eb&color=fff' }}'"
                alt="{{ $user->name }}"
                class="w-16 h-16 rounded-full object-cover border border-slate-200 shrink-0"
            >

            <div>
                <div class="flex items-center gap-2">
                    <label class="cursor-pointer inline-flex items-center text-xs font-semibold text-blue-600 border border-blue-200 rounded-lg px-3 py-1.5 hover:bg-blue-50 transition">
                        {{ __('Change Photo') }}
                        <input
                            type="file"
                            name="photo"
                            accept="image/png, image/jpeg, image/webp"
                            class="hidden"
                            @change="
                                const file = $event.target.files[0];
                                if (file) {
                                    preview = URL.createObjectURL(file);
                                    $event.target.form.requestSubmit();
                                }
                            "
                        >
                    </label>

                    @if ($user->profile_photo_path ?? false)
                        <button
                            type="submit"
                            form="remove-photo-form"
                            class="text-xs font-medium text-rose-500 hover:text-rose-600 transition"
                        >{{ __('Remove') }}</button>
                    @endif
                </div>
                <p class="text-[11px] text-slate-400 mt-1.5">{{ __('JPG, PNG or WEBP. Max 2MB.') }}</p>
                <x-input-error class="mt-2" :messages="$errors->get('photo')" />

                @if (session('status') === 'photo-updated')
                    <p class="mt-1.5 text-xs font-medium text-emerald-600">{{ __('Photo updated.') }}</p>
                @elseif (session('status') === 'photo-removed')
                    <p class="mt-1.5 text-xs font-medium text-slate-500">{{ __('Photo removed.') }}</p>
                @endif
            </div>
        </form>

        @if ($user->profile_photo_path ?? false)
            <form id="remove-photo-form" method="post" action="{{ route('profile.photo.destroy') }}" class="hidden">
                @csrf
                @method('delete')
            </form>
        @endif
    </div>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-5 space-y-5">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('Name')" class="text-xs" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full text-sm" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" class="text-xs" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full text-sm" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-slate-600">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-slate-600 hover:text-slate-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-emerald-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center justify-end gap-4 pt-1">
            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-slate-500"
                >{{ __('Saved.') }}</p>
            @endif
            <x-primary-button class="!bg-blue-600 hover:!bg-blue-700">{{ __('Save') }}</x-primary-button>
        </div>
    </form>
</section>