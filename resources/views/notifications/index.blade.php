<x-student-dashboard-layout title="Notifications Center">

    @php
        $typeStyles = [
            'submission' => ['border' => 'border-l-emerald-500', 'icon_bg' => 'bg-emerald-50 text-emerald-600', 'icon' => 'check'],
            'placement'  => ['border' => 'border-l-blue-500',    'icon_bg' => 'bg-blue-50 text-blue-600',    'icon' => 'briefcase'],
            'deadline'   => ['border' => 'border-l-rose-500',    'icon_bg' => 'bg-rose-50 text-rose-600',    'icon' => 'calendar'],
            'message'    => ['border' => 'border-l-violet-500',  'icon_bg' => 'bg-violet-50 text-violet-600', 'icon' => 'chat'],
            'system'     => ['border' => 'border-l-slate-400',   'icon_bg' => 'bg-slate-100 text-slate-500', 'icon' => 'bell'],
        ];

        $icons = [
            'check'     => 'M5 13l4 4L19 7',
            'briefcase' => 'M20 7h-3V6a3 3 0 00-3-3h-4a3 3 0 00-3 3v1H4a1 1 0 00-1 1v11a2 2 0 002 2h14a2 2 0 002-2V8a1 1 0 00-1-1zM9 6a1 1 0 011-1h4a1 1 0 011 1v1H9V6z',
            'calendar'  => 'M16 3v4M8 3v4M3 10h18M5 5h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z',
            'chat'      => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4-.8L3 20l1.3-3.9A7.96 7.96 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
            'bell'      => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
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
                        <a href="{{ route('notifications.index', ['filter' => $filter]) }}"
                           class="text-sm font-medium px-4 py-2 rounded-lg border transition
                               {{ $filter === $activeFilter ? 'bg-blue-50 border-blue-200 text-blue-600' : 'bg-white border-slate-200 text-slate-500 hover:bg-slate-50' }}">
                            {{ $filter }}
                        </a>
                    @endforeach
                </div>

                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.readAll') }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="inline-flex items-center gap-1.5 text-sm font-medium text-blue-600 hover:text-blue-700 whitespace-nowrap">
                            Mark all as read
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if ($todayNotifications->isEmpty() && $yesterdayNotifications->isEmpty() && $earlierNotifications->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
                <p class="text-sm text-slate-500">No notifications{{ $activeFilter !== 'All' ? ' matching "'.$activeFilter.'"' : '' }} yet.</p>
            </div>
        @endif

        {{-- Today --}}
        @if ($todayNotifications->isNotEmpty())
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-3">Today</p>
                <div class="space-y-3">
                    @foreach ($todayNotifications as $n)
                        @php $style = $typeStyles[$n->type] ?? $typeStyles['system']; @endphp
                        <div class="bg-white rounded-2xl border border-slate-200 border-l-4 {{ $style['border'] }} p-5">
                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 {{ $style['icon_bg'] }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$style['icon']] }}" />
                                    </svg>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-3">
                                        <p class="text-sm font-semibold text-slate-800">{{ $n->title }}</p>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span class="text-xs text-slate-400 whitespace-nowrap">{{ $n->created_at->diffForHumans() }}</span>
                                            @if (! $n->read_at)
                                                <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($n->body)
                                        <p class="text-sm text-slate-500 mt-1">{{ $n->body }}</p>
                                    @endif

                                    <div class="flex items-center gap-2 mt-3">
                                        @if ($n->related_url)
                                            <a href="{{ $n->related_url }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-1.5 rounded-lg transition">
                                                View
                                            </a>
                                        @endif
                                        @if (! $n->read_at)
                                            <form method="POST" action="{{ route('notifications.read', $n) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="border border-slate-200 text-slate-600 text-xs font-semibold px-4 py-1.5 rounded-lg hover:bg-slate-50 transition">
                                                    Dismiss
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Yesterday --}}
        @if ($yesterdayNotifications->isNotEmpty())
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-3">Yesterday</p>
                <div class="space-y-1">
                    @foreach ($yesterdayNotifications as $n)
                        @php $style = $typeStyles[$n->type] ?? $typeStyles['system']; @endphp
                        <a href="{{ $n->related_url ?? '#' }}" class="flex items-start gap-4 px-2 py-3 rounded-xl hover:bg-white transition">
                            <div class="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center shrink-0 text-slate-400">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$style['icon']] }}" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <p class="text-sm font-medium text-slate-700">{{ $n->title }}</p>
                                    <span class="text-xs text-slate-400 whitespace-nowrap">{{ $n->created_at->format('M d, g:i A') }}</span>
                                </div>
                                @if ($n->body)
                                    <p class="text-sm text-slate-500 mt-0.5">{{ $n->body }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Earlier --}}
        @if ($earlierNotifications->isNotEmpty())
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-3">Earlier</p>
                <div class="space-y-1">
                    @foreach ($earlierNotifications as $n)
                        @php $style = $typeStyles[$n->type] ?? $typeStyles['system']; @endphp
                        <a href="{{ $n->related_url ?? '#' }}" class="flex items-start gap-4 px-2 py-3 rounded-xl hover:bg-white transition">
                            <div class="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center shrink-0 text-slate-400">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$style['icon']] }}" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <p class="text-sm font-medium text-slate-700">{{ $n->title }}</p>
                                    <span class="text-xs text-slate-400 whitespace-nowrap">{{ $n->created_at->format('M d, Y') }}</span>
                                </div>
                                @if ($n->body)
                                    <p class="text-sm text-slate-500 mt-0.5">{{ $n->body }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-student-dashboard-layout>