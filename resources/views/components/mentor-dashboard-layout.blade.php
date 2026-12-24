@props(['mentor'])
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'IMS') }} — Mentor</title>
    <link rel="icon" href="{{ asset('images/AIC-logo.jpeg') }}" type="image/jpeg">
    <link rel="apple-touch-icon" href="{{ asset('images/AIC-logo.jpeg') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body class="font-sans antialiased">

    <div x-data="{ mobileOpen: false, unreadNotifications: 0, init() { this.loadUnreadCount(); }, async loadUnreadCount() { try { const res = await fetch('{{ route('mentor.notifications.count') }}', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }); const json = await res.json(); this.unreadNotifications = json.unread_count ?? 0; } catch (e) {} } }" class="min-h-screen bg-[#f4f6fb] flex">

        <div x-show="mobileOpen" x-transition.opacity @click="mobileOpen = false"
            class="fixed inset-0 bg-black/40 z-30 md:hidden" style="display:none;"></div>

        {{-- ===================== SIDEBAR ===================== --}}
        <aside :class="mobileOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
            class="w-64 bg-[#131a2b] text-slate-300 flex flex-col shrink-0 fixed md:static inset-y-0 left-0 z-40 transition-transform duration-300 ease-in-out">

            <div class="flex items-center gap-3 px-6 py-6">
                <div class="w-9 h-9 rounded-lg bg-blue-600 flex items-center justify-center text-white shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <span class="text-white font-semibold text-lg">IMS Dashboard</span>
                <button @click="mobileOpen = false"
                    class="ml-auto md:hidden w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:text-white">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Mentor profile card --}}
            <div class="mx-4 mb-6 p-4 rounded-xl bg-white/5 flex flex-col items-center text-center">
                <div
                    class="relative w-16 h-16 rounded-full bg-slate-700 flex items-center justify-center text-sm font-semibold text-white overflow-hidden mb-3">
                    @if ($mentor->user->profile_photo_path ?? null)
                        <img src="{{ asset('storage/' . $mentor->user->profile_photo_path) }}"
                            class="w-full h-full object-cover">
                    @else
                        <span>{{ collect(explode(' ', $mentor->user->name))->map(fn($w) => $w[0] ?? '')->take(2)->implode('') }}</span>
                    @endif
                    <span
                        class="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-emerald-400 border-2 border-[#1b2436]"></span>
                </div>
                <p class="text-white font-medium">{{ $mentor->user->name }}</p>
                <p class="text-xs text-slate-400">{{ $mentor->designation ?? 'Company Mentor' }}</p>
                <span
                    class="mt-2 text-[10px] font-semibold tracking-wide uppercase bg-white/10 text-slate-300 px-2.5 py-1 rounded-full">
                    {{ strtoupper($mentor->company->name ?? '') }}
                </span>
            </div>

            @php
                $navItems = [
                    ['key' => 'dashboard', 'label' => 'Dashboard', 'route' => 'mentor.dashboard', 'icon' => 'M3 3h8v8H3V3zm10 0h8v5h-8V3zM3 13h8v8H3v-8zm10 3h8v5h-8v-5z'],
                    ['key' => 'interns', 'label' => 'Assigned Interns', 'route' => 'mentor.interns.index', 'icon' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m9-5.13a4 4 0 11-8 0 4 4 0 018 0z'],
                    ['key' => 'verify', 'label' => 'Verify Student', 'route' => 'mentor.verify.index', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                    ['key' => 'reports', 'label' => 'Reports', 'route' => 'mentor.weekly-reports.index', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                    ['key' => 'evaluations', 'label' => 'Company Evaluations', 'route' => 'mentor.evaluations.index', 'icon' => 'M11 3.055A9 9 0 1020.945 13H11V3.055z'],
                    ['key' => 'documents', 'label' => 'Upload Documents', 'route' => 'mentor.documents.index', 'icon' => 'M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3'],
                    ['key' => 'notifications', 'label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', 'badge' => true],
                ];
                $currentRoute = request()->route()->getName();

                // All mentor routes are registered (mentor.dashboard, mentor.interns.*,
                // mentor.verify.*, mentor.reports.*, mentor.evaluations.*, mentor.documents.*,
                // notifications.index). Route::has() guards keep the sidebar tidy.
                $resolvableRoute = fn(?string $name) => $name && \Illuminate\Support\Facades\Route::has($name);
            @endphp

            <nav class="flex-1 px-3 space-y-1 overflow-y-auto">
                @foreach ($navItems as $item)
                    @php $isLive = $resolvableRoute($item['route']); @endphp
                    <a href="{{ $isLive ? route($item['route']) : '#' }}" @if (!$isLive) title="Coming soon" @endif
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition
                               {{ $isLive && $currentRoute === $item['route'] ? 'bg-blue-600 text-white' : ($isLive ? 'text-slate-300 hover:bg-white/5 hover:text-white' : 'text-slate-500 cursor-default') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                        </svg>
                        <span class="flex-1">{{ $item['label'] }}</span>
                        @if (!empty($item['badge']))
                            <span x-show="unreadNotifications > 0"
                                class="w-5 h-5 flex items-center justify-center text-[11px] font-semibold rounded-full bg-red-500 text-white"
                                x-text="unreadNotifications"></span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="px-3 pb-6 pt-2 border-t border-white/5 mt-2 space-y-1">
                <a href="{{ route('mentor.profile') }}"
                    class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:bg-white/5 hover:text-white transition">
                    <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    Profile
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-rose-400 hover:bg-white/5 hover:text-rose-300 transition">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        Log out
                    </button>
                </form>
            </div>
        </aside>

        {{-- ===================== MAIN ===================== --}}
        <div class="flex-1 min-w-0 flex flex-col">
            <header class="flex items-center gap-4 px-4 md:px-8 py-4 bg-white border-b border-slate-200 md:hidden">
                <button @click="mobileOpen = true"
                    class="w-9 h-9 flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <h1 class="text-lg font-semibold text-slate-800">{{ $title ?? 'Dashboard' }}</h1>
            </header>

            <main class="flex-1 p-4 md:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>

</html>