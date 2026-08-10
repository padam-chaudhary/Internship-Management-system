@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'IMS') }}{{ $title ? ' - '.$title : ' - Student' }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
    <div
        x-data="{ collapsed: false, mobileOpen: false }"
        class="min-h-screen bg-[#f4f6fb] flex"
    >
        {{-- Mobile overlay --}}
        <div
            x-show="mobileOpen"
            x-transition.opacity
            @click="mobileOpen = false"
            class="fixed inset-0 bg-black/40 z-30 md:hidden"
            style="display: none;"
        ></div>

        {{-- ===================== SIDEBAR ===================== --}}
        <aside
            :class="[collapsed ? 'md:w-20' : 'md:w-64', mobileOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0']"
            class="w-64 bg-[#131a2b] text-slate-300 flex flex-col shrink-0 fixed md:static inset-y-0 left-0 z-40 transition-all duration-300 ease-in-out"
        >
            {{-- Logo + collapse toggle --}}
            <div class="flex items-center gap-3 px-6 py-6" :class="{ 'md:px-0 md:justify-center': collapsed }">
                
                <span class="text-white font-semibold text-lg whitespace-nowrap" x-show="!collapsed" x-transition>IMS Dashboard</span>

                <button
                    @click="collapsed = !collapsed"
                    class="hidden md:flex w-8 h-8 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:bg-white/5 hover:text-white transition"
                    :class="collapsed ? '' : 'ml-auto'"
                    aria-label="Toggle sidebar"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <button
                    @click="mobileOpen = false"
                    class="ml-auto md:hidden w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:bg-white/5 hover:text-white transition"
                    aria-label="Close sidebar"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Profile summary card --}}
            <div class="mx-4 mb-6 p-4 rounded-xl bg-white/5 flex items-center gap-3" :class="{ 'md:mx-2 md:px-2 md:justify-center': collapsed }">
                <img src="{{ auth()->user()->profile_photo_path ? asset('storage/'.auth()->user()->profile_photo_path) : 'https://ui-avatars.com/api/?name='.urlencode(auth()->user()->name ?? 'Student').'&background=2563eb&color=fff' }}"
                     alt="{{ auth()->user()->name ?? 'Student' }}" class="w-11 h-11 rounded-full object-cover shrink-0">
                <div class="min-w-0" x-show="!collapsed" x-transition>
                    <p class="text-white font-medium truncate">{{ auth()->user()->name ?? 'Student' }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ $studentProgram ?? auth()->user()->student?->program ?? 'Computer Science Student' }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ $studentYear ?? 'Year 3' }}</p>
                </div>
            </div>

            {{-- Nav — real routes, active state from current route --}}
            <nav class="flex-1 px-3 space-y-1 overflow-y-auto">
                @php
                    $navItems = [
                        ['route' => 'dashboard',        'label' => 'Dashboard',        'icon' => 'M3 3h8v8H3V3zm10 0h8v5h-8V3zM3 13h8v8H3v-8zm10 3h8v5h-8v-5z'],
                        ['route' => 'internship.index',  'label' => 'My Internship',    'icon' => 'M20 7h-3V6a3 3 0 00-3-3h-4a3 3 0 00-3 3v1H4a1 1 0 00-1 1v11a2 2 0 002 2h14a2 2 0 002-2V8a1 1 0 00-1-1zM9 6a1 1 0 011-1h4a1 1 0 011 1v1H9V6z'],
                        ['route' => 'reports.index',     'label' => 'Weekly Reports',   'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                        ['route' => 'documents.index',   'label' => 'Documents',        'icon' => 'M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z'],
                        ['route' => 'feedback.index',    'label' => 'Feedback',         'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4-.8L3 20l1.3-3.9A7.96 7.96 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
                        ['route' => 'notifications.index', 'label' => 'Notifications', 'icon' => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', 'badge' => $unreadNotifications ?? null],
                        ['route' => 'profile.edit',      'label' => 'Profile',          'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                    ];
                @endphp

                @foreach ($navItems as $item)
                    @php $isActive = Route::has($item['route']) && request()->routeIs($item['route']); @endphp
                    <a
                        href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                        :class="collapsed ? 'md:justify-center md:px-0' : ''"
                        :title="collapsed ? '{{ $item['label'] }}' : ''"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ $isActive ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                        </svg>
                        <span class="flex-1 text-left" x-show="!collapsed" x-transition>{{ $item['label'] }}</span>
                        @if (!empty($item['badge']))
                            <span class="w-5 h-5 flex items-center justify-center text-[10px] font-semibold rounded-full bg-rose-500 text-white" x-show="!collapsed" x-transition>
                                {{ $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>

            {{-- Logout --}}
            <div class="px-3 pb-6 pt-2 border-t border-white/5 mt-2">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            :class="collapsed ? 'md:justify-center md:px-0' : ''"
                            :title="collapsed ? 'Logout' : ''"
                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-rose-400 hover:bg-white/5 hover:text-rose-300 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span x-show="!collapsed" x-transition>Logout</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- ===================== MAIN ===================== --}}
        <div class="flex-1 min-w-0 flex flex-col">

            <header class="flex items-center justify-between gap-4 px-4 md:px-8 py-4 bg-white border-b border-slate-200">
                <div class="flex items-center gap-3">
                    <button
                        @click="mobileOpen = true"
                        class="md:hidden w-9 h-9 flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 transition"
                        aria-label="Open sidebar"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <span class="text-sm font-medium text-blue-600">{{ $title ?? 'IMS Dashboard' }}</span>
                </div>

                <div class="flex items-center gap-4">
                    <a href="{{ Route::has('notifications.index') ? route('notifications.index') : '#' }}"
                       class="relative w-9 h-9 flex items-center justify-center rounded-lg hover:bg-slate-100">
                        <svg class="w-5 h-5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        @if (!empty($unreadNotifications))
                            <span class="absolute top-1 right-1 w-2 h-2 rounded-full bg-red-500"></span>
                        @endif
                    </a>

                    {{ $headerActions ?? '' }}
                </div>
            </header>

            <main class="flex-1 p-8">
                @if (session('success') || session('error') || session('status'))
                    <div class="space-y-3 mb-6">
                        @if (session('success'))
                            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                                {{ session('success') }}
                            </div>
                        @endif
                        @if (session('error'))
                            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                                {{ session('error') }}
                            </div>
                        @endif
                        @if (session('status'))
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-800">
                                {{ session('status') }}
                            </div>
                        @endif
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>