{{-- Save as: resources/views/dashboard.blade.php --}}
<x-student-dashboard-layout>

    <x-slot:headerActions>
        <a href="{{ route('reports.create') }}"
            class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            New Report
        </a>
    </x-slot:headerActions>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- ---------- LEFT / CENTER COLUMN ---------- --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Placement status --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                @if ($internship)
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-medium text-slate-400 uppercase tracking-wide">Placement Status</p>
                            <p class="text-slate-800 font-semibold mt-1">
                                {{ $internship->position }}
                                <span class="text-slate-400 font-normal">@</span>
                                {{ $internship->company?->name ?? $internship->company_name }}
                            </p>
                        </div>
                        <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full">
                            {{ $internship->status }}
                        </span>
                    </div>

                    <div class="mt-6">
                        <div class="flex items-center justify-between text-xs font-medium text-slate-500 mb-2">
                            <span>Program Completion</span>
                            <span>{{ $internship->completion_percentage }}%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full bg-blue-600"
                                style="width: {{ $internship->completion_percentage }}%"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-4 mt-6 pt-6 border-t border-slate-100">
                        <div>
                            <p class="text-xs text-slate-400 uppercase tracking-wide">Start Date</p>
                            <p class="text-sm font-semibold text-slate-700 mt-1">
                                {{ $internship->start_date->format('M d, Y') }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400 uppercase tracking-wide">End Date</p>
                            <p class="text-sm font-semibold text-slate-700 mt-1">
                                {{ $internship->end_date?->format('M d, Y') ?? 'Open-ended' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400 uppercase tracking-wide">Remaining</p>
                            <p class="text-sm font-semibold text-slate-700 mt-1">{{ $internship->days_remaining }} Days</p>
                        </div>
                    </div>
                @else
                    <div class="text-center py-6">
                        <p class="text-sm font-semibold text-slate-700">No active internship found</p>
                        <p class="text-xs text-slate-400 mt-1">Contact your administrator once you've been placed.</p>
                    </div>
                @endif
            </div>

            {{-- Weekly reports --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-slate-800">Reports</h2>
                    <a href="{{ route('reports.index') }}"
                        class="text-sm font-medium text-blue-600 hover:text-blue-700">
                        View All History
                    </a>
                </div>

                @php
                    $statusStyles = [
                        'PENDING' => 'bg-amber-50 text-amber-600',
                        'APPROVED' => 'bg-emerald-50 text-emerald-600',
                        'NEEDS_REVISION' => 'bg-rose-50 text-rose-500',
                        'REJECTED' => 'bg-rose-100 text-rose-700',
                    ];
                @endphp

                @if ($weeklyReports->isEmpty())
                    <p class="text-sm text-slate-400 py-6 text-center">No reports submitted yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                                    <th class="py-2 font-medium">Week</th>
                                    <th class="py-2 font-medium">Period</th>
                                    <th class="py-2 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($weeklyReports as $report)
                                    <tr>
                                        <td class="py-3 font-medium text-slate-700">{{ $report['week'] }}</td>
                                        <td class="py-3 text-slate-500">{{ $report['period'] }}</td>
                                        <td class="py-3">
                                            <span
                                                class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $statusStyles[$report['status']] ?? 'bg-slate-50 text-slate-500' }}">
                                                {{ $report['status'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- ---------- RIGHT COLUMN ---------- --}}
        <div class="space-y-6">

            {{-- Internship lifecycle --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-800 mb-5">Internship Lifecycle</h2>

                <ol class="relative border-l border-slate-100 pl-6 space-y-6">
                    @foreach ($lifecycleSteps as $step)
                        <li class="relative">
                            <span
                                class="absolute -left-[29px] top-0.5 w-5 h-5 rounded-full flex items-center justify-center
                                    {{ $step['state'] === 'done' ? 'bg-blue-600' : ($step['state'] === 'current' ? 'bg-blue-600' : 'bg-slate-200') }}">
                                @if ($step['state'] === 'done')
                                    <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                @else
                                    <span class="w-2 h-2 rounded-full bg-white"></span>
                                @endif
                            </span>
                            <p
                                class="text-sm font-semibold {{ $step['state'] === 'upcoming' ? 'text-slate-400' : 'text-slate-800' }}">
                                {{ $step['title'] }}
                            </p>
                            <p
                                class="text-xs {{ $step['state'] === 'current' ? 'text-blue-500' : 'text-slate-400' }} mt-0.5">
                                {{ $step['desc'] }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            </div>

            {{-- Key contacts --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-800 mb-4">Key Contacts</h2>

                @if (empty($keyContacts))
                    <p class="text-sm text-slate-400 py-4 text-center">No contacts assigned yet.</p>
                @else
                    <div class="space-y-4">
                        @foreach ($keyContacts as $contact)
                            <div class="flex items-center gap-3">
                                <img src="https://ui-avatars.com/api/?name={{ $contact['avatar'] }}&background=e2e8f0&color=334155"
                                    alt="{{ $contact['name'] }}" class="w-10 h-10 rounded-full object-cover shrink-0">
                                <div class="min-w-0 flex-1">
                                    <p class="text-[10px] font-semibold text-blue-500 tracking-wide">{{ $contact['tag'] }}</p>
                                    <p class="text-sm font-semibold text-slate-800 truncate">{{ $contact['name'] }}</p>
                                    <p class="text-xs text-slate-400 truncate">{{ $contact['role'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-student-dashboard-layout>