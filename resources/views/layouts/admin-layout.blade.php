
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'IMS Enterprise') }} — Admin</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Chart.js — used only by the Reports & Analytics partial --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>

    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="font-sans antialiased">

    {{-- ============ SINGLE Alpine root for the whole SPA-style dashboard ============ --}}
    <div
        x-data="adminDashboard()"
        x-init="init()"
        class="min-h-screen bg-[#f4f6fb] flex"
    >
        {{-- Mobile overlay --}}
        <div x-show="mobileOpen" x-transition.opacity @click="mobileOpen = false"
             class="fixed inset-0 bg-black/40 z-30 md:hidden" style="display:none;"></div>

        {{-- ===================== SIDEBAR ===================== --}}
        <aside
            :class="[collapsed ? 'md:w-20' : 'md:w-64', mobileOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0']"
            class="w-64 bg-[#131a2b] text-slate-300 flex flex-col shrink-0 fixed md:static inset-y-0 left-0 z-40 transition-all duration-300 ease-in-out"
        >
            <div class="flex items-center gap-3 px-6 py-6" :class="{ 'md:px-0 md:justify-center': collapsed }">
                <div class="w-9 h-9 rounded-lg bg-blue-600 flex items-center justify-center text-white font-bold shrink-0">IMS</div>
                <div x-show="!collapsed" x-transition class="leading-tight">
                    <span class="text-white font-semibold text-lg block">IMS Enterprise</span>
                    <span class="text-[11px] text-slate-500">Admin Portal</span>
                </div>
                <button @click="collapsed = !collapsed"
                        class="hidden md:flex w-8 h-8 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:bg-white/5 hover:text-white transition"
                        :class="collapsed ? '' : 'ml-auto'">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <button @click="mobileOpen = false" class="ml-auto md:hidden w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:text-white">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="mx-4 mb-6 p-4 rounded-xl bg-white/5 flex items-center gap-3" :class="{ 'md:mx-2 md:px-2 md:justify-center': collapsed }">
                <img src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name ?? 'Alex Thompson') }}&background=2563eb&color=fff"
                     class="w-11 h-11 rounded-full object-cover shrink-0">
                <div class="min-w-0" x-show="!collapsed" x-transition>
                    <p class="text-white font-medium truncate">{{ auth()->user()->name ?? 'Alex Thompson' }}</p>
                    <p class="text-xs text-slate-400 truncate">Admin · IMS Enterprise</p>
                </div>
            </div>

            {{-- Nav — every item is a client-side tab switch, not a route --}}
            <nav class="flex-1 px-3 space-y-1 overflow-y-auto">
                @php
                    $navItems = [
                        ['key' => 'dashboard',   'label' => 'Dashboard',            'icon' => 'M3 3h8v8H3V3zm10 0h8v5h-8V3zM3 13h8v8H3v-8zm10 3h8v5h-8v-5z'],
                        ['key' => 'students',    'label' => 'Students',             'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12 12 0 0112 21a12 12 0 01-6.16-10.42L12 14z'],
                        ['key' => 'internships', 'label' => 'Internships',          'icon' => 'M20 7h-3V6a3 3 0 00-3-3h-4a3 3 0 00-3 3v1H4a1 1 0 00-1 1v11a2 2 0 002 2h14a2 2 0 002-2V8a1 1 0 00-1-1z'],
                        ['key' => 'companies',   'label' => 'Companies',            'icon' => 'M3 21h18M5 21V7l7-4 7 4v14M9 9h1m4 0h1m-6 4h1m4 0h1m-6 4h1m4 0h1'],
                        ['key' => 'faculty',     'label' => 'Faculty Supervisors',  'icon' => 'M12 14l9-5-9-5-9 5 9 5z'],
                        ['key' => 'mentors',     'label' => 'Company Mentors',      'icon' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m9-5.13a4 4 0 11-8 0 4 4 0 018 0z'],
                        ['key' => 'reports',     'label' => 'Weekly Reports',       'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                        ['key' => 'documents',   'label' => 'Documents',            'icon' => 'M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z'],
                        ['key' => 'evaluations', 'label' => 'Evaluations',          'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                        ['key' => 'notifications','label' => 'Notifications',       'icon' => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', 'badge' => true],
                        ['key' => 'analytics',   'label' => 'Reports & Analytics',  'icon' => 'M11 3v18m6-13v13M5 13v8'],
                        ['key' => 'sync',        'label' => 'REST API Integration', 'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
                        ['key' => 'settings',    'label' => 'Settings',             'icon' => 'M10.325 4.317a1 1 0 011.35-.936l.894.35a1 1 0 001.06-.144l.72-.63a1 1 0 011.442.144l.63.72a1 1 0 001.06.276l.894-.223a1 1 0 011.19.72l.223.894a1 1 0 00.63.63l.894.223a1 1 0 01.72 1.19l-.223.894a1 1 0 00.276 1.06l.72.63a1 1 0 01-.144 1.442l-.63.72a1 1 0 00-.144 1.06l.35.894a1 1 0 01-.936 1.35l-.96.052a1 1 0 00-.894.63l-.35.894a1 1 0 01-1.442.144M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
                    ];
                @endphp

                @foreach ($navItems as $item)
                    <button
                        type="button"
                        @click="setActive('{{ $item['key'] }}')"
                        :class="[collapsed ? 'md:justify-center md:px-0' : '', active === '{{ $item['key'] }}' ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white']"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition text-left"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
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
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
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
                    <button @click="mobileOpen = true" class="md:hidden w-9 h-9 flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="text-lg font-semibold text-slate-800 capitalize" x-text="pageTitle()"></h1>
                </div>

                <div class="flex items-center gap-4">
                    <button @click="setActive('notifications')" class="relative w-9 h-9 flex items-center justify-center rounded-lg hover:bg-slate-100">
                        <svg class="w-5 h-5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span x-show="unreadNotifications > 0" class="absolute top-1 right-1 w-2 h-2 rounded-full bg-red-500"></span>
                    </button>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        // Reusable component for every sidebar section: fetches its own JSON
        // from its own backend endpoint the first time its tab is opened,
        // shows a loading state, and re-fetches on demand (refresh buttons).
        function sectionData(endpoint, sectionKey) {
            return {
                endpoint, sectionKey,
                loading: false,
                error: null,
                fetchedOnce: false,
                items: [],
                meta: {},
                q: '',           // generic search box binding
                status: '',      // generic status-filter binding
                companyFilter: '', // generic company-filter binding
                // sections that don't use these simply never bind them in their markup

                init() {
                    window.addEventListener('section-activated', (e) => {
                        if (e.detail.section === this.sectionKey && !this.fetchedOnce) {
                            this.fetch();
                        }
                    });
                },

                async fetch(params = {}) {
                    this.loading = true;
                    this.error = null;
                    try {
                        const url = new URL(this.endpoint, window.location.origin);
                        Object.entries(params).forEach(([k, v]) => v !== '' && v != null && url.searchParams.set(k, v));
                        const res = await window.fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        if (!res.ok) throw new Error('Request failed (' + res.status + ')');
                        const json = await res.json();
                        this.items = json.data?.items ?? json.data ?? [];
                        this.meta = json.data?.meta ?? {};
                        this.fetchedOnce = true;
                    } catch (e) {
                        this.error = e.message || 'Something went wrong loading this section.';
                    } finally {
                        this.loading = false;
                    }
                },

                async postAction(url, body = {}) {
                    const res = await window.fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify(body),
                    });
                    if (!res.ok) throw new Error('Action failed (' + res.status + ')');
                    return res.json();
                }
            }
        }

        function adminDashboard() {
            return {
                active: 'dashboard',
                collapsed: false,
                mobileOpen: false,
                unreadNotifications: 0,
                loaded: {}, // tracks which section has already fetched its data at least once

                init() {
                    // Read the last-opened section from the hash so a refresh doesn't
                    // silently dump the admin back on "dashboard".
                    const hash = window.location.hash.replace('#', '');
                    if (hash) this.active = hash;
                    this.loadUnreadCount();
                    this.$watch('active', () => this.$dispatch('section-activated', { section: this.active }));
                    window.addEventListener('goto-verification', () => this.setActive('internships'));
                    window.addEventListener('view-audit-log', () => this.setActive('analytics'));
                    // trigger initial load for whichever tab is active on first paint
                    this.$nextTick(() => this.$dispatch('section-activated', { section: this.active }));
                },

                setActive(key) {
                    this.active = key;
                    window.location.hash = key;
                    this.mobileOpen = false;
                },

                pageTitle() {
                    const titles = {
                        dashboard: 'Dashboard', students: 'Students', internships: 'Internships',
                        companies: 'Companies', faculty: 'Faculty Supervisors', mentors: 'Company Mentors',
                        reports: 'Weekly Reports', documents: 'Documents', evaluations: 'Evaluations',
                        notifications: 'Notifications', analytics: 'Reports & Analytics',
                        sync: 'REST API Integration', settings: 'Settings',
                    };
                    return titles[this.active] || 'Dashboard';
                },

                async loadUnreadCount() {
                    try {
                        const res = await fetch("{{ route('admin.api.notifications') }}?unread_only=1", {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        const json = await res.json();
                        this.unreadNotifications = json.data?.unread_count ?? 0;
                    } catch (e) { /* silent — badge just stays 0 */ }
                }
            }
        }
    </script>
</body>
</html>