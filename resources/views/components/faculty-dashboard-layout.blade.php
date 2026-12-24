@props(['supervisor'])
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'IMS') }} — Faculty</title>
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

    <div x-data="facultyDashboard()" x-init="init()" class="min-h-screen bg-[#f4f6fb] flex">
        {{-- Mobile overlay --}}
        <div x-show="mobileOpen" x-transition.opacity @click="mobileOpen = false"
            class="fixed inset-0 bg-black/40 z-30 md:hidden" style="display:none;"></div>

        {{-- ===================== SIDEBAR ===================== --}}
        <aside
            :class="[collapsed ? 'md:w-20' : 'md:w-64', mobileOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0']"
            class="w-64 bg-[#131a2b] text-slate-300 flex flex-col shrink-0 fixed md:static inset-y-0 left-0 z-40 transition-all duration-300 ease-in-out">
            <div class="flex items-center gap-3 px-6 py-6" :class="{ 'md:px-0 md:justify-center': collapsed }">
                <div class="w-9 h-9 rounded-lg bg-blue-600 flex items-center justify-center text-white shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12 12 0 0112 21a12 12 0 01-6.16-10.42L12 14z" />
                    </svg>
                </div>
                <div x-show="!collapsed" x-transition class="leading-tight">
                    <span class="text-white font-semibold text-lg block">IMS Faculty</span>
                </div>
                <button @click="collapsed = !collapsed"
                    class="hidden md:flex w-8 h-8 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:bg-white/5 hover:text-white transition"
                    :class="collapsed ? '' : 'ml-auto'">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <button @click="mobileOpen = false"
                    class="ml-auto md:hidden w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:text-white">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="mx-4 mb-6 p-4 rounded-xl bg-white/5 flex items-center gap-3"
                :class="{ 'md:mx-2 md:px-2 md:justify-center': collapsed }">
                <div
                    class="w-11 h-11 rounded-full bg-slate-700 flex items-center justify-center text-xs font-semibold text-white shrink-0 overflow-hidden">
                    <template x-if="$store.userAvatar.url">
                        <img :src="$store.userAvatar.url" class="w-full h-full object-cover">
                    </template>
                    <template x-if="!$store.userAvatar.url">
                        <span>{{ collect(explode(' ', $supervisor->user->name))->map(fn($w) => $w[0] ?? '')->take(2)->implode('') }}</span>
                    </template>
                </div>
                <div class="min-w-0" x-show="!collapsed" x-transition>
                    <p class="text-white font-medium truncate">{{ $supervisor->user->name }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ $supervisor->designation ?? 'Faculty Supervisor' }}
                    </p>
                </div>
            </div>

            <nav class="flex-1 px-3 space-y-1 overflow-y-auto">
                @php
                    $navItems = [
                        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'M3 3h8v8H3V3zm10 0h8v5h-8V3zM3 13h8v8H3v-8zm10 3h8v5h-8v-5z'],
                        ['key' => 'cohort', 'label' => 'Cohort Overview', 'icon' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m9-5.13a4 4 0 11-8 0 4 4 0 018 0z'],
                        ['key' => 'students', 'label' => 'Assigned Students', 'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12 12 0 0112 21a12 12 0 01-6.16-10.42L12 14z'],
                        ['key' => 'reports', 'label' => 'Reports', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                        ['key' => 'evaluations', 'label' => 'Academic Evaluations', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                        ['key' => 'documents', 'label' => 'Document Hub', 'icon' => 'M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z'],
                        ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', 'badge' => true],
                        ['key' => 'profile', 'label' => 'Profile', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                    ];
                @endphp

                @foreach ($navItems as $item)
                    <button type="button" @click="setActive('{{ $item['key'] }}')"
                        :class="[collapsed ? 'md:justify-center md:px-0' : '', active === '{{ $item['key'] }}' ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white']"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition text-left">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                        </svg>
                        <span class="flex-1" x-show="!collapsed" x-transition>{{ $item['label'] }}</span>
                        @if (!empty($item['badge']))
                            <span x-show="!collapsed && unreadNotifications > 0" x-transition
                                class="w-5 h-5 flex items-center justify-center text-[11px] font-semibold rounded-full bg-red-500 text-white"
                                x-text="unreadNotifications"></span>
                        @endif
                    </button>
                @endforeach
            </nav>

            <div class="px-3 pb-6 pt-2 border-t border-white/5 mt-2">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-rose-400 hover:bg-white/5 hover:text-rose-300 transition">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span x-show="!collapsed" x-transition>Log out</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- ===================== MAIN ===================== --}}
        <div class="flex-1 min-w-0 flex flex-col">
            <header
                class="flex items-center justify-between gap-4 px-4 md:px-8 py-4 bg-white border-b border-slate-200">
                <div class="flex items-center gap-3">
                    <button @click="mobileOpen = true"
                        class="md:hidden w-9 h-9 flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="text-lg font-semibold text-slate-800 capitalize" x-text="pageTitle()"></h1>
                </div>

                </div>
            </header>

            <main class="flex-1 p-4 md:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        // Mirrors admin's adminDashboard() shape for consistency. Notifications
        // count is always 0 right now — /faculty/api/notifications is a stub
        // (see DashboardController::notifications()), not a real query yet.
        document.addEventListener('alpine:init', () => {
            Alpine.store('userAvatar', {
                url: @js($supervisor->user->avatar_path ? asset('storage/' . $supervisor->user->avatar_path) : null),
            });
        });

        function facultyDashboard() {
            return {
                active: 'dashboard',
                collapsed: false,
                mobileOpen: false,
                unreadNotifications: 0,

                init() {
                    const hash = window.location.hash.replace('#', '');
                    if (hash) this.active = hash;
                    this.loadUnreadCount();
                    this.$watch('active', () => this.$dispatch('section-activated', { section: this.active }));
                    this.$nextTick(() => this.$dispatch('section-activated', { section: this.active }));
                },

                setActive(key) {
                    this.active = key;
                    window.location.hash = key;
                    this.mobileOpen = false;
                },

                pageTitle() {
                    const titles = {
                        dashboard: 'Dashboard', cohort: 'Cohort Overview', students: 'Assigned Students',
                        reports: 'Weekly Reports', evaluations: 'Academic Evaluations', documents: 'Document Hub',
                        notifications: 'Notifications', profile: 'Profile',
                    };
                    return titles[this.active] || 'Dashboard';
                },

                async loadUnreadCount() {
                    try {
                        const res = await fetch("{{ route('faculty.api.notifications.index') }}", {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        const json = await res.json();
                        // notifications() currently returns a flat [] — no unread_count
                        // key exists yet, so this always resolves to 0. Wire it up once
                        // the real endpoint returns { data: { unread_count } }.
                        this.unreadNotifications = json.unread_count ?? 0;
                    } catch (e) { /* silent — badge just stays 0 */ }
                }
            }
        }
    </script>
</body>

</html>