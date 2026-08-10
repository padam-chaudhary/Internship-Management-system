{{-- Save as: resources/views/profile/edit.blade.php --}}
<x-student-dashboard-layout title="Account Settings">

    <div class="max-w-5xl">

        <div class="mb-6">
            <h1 class="text-xl font-semibold text-slate-800">Account Settings</h1>
            <p class="text-sm text-slate-500 mt-1">Manage your profile, security, and account preferences.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

            {{-- ---------- LEFT: Profile summary card ---------- --}}
            <div class="lg:col-span-1">
                @include('profile.partials.student-profile-summary-card')
            </div>

            {{-- ---------- RIGHT: Forms ---------- --}}
            <div class="lg:col-span-2 space-y-6">

                <div class="bg-white rounded-2xl border border-slate-200 p-6">
                    @include('profile.partials.update-profile-information-form')
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-6">
                    @include('profile.partials.update-password-form')
                </div>

                {{-- ---------- Delete Account (unchanged) ---------- --}}
                <div class="bg-white rounded-2xl border border-slate-200 p-6">
                    @include('profile.partials.delete-user-form')
                </div>

            </div>
        </div>

    </div>

</x-student-dashboard-layout>