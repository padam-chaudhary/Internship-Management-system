<x-mentor-dashboard-layout :mentor="$mentor">
    <div class="p-6 space-y-6">
        <h1 class="text-xl font-semibold">Documents</h1>

        @if (session('success'))
            <div class="rounded bg-green-100 text-green-800 px-4 py-2">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded bg-red-100 text-red-800 px-4 py-2">{{ $errors->first() }}</div>
        @endif

        <form method="GET" action="{{ route('mentor.documents.index') }}" class="flex gap-2">
            <input type="text" name="student_code" value="{{ $search }}" placeholder="Student code or name"
                class="border rounded px-3 py-2">
            <button class="px-4 py-2 bg-gray-800 text-white rounded">Search</button>
        </form>

        @if ($internship)
            <p class="text-sm text-gray-600">
                {{ $internship->student?->name ?? $internship->student?->user?->name }}
                &middot; {{ $pendingCount }} pending
            </p>

            <ul class="divide-y bg-white rounded shadow">
                @foreach (['Completion Certificate' => $certificateDoc, 'Evaluation Letter' => $evaluationDoc, 'Company Offer Letter' => $offerLetterDoc] as $label => $doc)
                    <li class="flex justify-between px-4 py-3">
                        <span>{{ $label }}</span>
                        @if ($doc)
                            <a class="text-blue-600" href="{{ route('mentor.documents.download', $doc) }}">{{ $doc->name }}</a>
                        @else
                            <span class="text-gray-400">Not uploaded</span>
                        @endif
                    </li>
                @endforeach
                @foreach ($otherDocs as $doc)
                    <li class="flex justify-between px-4 py-3">
                        <span>Other</span>
                        <a class="text-blue-600" href="{{ route('mentor.documents.download', $doc) }}">{{ $doc->name }}</a>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-gray-500">No internship found.</p>
        @endif

        <form method="POST" action="{{ route('mentor.documents.uploadFinal') }}" enctype="multipart/form-data"
            class="bg-white rounded shadow p-4 space-y-3">
            @csrf
            <select name="internship_id" class="border rounded px-3 py-2" required>
                @foreach ($submittableInternships as $i)
                    <option value="{{ $i->id }}" @selected($internship && $internship->id === $i->id)>
                        {{ $i->student?->name ?? $i->student?->user?->name }}
                    </option>
                @endforeach
            </select>
            <select name="document_type" class="border rounded px-3 py-2" required>
                <option value="offer_letter">Company Offer Letter</option>
                <option value="certificate">Completion Certificate</option>
                <option value="evaluation_letter">Company Evaluation Report</option>
                <option value="other">Other</option>
            </select>
            <input type="file" name="file" accept=".pdf,.docx" required>
            <button class="px-4 py-2 bg-blue-600 text-white rounded">Upload</button>
        </form>
    </div>
</x-mentor-dashboard-layout>