{{-- Save as: resources/views/internship/index.blade.php --}}
<x-dashboard-layout>

    @php
        $company     = $internship->company ?? 'TechCore Systems';
        $position    = $internship->position ?? 'Software Engineering Intern';
        $department  = $internship->department ?? 'Engineering Department';
        $completion  = $internship->completion ?? 65;
        $daysLeft    = $internship->days_remaining ?? 42;

        $lifecycle = $lifecycleSteps ?? [
            ['title' => 'Application & Approval', 'date' => 'Sept 12, 2023', 'state' => 'done'],
            ['title' => 'Onboarding', 'date' => 'Oct 01, 2023', 'state' => 'done'],
            ['title' => 'In Progress', 'date' => 'Started Oct 15', 'state' => 'current'],
            ['title' => 'Final Evaluation', 'date' => 'Scheduled Jan 20', 'state' => 'upcoming'],
        ];

        $reports = $weeklyReports ?? [
            ['week' => 'Week 10 (Current)', 'period' => 'Dec 11 - Dec 17, 2023', 'status' => 'PENDING'],
            ['week' => 'Week 09', 'period' => 'Dec 04 - Dec 10, 2023', 'status' => 'APPROVED'],
            ['week' => 'Week 08', 'period' => 'Nov 27 - Dec 03, 2023', 'status' => 'APPROVED'],
        ];
        $statusStyles = [
            'PENDING'  => 'bg-amber-50 text-amber-600',
            'APPROVED' => 'bg-emerald-50 text-emerald-600',
            'REJECTED' => 'bg-rose-50 text-rose-600',
        ];

        $contacts = $keyContacts ?? [
            ['name' => 'Sarah Jenkins', 'role' => 'Company Supervisor', 'avatar' => 'Sarah+Jenkins', 'actions' => ['Email', 'Call']],
            ['name' => 'Dr. Robert Chen', 'role' => 'Academic Mentor', 'avatar' => 'Robert+Chen', 'actions' => ['Email', 'Office Hours']],
        ];
    @endphp

    <div class="space-y-6">

        {{-- ---------- Placement + Days Remaining ---------- --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Placement card --}}
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 rounded-xl bg-blue-50 flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7h-3V6a3 3 0 00-3-3h-4a3 3 0 00-3 3v1H4a1 1 0 00-1 1v11a2 2 0 002 2h14a2 2 0 002-2V8a1 1 0 00-1-1zM9 6a1 1 0 011-1h4a1 1 0 011 1v1H9V6z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-slate-800 font-semibold text-lg">{{ $company }}</h2>
                            <p class="text-sm text-blue-600 font-medium mt-0.5">{{ $position }} &bull; {{ $department }}</p>
                        </div>
                    </div>
                    <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full whitespace-nowrap">
                        Active Placement
                    </span>
                </div>

                <div class="mt-6">
                    <div class="flex items-center justify-between text-xs font-medium text-slate-500 mb-2">
                        <span>Program Completion</span>
                        <span>{{ $completion }}%</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-blue-600" style="width: {{ $completion }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Days remaining card --}}
            <div class="bg-blue-600 rounded-2xl p-6 text-white flex flex-col justify-between relative overflow-hidden">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-blue-300/60 absolute top-6 right-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <rect x="3" y="5" width="18" height="16" rx="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 3v4M8 3v4M3 10h18" />
                </svg>

                <div>
                    <p class="text-[11px] font-semibold tracking-widest text-blue-200 uppercase">Days Remaining</p>
                    <p class="text-4xl font-bold mt-2">{{ $daysLeft }} Days</p>
                </div>

                <a href="#" class="mt-8 inline-flex items-center gap-1.5 text-sm font-medium text-white/90 hover:text-white transition">
                    View Calendar
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                    </svg>
                </a>
            </div>
        </div>

        {{-- ---------- Internship Lifecycle (horizontal) ---------- --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <h2 class="font-semibold text-slate-800 mb-8">Internship Lifecycle</h2>

            <div class="flex items-start">
                @foreach ($lifecycle as $step)
                    <div class="flex flex-col items-center text-center flex-1 px-2">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center shrink-0
                            {{ $step['state'] === 'upcoming' ? 'bg-slate-100 text-slate-400' : 'bg-blue-600 text-white' }}">
                            @if ($step['state'] === 'done')
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            @elseif ($step['state'] === 'current')
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l2.5 2.5" />
                                    <circle cx="12" cy="12" r="9" stroke-linecap="round" />
                                </svg>
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v18M5 4h11l-2 3 2 3H5" />
                                </svg>
                            @endif
                        </div>
                        <p class="mt-3 text-sm font-semibold {{ $step['state'] === 'upcoming' ? 'text-slate-400' : ($step['state'] === 'current' ? 'text-blue-600' : 'text-slate-800') }}">
                            {{ $step['title'] }}
                        </p>
                        <p class="text-xs text-slate-400 mt-0.5">{{ $step['date'] }}</p>
                    </div>

                    @if (!$loop->last)
                        <div class="flex-1 h-0.5 mt-[18px] {{ $step['state'] === 'done' ? 'bg-blue-600' : 'bg-slate-200' }}"></div>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- ---------- Weekly Reports + Key Contacts ---------- --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Weekly reports --}}
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-slate-800">Weekly Reports</h2>
                    <a href="{{ Route::has('reports.index') ? route('reports.index') : '#' }}"
                       class="inline-flex items-center gap-1 text-sm font-medium text-blue-600 hover:text-blue-700">
                        View All
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17L7 7m0 0v7m0-7h7" />
                        </svg>
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-slate-400 uppercase tracking-wide bg-slate-50">
                                <th class="py-2.5 px-3 font-medium rounded-l-lg">Week Period</th>
                                <th class="py-2.5 px-3 font-medium">Status</th>
                                <th class="py-2.5 px-3 font-medium rounded-r-lg">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($reports as $report)
                                <tr>
                                    <td class="py-3 px-3">
                                        <p class="font-medium text-slate-700">{{ $report['week'] }}</p>
                                        <p class="text-xs text-slate-400">{{ $report['period'] }}</p>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $statusStyles[$report['status']] ?? 'bg-slate-50 text-slate-500' }}">
                                            {{ ucfirst(strtolower($report['status'])) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">
                                        @if ($report['status'] === 'PENDING')
                                            <button class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-1.5 rounded-lg transition">
                                                Submit
                                            </button>
                                        @else
                                            <a href="#" class="text-blue-600 hover:text-blue-700 text-sm font-medium">View Report</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Key contacts --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-800 mb-4">Key Contacts</h2>

                <div class="space-y-4">
                    @foreach ($contacts as $contact)
                        <div class="border border-slate-100 rounded-xl p-4">
                            <div class="flex items-center gap-3">
                                <img src="https://ui-avatars.com/api/?name={{ urlencode($contact['avatar']) }}&background=e2e8f0&color=334155"
                                     alt="{{ $contact['name'] }}" class="w-10 h-10 rounded-full object-cover shrink-0">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-800 truncate">{{ $contact['name'] }}</p>
                                    <p class="text-xs text-blue-600 truncate">{{ $contact['role'] }}</p>
                                </div>
                            </div>

                            <div class="flex gap-2 mt-3">
                                @foreach ($contact['actions'] as $action)
                                    <button class="flex-1 inline-flex items-center justify-center gap-1.5 text-xs font-medium text-slate-600 border border-slate-200 rounded-lg px-3 py-1.5 hover:bg-slate-50 transition">
                                        @if ($action === 'Email')
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                            </svg>
                                        @elseif ($action === 'Call')
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.05 11.05 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                            </svg>
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        @endif
                                        {{ $action }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    </div>
</x-dashboard-layout>