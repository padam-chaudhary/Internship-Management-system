{{-- Save as: resources/views/dashboard.blade.php --}}
<x-dashboard-layout>

    <x-slot:headerActions>
        <button class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            New Report
        </button>
    </x-slot:headerActions>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- ---------- LEFT / CENTER COLUMN ---------- --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Placement status --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium text-slate-400 uppercase tracking-wide">Placement Status</p>
                        <p class="text-slate-800 font-semibold mt-1">
                            {{ $internship->position ?? 'Software Engineering Intern' }}
                            <span class="text-slate-400 font-normal">@</span>
                            {{ $internship->company ?? 'TechCore Systems' }}
                        </p>
                    </div>
                    <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full">
                        {{ $internship->status ?? 'ACTIVE' }}
                    </span>
                </div>

                <div class="mt-6">
                    <div class="flex items-center justify-between text-xs font-medium text-slate-500 mb-2">
                        <span>Program Completion</span>
                        <span>{{ $internship->completion ?? 65 }}%</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-blue-600" style="width: {{ $internship->completion ?? 65 }}%"></div>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-4 mt-6 pt-6 border-t border-slate-100">
                    <div>
                        <p class="text-xs text-slate-400 uppercase tracking-wide">Start Date</p>
                        <p class="text-sm font-semibold text-slate-700 mt-1">{{ $internship->start_date ?? 'Jan 15, 2024' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 uppercase tracking-wide">End Date</p>
                        <p class="text-sm font-semibold text-slate-700 mt-1">{{ $internship->end_date ?? 'Jul 15, 2024' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 uppercase tracking-wide">Remaining</p>
                        <p class="text-sm font-semibold text-slate-700 mt-1">{{ $internship->remaining ?? '12 Weeks' }}</p>
                    </div>
                </div>
            </div>

            {{-- Weekly reports --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-slate-800">Weekly Reports</h2>
                    <a href="{{ Route::has('reports.index') ? route('reports.index') : '#' }}"
                       class="text-sm font-medium text-blue-600 hover:text-blue-700">
                        View All History
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                                <th class="py-2 font-medium">Week</th>
                                <th class="py-2 font-medium">Period</th>
                                <th class="py-2 font-medium">Status</th>
                                <th class="py-2 font-medium text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @php
                                $reports = $weeklyReports ?? [
                                    ['week' => 'Week 14', 'period' => 'Apr 15 - Apr 19', 'status' => 'PENDING'],
                                    ['week' => 'Week 13', 'period' => 'Apr 08 - Apr 12', 'status' => 'APPROVED'],
                                    ['week' => 'Week 12', 'period' => 'Apr 01 - Apr 05', 'status' => 'APPROVED'],
                                ];
                                $statusStyles = [
                                    'PENDING'  => 'bg-amber-50 text-amber-600',
                                    'APPROVED' => 'bg-emerald-50 text-emerald-600',
                                    'REJECTED' => 'bg-rose-50 text-rose-600',
                                ];
                            @endphp

                            @foreach ($reports as $report)
                                <tr>
                                    <td class="py-3 font-medium text-slate-700">{{ $report['week'] }}</td>
                                    <td class="py-3 text-slate-500">{{ $report['period'] }}</td>
                                    <td class="py-3">
                                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $statusStyles[$report['status']] ?? 'bg-slate-50 text-slate-500' }}">
                                            {{ $report['status'] }}
                                        </span>
                                    </td>
                                    <td class="py-3 text-right">
                                        @if ($report['status'] === 'PENDING')
                                            <button class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-1.5 rounded-lg transition">
                                                Submit
                                            </button>
                                        @else
                                            <button class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-blue-600 hover:bg-blue-50">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ---------- RIGHT COLUMN ---------- --}}
        <div class="space-y-6">

            {{-- Internship lifecycle --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-800 mb-5">Internship Lifecycle</h2>

                @php
                    $lifecycle = $lifecycleSteps ?? [
                        ['title' => 'Application & Approval', 'desc' => 'Successfully completed on Dec 12, 2023', 'state' => 'done'],
                        ['title' => 'Onboarding', 'desc' => 'Orientation and system access granted', 'state' => 'done'],
                        ['title' => 'In Progress', 'desc' => 'Week 14 of 24 currently active', 'state' => 'current'],
                        ['title' => 'Final Evaluation', 'desc' => 'Scheduled for July 2024', 'state' => 'upcoming'],
                        ['title' => 'Completion', 'desc' => 'Certification issuance', 'state' => 'upcoming'],
                    ];
                @endphp

                <ol class="relative border-l border-slate-100 pl-6 space-y-6">
                    @foreach ($lifecycle as $step)
                        <li class="relative">
                            <span class="absolute -left-[29px] top-0.5 w-5 h-5 rounded-full flex items-center justify-center
                                {{ $step['state'] === 'done' ? 'bg-blue-600' : ($step['state'] === 'current' ? 'bg-blue-600' : 'bg-slate-200') }}">
                                @if ($step['state'] === 'done')
                                    <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                @else
                                    <span class="w-2 h-2 rounded-full bg-white"></span>
                                @endif
                            </span>
                            <p class="text-sm font-semibold {{ $step['state'] === 'upcoming' ? 'text-slate-400' : 'text-slate-800' }}">
                                {{ $step['title'] }}
                            </p>
                            <p class="text-xs {{ $step['state'] === 'current' ? 'text-blue-500' : 'text-slate-400' }} mt-0.5">
                                {{ $step['desc'] }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            </div>

            {{-- Key contacts --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-800 mb-4">Key Contacts</h2>

                @php
                    $contacts = $keyContacts ?? [
                        ['name' => 'Dr. Sarah Jenkins', 'role' => 'Engineering Lead', 'tag' => 'SUPERVISOR', 'avatar' => 'Sarah+Jenkins'],
                        ['name' => 'Prof. Marcus Chen', 'role' => 'Faculty of CS', 'tag' => 'ACADEMIC MENTOR', 'avatar' => 'Marcus+Chen'],
                    ];
                @endphp

                <div class="space-y-4">
                    @foreach ($contacts as $contact)
                        <div class="flex items-center gap-3">
                            <img src="https://ui-avatars.com/api/?name={{ $contact['avatar'] }}&background=e2e8f0&color=334155"
                                 alt="{{ $contact['name'] }}" class="w-10 h-10 rounded-full object-cover shrink-0">
                            <div class="min-w-0 flex-1">
                                <p class="text-[10px] font-semibold text-blue-500 tracking-wide">{{ $contact['tag'] }}</p>
                                <p class="text-sm font-semibold text-slate-800 truncate">{{ $contact['name'] }}</p>
                                <p class="text-xs text-slate-400 truncate">{{ $contact['role'] }}</p>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <button class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:bg-slate-50 hover:text-blue-600">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </button>
                                <button class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:bg-slate-50 hover:text-blue-600">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.05 11.05 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-dashboard-layout>