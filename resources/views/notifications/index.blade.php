<x-dashboard-layout title="Notifications Center">

    @php
        $unreadCount = $unreadCount ?? 7;

        $filters = $filters ?? ['All', 'Unread', 'Approvals', 'Deadlines'];
        $activeFilter = $activeFilter ?? 'All';

        $today = $todayNotifications ?? [
            [
                'type' => 'success',
                'title' => 'Report Approved',
                'desc' => 'Your "Mid-Term Progress Report" has been reviewed and approved by Supervisor Mark Stevens at TechSolutions Inc.',
                'time' => '2 mins ago',
                'unread' => true,
                'actions' => [
                    ['label' => 'View Report', 'style' => 'primary'],
                    ['label' => 'Dismiss', 'style' => 'secondary'],
                ],
            ],
            [
                'type' => 'deadline',
                'title' => 'Deadline Reminder',
                'desc' => 'The deadline for uploading your "Monthly Attendance Sheet" is today at 11:59 PM. Please ensure all signatures are present.',
                'time' => '1 hour ago',
                'unread' => true,
                'actions' => [
                    ['label' => 'Upload Now', 'style' => 'danger'],
                ],
            ],
        ];

        $yesterday = $yesterdayNotifications ?? [
            [
                'type' => 'document',
                'title' => 'New Document Available',
                'desc' => 'The University Placement Office has uploaded a new template: "Insurance Liability Waiver 2024".',
                'time' => 'Yesterday, 4:15 PM',
            ],
            [
                'type' => 'evaluation',
                'title' => 'New Evaluation Received',
                'desc' => 'A supervisor evaluation form has been submitted for your CS402 Internship course.',
                'time' => 'Oct 12, 10:30 AM',
            ],
        ];
    @endphp

    <div class="space-y-6">

        {{-- Unread alerts + filters --}}
        <div class="flex flex-col md:flex-row gap-4">
            <div class="bg-blue-600 rounded-2xl p-6 text-white md:w-56 shrink-0">
                <p class="text-[11px] font-semibold tracking-widest text-blue-200 uppercase">Unread Alerts</p>
                <p class="text-4xl font-bold mt-2">{{ sprintf('%02d', $unreadCount) }}</p>
            </div>

            <div class="flex-1 bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2">
                    @foreach ($filters as $filter)
                        <button class="text-sm font-medium px-4 py-2 rounded-lg border transition
                            {{ $filter === $activeFilter ? 'bg-blue-50 border-blue-200 text-blue-600' : 'bg-white border-slate-200 text-slate-500 hover:bg-slate-50' }}">
                            {{ $filter }}
                        </button>
                    @endforeach
                </div>
                <a href="#" class="inline-flex items-center gap-1.5 text-sm font-medium text-blue-600 hover:text-blue-700 whitespace-nowrap">
                    Mark all as read
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </a>
            </div>
        </div>

        {{-- Today --}}
        <div>
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-3">Today</p>
            <div class="space-y-3">
                @foreach ($today as $n)
                    @php
                        $borderColor = $n['type'] === 'success' ? 'border-l-emerald-500' : 'border-l-rose-500';
                        $iconBg = $n['type'] === 'success' ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600';
                    @endphp
                    <div class="bg-white rounded-2xl border border-slate-200 border-l-4 {{ $borderColor }} p-5">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 {{ $iconBg }}">
                                @if ($n['type'] === 'success')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                @else
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="5" width="18" height="16" rx="2" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 3v4M8 3v4M3 10h18" />
                                    </svg>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <p class="text-sm font-semibold text-slate-800">{{ $n['title'] }}</p>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="text-xs text-slate-400 whitespace-nowrap">{{ $n['time'] }}</span>
                                        @if ($n['unread'])
                                            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                        @endif
                                    </div>
                                </div>
                                <p class="text-sm text-slate-500 mt-1">{{ $n['desc'] }}</p>

                                <div class="flex items-center gap-2 mt-3">
                                    @foreach ($n['actions'] as $action)
                                        @if ($action['style'] === 'primary')
                                            <button class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-1.5 rounded-lg transition">
                                                {{ $action['label'] }}
                                            </button>
                                        @elseif ($action['style'] === 'danger')
                                            <button class="bg-rose-500 hover:bg-rose-600 text-white text-xs font-semibold px-4 py-1.5 rounded-lg transition">
                                                {{ $action['label'] }}
                                            </button>
                                        @else
                                            <button class="border border-slate-200 text-slate-600 text-xs font-semibold px-4 py-1.5 rounded-lg hover:bg-slate-50 transition">
                                                {{ $action['label'] }}
                                            </button>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Yesterday --}}
        <div>
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-3">Yesterday</p>
            <div class="space-y-1">
                @foreach ($yesterday as $n)
                    <div class="flex items-start gap-4 px-2 py-3 rounded-xl hover:bg-white transition">
                        <div class="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center shrink-0 text-slate-400">
                            @if ($n['type'] === 'document')
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4-.8L3 20l1.3-3.9A7.93 7.93 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                </svg>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-3">
                                <p class="text-sm font-medium text-slate-700">{{ $n['title'] }}</p>
                                <span class="text-xs text-slate-400 whitespace-nowrap">{{ $n['time'] }}</span>
                            </div>
                            <p class="text-sm text-slate-500 mt-0.5">{{ $n['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-dashboard-layout>