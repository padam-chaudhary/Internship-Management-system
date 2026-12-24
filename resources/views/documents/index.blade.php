{{-- Save as: resources/views/documents/index.blade.php --}}
<x-student-dashboard-layout title="Document Management">

    <div class="space-y-6">

        {{-- Context line --}}
        @if ($internship)
            <p class="text-sm text-slate-500">
                Showing documents for your internship at
                <span class="font-medium text-slate-700">{{ $companyName ?? 'your assigned company' }}</span>
            </p>
        @else
            <p class="text-sm text-slate-500">
                You don't have an internship record yet.
                <a href="{{ route('internship.index') }}" class="text-blue-600 font-medium hover:text-blue-700">Register your placement</a>
                — you can still upload your own documents below.
            </p>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Total files card --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Total Files</p>
                <p class="text-sm mt-2">
                    <span class="text-2xl font-bold text-slate-800">{{ $totalFiles }}</span>
                    @if ($newThisWeek > 0)
                        <span class="text-emerald-600 font-medium ml-1">+{{ $newThisWeek }} this week</span>
                    @endif
                </p>
            </div>

            {{-- Upload form --}}
            @if ($canUpload)
                <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6">
                    <h2 class="font-semibold text-slate-800 mb-4">Upload a Document</h2>

                    @if ($errors->any())
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
                            <ul class="list-disc pl-5 space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data"
                          class="flex flex-col md:flex-row gap-3 md:items-end">
                        @csrf

                        <div class="flex-1 min-w-0">
                            <label for="file" class="block text-xs font-medium text-slate-500 mb-1">File</label>
                            <input id="file" type="file" name="file" required
                                   accept=".{{ implode(',.', $allowedExtensions) }}"
                                   class="block w-full text-sm text-slate-600 border border-slate-200 rounded-lg
                                          file:mr-3 file:py-2 file:px-3 file:border-0 file:bg-slate-50 file:text-slate-600 file:text-sm">
                        </div>

                        <div>
                            <label for="type" class="block text-xs font-medium text-slate-500 mb-1">Category</label>
                            <select id="type" name="type" required
                                    class="text-sm border border-slate-200 rounded-lg px-3 py-2 text-slate-700">
                                @foreach ($uploadTypes as $value => $label)
                                    <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit"
                                class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                            Upload
                        </button>
                    </form>
                    <p class="text-xs text-slate-400 mt-2">
                        {{ strtoupper(implode(', ', $allowedExtensions)) }} &middot; max 10 MB
                    </p>
                </div>
            @endif
        </div>

        {{-- Filter tabs --}}
        <div class="flex flex-wrap gap-2">
            @foreach ($filters as $filter)
                <a href="{{ route('documents.index', $filter === 'All Files' ? [] : ['filter' => $filter]) }}"
                   class="text-sm font-medium px-4 py-2 rounded-lg border transition
                    {{ $filter === $activeFilter ? 'bg-blue-50 border-blue-200 text-blue-600' : 'bg-white border-slate-200 text-slate-500 hover:bg-slate-50' }}">
                    {{ $filter }}
                </a>
            @endforeach
        </div>

        {{-- Documents --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold text-slate-800">Recent Documents</h2>
            </div>

            @if ($documents->isEmpty())
                <p class="text-sm text-slate-400 text-center py-10">
                    No documents yet. Use the form above to upload one.
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                                <th class="py-2 font-medium">File Name</th>
                                <th class="py-2 font-medium">Category</th>
                                <th class="py-2 font-medium">Size</th>
                                <th class="py-2 font-medium">Upload Date</th>
                                <th class="py-2 font-medium text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($documents as $doc)
                                <tr>
                                    <td class="py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 {{ $doc['ext'] === 'pdf' ? 'bg-rose-50 text-rose-500' : 'bg-blue-50 text-blue-500' }}">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="font-medium text-slate-700 truncate">{{ $doc['name'] }}</p>
                                                <p class="text-xs text-slate-400">{{ $doc['type'] }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <span class="text-xs font-semibold {{ $doc['category_color'] }}">{{ $doc['category'] }}</span>
                                    </td>
                                    <td class="py-3 text-slate-500">{{ $doc['size'] }}</td>
                                    <td class="py-3 text-slate-500">{{ $doc['date'] }}</td>
                                    <td class="py-3">
                                        <div class="flex items-center justify-end gap-1">
                                            <a href="{{ $doc['download_url'] }}" title="Download"
                                               class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:bg-slate-50 hover:text-blue-600">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3" />
                                                </svg>
                                            </a>

                                            @if ($doc['delete_url'])
                                                <form method="POST" action="{{ $doc['delete_url'] }}"
                                                      onsubmit="return confirm('Delete this document? This cannot be undone.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="Delete"
                                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-student-dashboard-layout>