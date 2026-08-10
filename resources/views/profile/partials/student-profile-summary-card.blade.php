{{-- Save as: resources/views/profile/partials/student-profile-summary-card.blade.php --}}
@php
    $student = $user->student ?? null;
@endphp

<div class="bg-white rounded-2xl border border-slate-200 p-6">

    {{-- Avatar + upload --}}
    <div class="flex flex-col items-center text-center" x-data="{ preview: null }">
        <form method="post" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="relative">
            @csrf
            <img
                :src="preview ?? '{{ $user->profile_photo_path ? asset('storage/'.$user->profile_photo_path) : 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=2563eb&color=fff' }}'"
                alt="{{ $user->name }}"
                class="w-24 h-24 rounded-full object-cover border border-slate-200"
            >
            <label class="absolute bottom-0 right-0 w-8 h-8 rounded-full bg-blue-600 hover:bg-blue-700 flex items-center justify-center text-white cursor-pointer transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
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
        </form>

        <p class="mt-4 font-semibold text-slate-800">{{ $user->name }}</p>
        <p class="text-xs font-semibold text-blue-600 tracking-wide uppercase mt-0.5">Student</p>
    </div>

    {{-- Status / ID / Joined --}}
    <div class="mt-6 pt-5 border-t border-slate-100 space-y-3 text-sm">
        <div class="flex items-center justify-between">
            <span class="text-slate-400">Status</span>
            <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-full">
                {{ ($user->is_active ?? true) ? 'ACTIVE' : 'INACTIVE' }}
            </span>
        </div>
        <div class="flex items-center justify-between">
            <span class="text-slate-400">Student ID</span>
            <span class="font-medium text-slate-700">{{ $student->student_id_number ?? '—' }}</span>
        </div>
        <div class="flex items-center justify-between">
            <span class="text-slate-400">Program</span>
            <span class="font-medium text-slate-700">{{ $student->program ?? '—' }}</span>
        </div>
        <div class="flex items-center justify-between">
            <span class="text-slate-400">Joined</span>
            <span class="font-medium text-slate-700">{{ $user->created_at?->format('M Y') ?? '—' }}</span>
        </div>
    </div>

    {{-- Faculty Supervisor / Mentor mini list (replaces "Assigned Students") --}}
    @php
        $contacts = $keyContacts ?? [];
    @endphp
    @if (count($contacts))
        <div class="mt-6 pt-5 border-t border-slate-100">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-3">Key Contacts</p>
            <div class="flex -space-x-2">
                @foreach ($contacts as $contact)
                    <img
                        src="https://ui-avatars.com/api/?name={{ urlencode($contact['name']) }}&background=e2e8f0&color=334155"
                        alt="{{ $contact['name'] }}"
                        title="{{ $contact['name'] }} — {{ $contact['role'] ?? '' }}"
                        class="w-9 h-9 rounded-full object-cover border-2 border-white"
                    >
                @endforeach
            </div>
        </div>
    @endif
</div>