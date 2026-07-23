{{--
    Shared shell for every "dashboard-style" page (Dashboard, Profile, My Internship, etc).
    Save this file as: resources/views/components/dashboard-layout.blade.php

    Usage in any page:

        <x-dashboard-layout title="Account Settings" subtitle="Manage your profile, security, and account preferences.">
            ... page content only ...
        </x-dashboard-layout>

    $title / $subtitle are optional props shown as the page heading in the main content area.
    $showTopbar (default true) controls whether the search + notification bell bar is shown
    (the dashboard page uses it with "New Report"; other pages can turn it off or override it).
--}}
@props(['title' => null, 'subtitle' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'IMS Dashboard') }}{{ $title ? ' - '.$title : '' }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts / Tailwind build -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
    <div class="min-h-screen bg-[#f4f6fb] flex" x-data="{ collapsed: false, mobileOpen: false }">

        {{-- Mobile overlay (click to close) --}}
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
                <div class="w-9 h-9 rounded-lg bg-blue-600 flex items-center justify-center text-white font-bold shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7" />
                    </svg>
                </div>
                <span class="text-white font-semibold text-lg whitespace-nowrap" x-show="!collapsed" x-transition>IMS Dashboard</span>

                {{-- Desktop collapse toggle --}}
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

                {{-- Mobile close button --}}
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
                <img src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name ?? 'Alex Thompson') }}&background=2563eb&color=fff"
                     alt="{{ auth()->user()->name ?? 'Alex Thompson' }}" class="w-11 h-11 rounded-full object-cover shrink-0">
                <div class="min-w-0" x-show="!collapsed" x-transition>
                    <p class="text-white font-medium truncate">{{ auth()->user()->name ?? 'Alex Thompson' }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ $student->program ?? 'Computer Science Student' }}</p>
                    <p class="text-xs text-slate-500">{{ $student->year ?? 'Year 3' }}</p>
                </div>
            </div>

            {{-- Nav --}}
            <nav class="flex-1 px-3 space-y-1">
                @php
                    $navItems = [
                        ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'M3 3h8v8H3V3zm10 0h8v5h-8V3zM3 13h8v8H3v-8zm10 3h8v5h-8v-5z'],
                        ['label' => 'My Internship', 'route' => 'internship.index', 'icon' => 'M20 7h-3V6a3 3 0 00-3-3h-4a3 3 0 00-3 3v1H4a1 1 0 00-1 1v11a2 2 0 002 2h14a2 2 0 002-2V8a1 1 0 00-1-1zM9 6a1 1 0 011-1h4a1 1 0 011 1v1H9V6z'],
                        ['label' => 'Weekly Reports', 'route' => 'reports.index', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                        ['label' => 'Documents', 'route' => 'documents.index', 'icon' => 'M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z'],
                        ['label' => 'Feedback', 'route' => 'feedback.index', 'icon' => 'M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4-.8L3 20l1.3-3.9A7.93 7.93 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
                        ['label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', 'badge' => 3],
                        ['label' => 'Profile', 'route' => 'profile.edit', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                    ];
                @endphp

                @foreach ($navItems as $item)
                    @php $active = request()->routeIs($item['route']); @endphp
                    <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                       :class="collapsed ? 'md:justify-center md:px-0' : ''"
                       :title="collapsed ? '{{ $item['label'] }}' : ''"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition
                              {{ $active ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                        </svg>
                        <span class="flex-1" x-show="!collapsed" x-transition>{{ $item['label'] }}</span>
                        @if (!empty($item['badge']))
                            <span x-show="!collapsed" x-transition class="w-5 h-5 flex items-center justify-center text-[11px] font-semibold rounded-full bg-red-500 text-white">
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

            {{-- Top bar (search + notifications; page-specific header slot can override the button area) --}}
            <header class="flex items-center justify-between gap-4 px-4 md:px-8 py-4 bg-white border-b border-slate-200">
                <div class="flex items-center gap-3">
                    {{-- Mobile hamburger: opens the off-canvas sidebar --}}
                    <button
                        @click="mobileOpen = true"
                        class="md:hidden w-9 h-9 flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 transition"
                        aria-label="Open sidebar"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="text-lg font-semibold text-slate-800">{{ $title ?? 'IMS Dashboard' }}</h1>
                </div>

                <div class="flex-1 max-w-md mx-6">
                    <div class="relative">
                        <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text" placeholder="Search resources..."
                               class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-slate-200 bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <button class="relative w-9 h-9 flex items-center justify-center rounded-lg hover:bg-slate-100">
                        <svg class="w-5 h-5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span class="absolute top-1 right-1 w-2 h-2 rounded-full bg-red-500"></span>
                    </button>

                    {{-- Page-specific header actions (e.g. "New Report" button on the dashboard). Empty by default. --}}
                    {{ $headerActions ?? '' }}
                </div>
            </header>

            {{-- Page content --}}
            <main class="flex-1 p-8">
                @if ($title || $subtitle)
                    <div class="mb-6">
                        @if ($title)<h2 class="text-xl font-semibold text-slate-800">{{ $title }}</h2>@endif
                        @if ($subtitle)<p class="text-sm text-slate-500 mt-1">{{ $subtitle }}</p>@endif
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>