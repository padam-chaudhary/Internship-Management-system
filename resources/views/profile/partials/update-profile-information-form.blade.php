{{-- resources/views/profile/partials/update-profile-information-form.blade.php --}}
@php
    $student = $user->student ?? null;
    $isExternal = $student?->isExternal() ?? false;
@endphp

<section>
    <header class="flex items-center gap-2 mb-5">
        <span class="w-1 h-4 bg-blue-600 rounded-full"></span>
        <h2 class="text-sm font-semibold text-slate-800">{{ __('Profile Information') }}</h2>
    </header>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-5">
        @csrf
        @method('patch')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <x-input-label for="name" :value="__('Full Name')" class="text-xs" />
                <x-text-input id="name" name="name" type="text" class="mt-1 block w-full text-sm" :value="old('name', $user->name)" required autofocus autocomplete="name" />
                <x-input-error class="mt-2" :messages="$errors->get('name')" />
            </div>

            <div>
                <x-input-label for="email" :value="__('Email Address')" class="text-xs" />
                <x-text-input id="email" name="email" type="email" class="mt-1 block w-full text-sm" :value="old('email', $user->email)" required autocomplete="username" />
                <x-input-error class="mt-2" :messages="$errors->get('email')" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <x-input-label for="program" :value="__('Program')" class="text-xs" />
                    @unless ($isExternal)
                        <span class="text-[10px] font-medium text-slate-400">{{ __('Synced from Job Portal') }}</span>
                    @endunless
                </div>
                <input
                    id="program" name="program" type="text"
                    class="mt-1 block w-full text-sm rounded-lg border-slate-300 {{ $isExternal ? '' : 'bg-slate-50' }}"
                    value="{{ old('program', $student->program ?? '') }}"
                    @unless ($isExternal) readonly disabled @endunless
                    @if ($isExternal) required @endif
                >
                <x-input-error class="mt-2" :messages="$errors->get('program')" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <x-input-label for="student_id_number" :value="__('Student ID')" class="text-xs" />
                    @unless ($isExternal)
                        <span class="text-[10px] font-medium text-slate-400">{{ __('Synced from Job Portal') }}</span>
                    @endunless
                </div>
                <input
                    id="student_id_number" name="student_id_number" type="text"
                    class="mt-1 block w-full text-sm rounded-lg border-slate-300 {{ $isExternal ? '' : 'bg-slate-50' }}"
                    value="{{ old('student_id_number', $student->student_id_number ?? '') }}"
                    @unless ($isExternal) readonly disabled @endunless
                    @if ($isExternal) required @endif
                >
                <x-input-error class="mt-2" :messages="$errors->get('student_id_number')" />
            </div>

            <div class="sm:col-span-2 sm:max-w-xs">
                <x-input-label for="phone" :value="__('Phone Number')" class="text-xs" />
                <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full text-sm" :value="old('phone', $user->phone)" autocomplete="tel" />
                <x-input-error class="mt-2" :messages="$errors->get('phone')" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-4 pt-1">
            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)" class="text-sm text-slate-500">
                    {{ __('Saved.') }}
                </p>
            @endif
            <x-primary-button class="!bg-blue-600 hover:!bg-blue-700">{{ __('Save Changes') }}</x-primary-button>
        </div>
    </form>
</section>