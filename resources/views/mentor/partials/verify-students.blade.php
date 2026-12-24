<x-mentor-dashboard-layout :mentor="$mentor">
    <div class="p-6 space-y-6">
        <h1 class="text-xl font-semibold">Verify Students</h1>
        @if (session('success'))
            <div class="rounded bg-green-100 text-green-800 px-4 py-2">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded bg-red-100 text-red-800 px-4 py-2">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded bg-red-100 text-red-800 px-4 py-2">{{ $errors->first() }}</div>
        @endif

        <form method="GET" action="{{ route('mentor.verify.index') }}" class="flex gap-2">
            <input type="text" name="student_code" value="{{ $search }}" placeholder="Student code or name"
                class="border rounded px-3 py-2">
            <button class="px-4 py-2 bg-gray-800 text-white rounded">Search</button>
        </form>
        <p class="text-sm text-gray-600">{{ $pendingCount }} awaiting verification</p>

        @if ($internship)
            <div class="bg-white rounded shadow p-4 space-y-3">
                <div>{{ $internship->student?->name }} &middot; {{ $internship->position }}</div>
                <div class="text-sm text-gray-500">Starts {{ $internship->start_date?->format('M d, Y') }} &middot;
                    {{ str($internship->status)->replace('_', ' ')->title() }}</div>

                @if ($internship->mentor_verified_at)
                    <div class="text-green-700">Verified {{ $internship->mentor_verified_at->format('M d, Y') }}</div>
                @elseif ($internship->disputed_at)
                    <div class="text-red-700">Disputed — under admin review.</div>
                @elseif ($internship->status === \App\Support\InternshipStatus::PENDING_ASSIGNMENT)
                    <div class="text-yellow-700">Pending Assignment — awaiting admin activation. <span class="text-xs text-gray-500">Mentor must wait for admin to assign/activate the internship before verification.</span></div>
                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded bg-yellow-100 text-yellow-800 text-xs">
                        <span>Confirm disabled</span>
                    </span>
                @else
                    <form method="POST" action="{{ route('mentor.verify.confirm', $internship) }}"
                        class="flex items-center gap-2">
                        @csrf
                        <label><input type="checkbox" name="confirm" value="1" required> I confirm this student is working with
                            us.</label>
                        <button class="px-4 py-2 bg-green-600 text-white rounded">Confirm</button>
                    </form>
                    <form method="POST" action="{{ route('mentor.verify.dispute', $internship) }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="reason" placeholder="Reason for dispute"
                            class="border rounded px-3 py-2 flex-1" required>
                        <button class="px-4 py-2 bg-red-600 text-white rounded">Dispute</button>
                    </form>
                @endif
            </div>
        @else
            <p class="text-gray-500">Nothing to verify.</p>
        @endif
    </div>
</x-mentor-dashboard-layout>