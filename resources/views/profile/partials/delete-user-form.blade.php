<section>
    <header>
        <h2 class="text-sm font-semibold text-slate-800">
            {{ __('Account Deactivation') }}
        </h2>
    </header>

    <p class="mt-1 text-xs text-slate-500">
        {{ __('Records are never deleted. To leave the platform, request deactivation below; an administrator will review your request.') }}
    </p>

    <button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deactivation')"
        class="mt-4 inline-flex items-center px-4 py-2 bg-amber-500 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 transition"
    >{{ __('Request Deactivation') }}</button>

    <x-modal name="confirm-user-deactivation" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-semibold text-slate-800">
                {{ __('Are you sure you want to request account deactivation?') }}
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                {{ __('Your account will be flagged for deactivation and an administrator will review the request. Your records are retained and are never deleted. Please enter your password to confirm.') }}
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />
                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="{{ __('Password') }}"
                />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <button class="inline-flex items-center px-4 py-2 bg-amber-500 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 transition">
                    {{ __('Request Deactivation') }}
                </button>
            </div>
        </form>
    </x-modal>
</section>
