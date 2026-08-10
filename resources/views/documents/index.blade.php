<x-student-dashboard-layout title="Document Management">

    @php
        $totalFiles = $totalFiles ?? 24;
        $newThisWeek = $newThisWeek ?? 2;

        $filters = $filters ?? ['All Files', 'Company Documents', 'Academic Forms', 'Other'];
        $activeFilter = $activeFilter ?? 'All Files';

        $documents = $documents ?? [
            [
                'name' => 'Offer_Letter_GTech.pdf',
                'type' => 'PDF Document',
                'ext' => 'pdf',
                'category' => 'COMPANY DOCS',
                'category_color' => 'text-blue-600',
                'size' => '1.2 MB',
                'date' => 'Oct 24, 2023',
            ],
            [
                'name' => 'Internship_Agreement.docx',
                'type' => 'Word Document',
                'ext' => 'doc',
                'category' => 'ACADEMIC FORMS',
                'category_color' => 'text-emerald-600',
                'size' => '840 KB',
                'date' => 'Oct 22, 2023',
            ],
        ];
    @endphp

    <div class="space-y-6">

        {{-- Total files card --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6 max-w-xs">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Total Files</p>
            <p class="text-sm mt-2">
                <span class="text-2xl font-bold text-slate-800">{{ $totalFiles }}</span>
                <span class="text-emerald-600 font-medium ml-1">+{{ $newThisWeek }} this week</span>
            </p>
        </div>

        {{-- Filter tabs --}}
        <div class="flex flex-wrap gap-2">
            @foreach ($filters as $filter)
                <button class="text-sm font-medium px-4 py-2 rounded-lg border transition
                    {{ $filter === $activeFilter ? 'bg-blue-50 border-blue-200 text-blue-600' : 'bg-white border-slate-200 text-slate-500 hover:bg-slate-50' }}">
                    {{ $filter }}
                </button>
            @endforeach
        </div>

        {{-- Recent documents --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold text-slate-800">Recent Documents</h2>
                <div class="flex items-center gap-2">
                    <button class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 text-slate-400 hover:bg-slate-50">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <button class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 text-slate-400 hover:bg-slate-50">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h4v4H4V6zm6 0h4v4h-4V6zm6 0h4v4h-4V6zM4 14h4v4H4v-4zm6 0h4v4h-4v-4zm6 0h4v4h-4v-4z" />
                        </svg>
                    </button>
                </div>
            </div>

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
                                        <button class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:bg-slate-50 hover:text-blue-600">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3" />
                                            </svg>
                                        </button>
                                        <button class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="text-center mt-6">
                <a href="#" class="text-sm font-medium text-blue-600 hover:text-blue-700">View All {{ $totalFiles }} Documents</a>
            </div>
        </div>
    </div>
</x-student-dashboard-layout>