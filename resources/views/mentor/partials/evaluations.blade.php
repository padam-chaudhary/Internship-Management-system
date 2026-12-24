<x-mentor-dashboard-layout :mentor="$mentor">
    <div class="p-6 space-y-6">
        <h1 class="text-xl font-semibold">Evaluations</h1>
        @if (session('success'))
            <div class="rounded bg-green-100 text-green-800 px-4 py-2">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded bg-red-100 text-red-800 px-4 py-2">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded bg-red-100 text-red-800 px-4 py-2">{{ $errors->first() }}</div>
        @endif

        <form method="GET" action="{{ route('mentor.evaluations.index') }}" class="flex gap-2">
            <input type="text" name="student_code" value="{{ $search }}" placeholder="Student code or name"
                class="border rounded px-3 py-2">
            <button class="px-4 py-2 bg-gray-800 text-white rounded">Search</button>
        </form>
        <p class="text-sm text-gray-600">{{ $pendingCount }} pending &middot; {{ $completedCount }}
            completed{{ $avgScoreGiven ? ' · avg ' . $avgScoreGiven . '/5' : '' }}</p>

        @if ($internship)
            @php $criteria = $existingEvaluation?->criteria ?? []; @endphp
            <form method="POST" action="{{ route('mentor.evaluations.store', $internship) }}"
                class="bg-white rounded shadow p-4 space-y-3">
                @csrf
                <div>{{ $internship->student?->name }} &middot; {{ $internship->position }}</div>

                @foreach ($criteriaFields as $key => $label)
                    <label class="flex justify-between items-center">
                        <span>{{ $label }}</span>
                        <select name="scores[{{ $key }}]" class="border rounded px-2 py-1" required>
                            @for ($n = 1; $n <= 5; $n++)
                                <option value="{{ $n }}" @selected((int) old("scores.$key", $criteria[$key] ?? 3) === $n)>{{ $n }}
                                </option>
                            @endfor
                        </select>
                    </label>
                @endforeach

                <label class="flex justify-between items-center">
                    <span>Recommendation</span>
                    <select name="recommendation" class="border rounded px-2 py-1" required>
                        @foreach (['excellent', 'good', 'average', 'poor'] as $r)
                            <option value="{{ $r }}" @selected(old('recommendation', $criteria['recommendation'] ?? 'good') === $r)>{{ ucfirst($r) }}</option>
                        @endforeach
                    </select>
                </label>

                <textarea name="comments" rows="4" class="border rounded w-full px-3 py-2" placeholder="Comments"
                    required>{{ old('comments', $existingEvaluation?->comments) }}</textarea>
                <button class="px-4 py-2 bg-blue-600 text-white rounded">{{ $existingEvaluation ? 'Update' : 'Submit' }}
                    evaluation</button>
            </form>
        @else
            <p class="text-gray-500">No internship found.</p>
        @endif
    </div>
</x-mentor-dashboard-layout>