<x-mentor-dashboard-layout :mentor="$mentor">
    <div class="p-6 space-y-6">
        <h1 class="text-xl font-semibold">Assigned Interns</h1>

        <p class="text-sm text-gray-600">{{ $activeInternsCount }} active &middot; {{ $pendingReportsCount }} reports
            pending &middot; {{ $avgCompletion }}% avg completion</p>

        <form method="GET" action="{{ route('mentor.interns.index') }}" class="flex gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Name or student code"
                class="border rounded px-3 py-2">
            <button class="px-4 py-2 bg-gray-800 text-white rounded">Search</button>
        </form>

        <table class="w-full bg-white rounded shadow text-sm">
            <thead>
                <tr class="text-left border-b">
                    <th class="p-3">Student</th>
                    <th class="p-3">Position</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Last report</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($internships as $i)
                    <tr class="border-b">
                        <td class="p-3">{{ $i->student?->name }} <span
                                class="text-gray-400">{{ $i->student?->student_code }}</span></td>
                        <td class="p-3">{{ $i->position }}</td>
                        <td class="p-3">{{ str($i->status)->replace('_', ' ')->title() }}</td>
                        <td class="p-3">{{ $i->reports->first() ? 'Week ' . $i->reports->first()->week_number : '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="p-3 text-gray-500" colspan="4">No interns found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{ $internships->links() }}
    </div>
</x-mentor-dashboard-layout>