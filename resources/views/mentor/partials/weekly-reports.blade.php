<x-mentor-dashboard-layout :mentor="$mentor">
    <div class="p-6 space-y-6">
        <h1 class="text-xl font-semibold">Weekly activity logs</h1>
        @if (session('success'))
            <div class="rounded bg-green-100 text-green-800 px-4 py-2">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded bg-red-100 text-red-800 px-4 py-2">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded bg-red-100 text-red-800 px-4 py-2">{{ $errors->first() }}</div>
        @endif

        <form method="GET" action="{{ route('mentor.weekly-reports.index') }}" class="flex gap-2">
            <input type="text" name="student_code" value="{{ $search }}" placeholder="Student code or name"
                class="border rounded px-3 py-2">
            <button class="px-4 py-2 bg-gray-800 text-white rounded">Search</button>
        </form>

        @if ($internship)
            <p class="text-sm text-gray-600">
                {{ $internship->student?->name }} &middot; Week
                {{ $currentWeek }}{{ $totalWeeks ? ' of ' . $totalWeeks : '' }} ({{ $percent }}%)
                &middot; {{ $pendingReviewsCount }} pending
            </p>

            <div class="space-y-3">
                @forelse ($reports as $report)
                    <div class="bg-white rounded shadow p-4 space-y-2">
                        <div class="flex justify-between">
                            <strong>Week {{ $report->week_number }}</strong>
                            <span class="text-sm text-gray-500">{{ $report->status }}</span>
                        </div>
                        <p class="text-sm whitespace-pre-line">{{ $report->summary }}</p>
                        <span class="text-xs text-gray-600 italic">Reviewed by Faculty Supervisor.</span>
                    </div>
                @empty
                    <p class="text-gray-500">No reports yet.</p>
                @endforelse
            </div>
        @else
            <p class="text-gray-500">No internship found.</p>
        @endif
    </div>
</x-mentor-dashboard-layout>