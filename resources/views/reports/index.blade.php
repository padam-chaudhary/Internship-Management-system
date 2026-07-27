<x-dashboard-layout title="Weekly Reports">

    <x-slot:headerActions>
        <button class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            New Report
        </button>
    </x-slot:headerActions>

    @php
        $totalReports = $totalReports ?? 12;
        $newThisMonth = $newThisMonth ?? 2;
        $totalProgress = $totalProgress ?? 60;

        $pendingCount = $pendingCount ?? 2;
        $avgWait = $avgWait ?? 3;
        $latestSubmitted = $latestSubmitted ?? 'Week 11 submitted';

        $completionRate = $completionRate ?? 92;
        $completionDelta = $completionDelta ?? 5;

        $submissions = $submissions ?? [
            ['week' => 'Week 12', 'range' => 'Mar 18 - Mar 24, 2024', 'submitted' => 'Mar 24, 2024', 'status' => 'PENDING'],
            ['week' => 'Week 11', 'range' => 'Mar 11 - Mar 17, 2024', 'submitted' => 'Mar 17, 2024', 'status' => 'APPROVED'],
            ['week' => 'Week 10', 'range' => 'Mar 04 - Mar 10, 2024', 'submitted' => 'Mar 10, 2024', 'status' => 'NEEDS_REVISION'],
            ['week' => 'Week 09', 'range' => 'Feb 26 - Mar 03, 2024', 'submitted' => 'Mar 03, 2024', 'status' => 'APPROVED'],
        ];

        $statusStyles = [
            'PENDING'         => 'bg-amber-50 text-amber-600',
            'APPROVED'        => 'bg-emerald-50 text-emerald-600',
            'NEEDS_REVISION'  => 'bg-rose-50 text-rose-500',
        ];
        $statusLabels = [
            'PENDING'        => 'Pending',
            'APPROVED'       => 'Approved',
            'NEEDS_REVISION' => 'Needs Revision',
        ];
    @endphp

    <div class="space-y-6">

        {{-- Stat cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <div class="flex items-start justify-between">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Total Reports</p>
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <p class="text-sm mt-2">
                    <span class="text-2xl font-bold text-slate-800">{{ $totalReports }}</span>
                    <span class="text-emerald-600 font-medium ml-1">+{{ $newThisMonth }} this month</span>
                </p>
                <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden mt-4">
                    <div class="h-full rounded-full bg-blue-600" style="width: {{ $totalProgress }}%"></div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <div class="flex items-start justify-between">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Pending Review</p>
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l2.5 2.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <p class="text-sm mt-2">
                    <span class="text-2xl font-bold text-slate-800">{{ sprintf('%02d', $pendingCount) }}</span>
                    <span class="text-slate-400 font-medium ml-1">Avg. {{ $avgWait }} day wait</span>
                </p>
                <p class="text-xs text-amber-600 font-medium mt-4 flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    Latest: {{ $latestSubmitted }}
                </p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <div class="flex items-start justify-between">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Completion Rate</p>
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <p class="text-sm mt-2">
                    <span class="text-2xl font-bold text-slate-800">{{ $completionRate }}%</span>
                    <span class="text-emerald-600 font-medium ml-1">+{{ $completionDelta }}% progress</span>
                </p>
                <div class="flex -space-x-2 mt-4">
                    @foreach (['bg-blue-400','bg-purple-400','bg-emerald-400'] as $color)
                        <div class="w-7 h-7 rounded-full {{ $color }} border-2 border-white"></div>
                    @endforeach
                    <div class="w-7 h-7 rounded-full bg-slate-100 border-2 border-white flex items-center justify-center text-[10px] font-semibold text-slate-500">
                        &hellip;
                    </div>
                </div>
            </div>
        </div>

        {{-- Submission history --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <h2 class="font-semibold text-slate-800">Submission History</h2>
                <div class="flex items-center gap-2">
                    <div class="relative">
                        <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text" placeholder="Search reports..."
                               class="pl-9 pr-3 py-2 text-sm rounded-lg border border-slate-200 bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white w-48">
                    </div>
                    <button class="w-9 h-9 flex items-center justify-center rounded-lg border border-slate-200 text-slate-400 hover:bg-slate-50">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18M6 8h12M9 12h6M11 16h2" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                            <th class="py-2 font-medium">Week</th>
                            <th class="py-2 font-medium">Date Range</th>
                            <th class="py-2 font-medium">Submission Date</th>
                            <th class="py-2 font-medium">Status</th>
                            <th class="py-2 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($submissions as $s)
                            <tr>
                                <td class="py-3">
                                    <a href="#" class="font-medium text-blue-600 hover:text-blue-700">{{ $s['week'] }}</a>
                                </td>
                                <td class="py-3 text-slate-500">{{ $s['range'] }}</td>
                                <td class="py-3 text-slate-500">{{ $s['submitted'] }}</td>
                                <td class="py-3">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full {{ $statusStyles[$s['status']] ?? 'bg-slate-50 text-slate-500' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ str_replace('text-', 'bg-', explode(' ', $statusStyles[$s['status']] ?? '')[1] ?? 'bg-slate-400') }}"></span>
                                        {{ $statusLabels[$s['status']] ?? $s['status'] }}
                                    </span>
                                </td>
                                <td class="py-3 text-right">
                                    @if ($s['status'] === 'PENDING')
                                        <a href="#" class="text-slate-500 hover:text-slate-700 text-sm font-medium mr-4">View</a>
                                        <a href="#" class="text-blue-600 hover:text-blue-700 text-sm font-medium">Edit</a>
                                    @elseif ($s['status'] === 'NEEDS_REVISION')
                                        <div class="flex flex-col items-end gap-0.5">
                                            <a href="#" class="text-rose-600 hover:text-rose-700 text-sm font-semibold">Edit Now</a>
                                            <a href="#" class="text-blue-600 hover:text-blue-700 text-xs font-medium">View Feedback</a>
                                        </div>
                                    @else
                                        <a href="#" class="text-slate-500 hover:text-slate-700 text-sm font-medium">View</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between mt-6 pt-4 border-t border-slate-100">
                <p class="text-xs text-slate-400">Showing {{ count($submissions) }} of {{ $totalReports }} reports</p>
                <div class="flex items-center gap-1">
                    <button class="w-7 h-7 flex items-center justify-center rounded-lg text-slate-400 hover:bg-slate-50">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <button class="w-7 h-7 flex items-center justify-center rounded-lg bg-blue-600 text-white text-xs font-semibold">1</button>
                    <button class="w-7 h-7 flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-50 text-xs font-medium">2</button>
                    <button class="w-7 h-7 flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-50 text-xs font-medium">3</button>
                    <button class="w-7 h-7 flex items-center justify-center rounded-lg text-slate-400 hover:bg-slate-50">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-dashboard-layout>