<section x-data="{
        showCurrent: false,
        showNew: false,
        showConfirm: false,
    }">
    <header>
        <h2 class="text-sm font-semibold text-slate-800">
            {{ __('Update Password') }}
        </h2>

        <p class="mt-1 text-xs text-slate-500">
            {{ __('Ensure your account is using a long, random password to stay secure.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-5 space-y-5">
        @csrf
        @method('put')

        {{-- Current Password --}}
        <div>
            <x-input-label for="update_password_current_password" :value="__('Current Password')" class="text-xs" />
            <div class="relative mt-1">
                <input
                    :type="showCurrent ? 'text' : 'password'"
                    id="update_password_current_password"
                    name="current_password"
                    autocomplete="current-password"
                    class="block w-full text-sm rounded-lg border-slate-300 pr-10 focus:border-blue-500 focus:ring-blue-500"
                >
                <button
                    type="button"
                    @click="showCurrent = !showCurrent"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600"
                    tabindex="-1"
                >
                    <i class="bi" :class="showCurrent ? 'bi-eye-slash' : 'bi-eye'"></i>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        {{-- New Password --}}
        <div>
            <x-input-label for="update_password_password" :value="__('New Password')" class="text-xs" />
            <div class="relative mt-1">
                <input
                    :type="showNew ? 'text' : 'password'"
                    id="update_password_password"
                    name="password"
                    autocomplete="new-password"
                    @focus="$refs.passwordRules.classList.remove('hidden')"
                    class="block w-full text-sm rounded-lg border-slate-300 pr-10 focus:border-blue-500 focus:ring-blue-500"
                >
                <button
                    type="button"
                    @click="showNew = !showNew"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600"
                    tabindex="-1"
                >
                    <i class="bi" :class="showNew ? 'bi-eye-slash' : 'bi-eye'"></i>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />

            {{-- Password requirements card --}}
            <div x-ref="passwordRules" class="mt-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                <p class="text-xs font-semibold text-slate-700">{{ __('Password must contain:') }}</p>
                <ul class="mt-2 space-y-1 text-xs text-slate-500 list-disc list-inside">
                    <li>{{ __('6–16 characters') }}</li>
                    <li>{{ __('At least one uppercase letter (A–Z)') }}</li>
                    <li>{{ __('At least one lowercase letter (a–z)') }}</li>
                    <li>{{ __('At least one number (0–9)') }}</li>
                    <li>{{ __('At least one special character (e.g. ! @ # $ %)') }}</li>
                </ul>
            </div>
        </div>

        {{-- Confirm Password --}}
        <div>
            <x-input-label for="update_password_password_confirmation" :value="__('Confirm New Password')" class="text-xs" />
            <div class="relative mt-1">
                <input
                    :type="showConfirm ? 'text' : 'password'"
                    id="update_password_password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    class="block w-full text-sm rounded-lg border-slate-300 pr-10 focus:border-blue-500 focus:ring-blue-500"
                >
                <button
                    type="button"
                    @click="showConfirm = !showConfirm"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600"
                    tabindex="-1"
                >
                    <i class="bi" :class="showConfirm ? 'bi-eye-slash' : 'bi-eye'"></i>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end gap-4 pt-1">
            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-slate-500"
                >{{ __('Saved.') }}</p>
            @endif
            <x-primary-button class="!bg-blue-600 hover:!bg-blue-700">{{ __('Update Password') }}</x-primary-button>
        </div>
    </form>
</section>