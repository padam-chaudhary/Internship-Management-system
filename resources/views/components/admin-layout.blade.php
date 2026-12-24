@props(['title' => null])
{{-- resources/views/components/admin-layout.blade.php --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'IMS Dashboard') }}{{ $title ? ' - ' . $title : ' - Admin' }}</title>
    <link rel="icon" href="{{ asset('images/AIC-logo.jpeg') }}" type="image/jpeg">
    <link rel="apple-touch-icon" href="{{ asset('images/AIC-logo.jpeg') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts / Tailwind build -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Chart.js — used only by the Reports & Analytics partial --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body class="font-sans antialiased">
    {{--
    Single Alpine root for the whole admin SPA shell.
    `active` drives every x-show panel in admin/dashboard.blade.php — switching
    tabs never reloads the page or hits a Laravel route, it just toggles which
    partial is visible. Each partial fetches its own data from /admin/api/...
    the first time it becomes visible, triggered by the 'section-activated'
    event dispatched below whenever `active` changes.
    --}}
    <div x-data="{ collapsed: false, mobileOpen: false, active: window.location.hash.replace('#', '') || 'dashboard', unreadNotifications: 0, setActive(key) { this.active = key; if (window.location.hash !== '#' + key) { window.location.hash = key; } }, init() { const hash = window.location.hash.replace('#', ''); if (hash) this.active = hash; $watch('active', value => window.dispatchEvent(new CustomEvent('section-activated', { detail: { section: value } }))); $nextTick(() => window.dispatchEvent(new CustomEvent('section-activated', { detail: { section: this.active } }))); window.addEventListener('hashchange', () => { const h = window.location.hash.replace('#', ''); if (h) this.active = h; }); this.loadUnreadCount(); }, async loadUnreadCount() { try { const res = await fetch('{{ route('admin.api.notifications') }}?count_only=1', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }); const json = await res.json(); this.unreadNotifications = json.meta?.unread_count ?? 0; } catch (e) {} } }" x-on:goto-verification.window="setActive('internships')" x-on:view-audit-log.window="setActive('analytics')"
        class="min-h-screen bg-[#f4f6fb] flex">
        {{-- Mobile overlay (click to close) --}}
        <div x-show="mobileOpen" x-transition.opacity @click="mobileOpen = false"
            class="fixed inset-0 bg-black/40 z-30 md:hidden" style="display: none;"></div>

        {{-- ===================== SIDEBAR ===================== --}}
        <aside
            :class="[collapsed ? 'md:w-20' : 'md:w-64', mobileOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0']"
            class="w-64 bg-[#131a2b] text-slate-300 flex flex-col shrink-0 fixed md:static inset-y-0 left-0 z-40 transition-all duration-300 ease-in-out">
            {{-- Logo + collapse toggle --}}
            <div class="flex items-center gap-3 px-6 py-6" :class="{ 'md:px-0 md:justify-center': collapsed }">
                <div
                    class="w-9 h-9 rounded-lg bg-blue-600 flex items-center justify-center text-white font-bold shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="text-white font-semibold text-lg whitespace-nowrap" x-show="!collapsed" x-transition>IMS
                    Admin</span>

                {{-- Desktop collapse toggle --}}
                <button @click="collapsed = !collapsed"
                    class="hidden md:flex w-8 h-8 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:bg-white/5 hover:text-white transition"
                    :class="collapsed ? '' : 'ml-auto'" aria-label="Toggle sidebar">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                {{-- Mobile close button --}}
                <button @click="mobileOpen = false"
                    class="ml-auto md:hidden w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:bg-white/5 hover:text-white transition"
                    aria-label="Close sidebar">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Profile summary card --}}
            <div class="mx-4 mb-6 p-4 rounded-xl bg-white/5 flex items-center gap-3"
                :class="{ 'md:mx-2 md:px-2 md:justify-center': collapsed }">
                <img src="{{ auth()->user()->profile_photo_path ? asset('storage/' . auth()->user()->profile_photo_path) : 'https://ui-avatars.com/api/?name=' . urlencode(auth()->user()->name ?? 'Admin') . '&background=2563eb&color=fff' }}"
                    alt="{{ auth()->user()->name ?? 'Admin' }}" class="w-11 h-11 rounded-full object-cover shrink-0">
                <div class="min-w-0" x-show="!collapsed" x-transition>
                    <p class="text-white font-medium truncate">{{ auth()->user()->name ?? 'Admin' }}</p>
                    <p class="text-xs text-slate-400 truncate">Administrator</p>
                </div>
            </div>

            {{-- Nav — buttons toggle `active`, no page navigation, matches admin/dashboard.blade.php's x-show keys --}}
            <nav class="flex-1 px-3 space-y-1 overflow-y-auto">
                @php
                    $navItems = [
                        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'M3 3h8v8H3V3zm10 0h8v5h-8V3zM3 13h8v8H3v-8zm10 3h8v5h-8v-5z'],
                        ['key' => 'students', 'label' => 'Students', 'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12.02 12.02 0 0121 9v6a12.02 12.02 0 01-9 5 12.02 12.02 0 01-9-5V9a12.02 12.02 0 012.84-1.42L12 14z'],
                        ['key' => 'internships', 'label' => 'Internships', 'icon' => 'M20 7h-3V6a3 3 0 00-3-3h-4a3 3 0 00-3 3v1H4a1 1 0 00-1 1v11a2 2 0 002 2h14a2 2 0 002-2V8a1 1 0 00-1-1zM9 6a1 1 0 011-1h4a1 1 0 011 1v1H9V6z'],
                        ['key' => 'companies', 'label' => 'Companies', 'icon' => 'M3 21h18M5 21V7l8-4v18M19 21V11l-6-4M9 9h.01M9 12h.01M9 15h.01'],
                        ['key' => 'faculty', 'label' => 'Faculty Supervisors', 'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0v7'],
                        ['key' => 'mentors', 'label' => 'Company Mentors', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                        ['key' => 'reports', 'label' => 'Reports', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                        ['key' => 'documents', 'label' => 'Documents', 'icon' => 'M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z'],
                        ['key' => 'evaluations', 'label' => 'Evaluations', 'icon' => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z'],
                        ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', 'badge' => true],
                        ['key' => 'analytics', 'label' => 'Reports & Analytics', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                        ['key' => 'sync', 'label' => 'Job Portal Sync', 'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
                        ['key' => 'settings', 'label' => 'Settings', 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z'],
                    ];
                @endphp

                @foreach ($navItems as $item)
                    <button type="button" @click="setActive('{{ $item['key'] }}'); mobileOpen = false"
                        :class="[collapsed ? 'md:justify-center md:px-0' : '', active === '{{ $item['key'] }}' ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white']"
                        :title="collapsed ? '{{ $item['label'] }}' : ''"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                        </svg>
                        <span class="flex-1 text-left" x-show="!collapsed" x-transition>{{ $item['label'] }}</span>
                        @if (!empty($item['badge']))
                            <span x-show="!collapsed && unreadNotifications > 0" x-transition
                                class="w-5 h-5 flex items-center justify-center text-[11px] font-semibold rounded-full bg-red-500 text-white"
                                x-text="unreadNotifications"></span>
                        @endif
                    </button>
                @endforeach
            </nav>

            {{-- Logout — the one real navigation in this layout, everything else is Alpine state --}}
            <div class="px-3 pb-6 pt-2 border-t border-white/5 mt-2">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" :class="collapsed ? 'md:justify-center md:px-0' : ''"
                        :title="collapsed ? 'Logout' : ''"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-rose-400 hover:bg-white/5 hover:text-rose-300 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span x-show="!collapsed" x-transition>Logout</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- ===================== MAIN ===================== --}}
        <div class="flex-1 min-w-0 flex flex-col">

            <header
                class="flex items-center justify-between gap-4 px-4 md:px-8 py-4 bg-white border-b border-slate-200">
                <div class="flex items-center gap-3">
                    {{-- Mobile hamburger: opens the off-canvas sidebar --}}
                    <button @click="mobileOpen = true"
                        class="md:hidden w-9 h-9 flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 transition"
                        aria-label="Open sidebar">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    {{-- Title swaps with the active tab, no page reload involved --}}
                    <h1 class="text-lg font-semibold text-slate-800 capitalize" x-text="active.replace('-', ' ')"></h1>
                </div>

                {{ $headerActions ?? '' }}
            </header>

            {{-- Page content — each x-show panel in admin/dashboard.blade.php lives here --}}
            <main class="flex-1 p-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    {{--
    Shared Alpine component every partial's x-data="sectionData(...)" call
    depends on. Without this block, every partial throws
    "sectionData is not defined" the moment Alpine tries to mount it —
    that was the actual bug behind the sidebar looking "not linked".
    --}}
    <script>
        function sectionData(endpoint, sectionKey) {
            return {
                endpoint, sectionKey,
                loading: false,
                error: null,
                fetchedOnce: false,
                items: [],
                meta: {},
                q: '',
                status: '',
                companyFilter: '',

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

                async postAction(url, body = {}, method = 'POST') {
                    const res = await window.fetch(url, {
                        method,
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify(body),
                    });
                    const json = await res.json().catch(() => null);
                    if (!res.ok) {
                        const firstError = json?.errors ? Object.values(json.errors).flat()[0] : null;
                        throw new Error(firstError || json?.message || 'Action failed (' + res.status + ')');
                    }
                    return json ?? {};
                }
            }
        }

        // Loads a section's Blade partial HTML on first activation, then lets
        // Alpine initialize the injected tree and trigger its data fetch.
        function sectionLoader(section, url) {
            return {
                loaded: false,
                loading: false,

                init() {
                    window.addEventListener('section-activated', (e) => {
                        if (e.detail.section === section) this.load();
                    });
                },

                async load() {
                    if (this.loaded || this.loading) return;
                    this.loading = true;
                    try {
                        const res = await window.fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        if (!res.ok) throw new Error('Request failed (' + res.status + ')');
                        this.$refs.body.innerHTML = await res.text();
                        this.loaded = true;
                        if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                            window.Alpine.initTree(this.$refs.body);
                        }
                        window.dispatchEvent(new CustomEvent('section-activated', { detail: { section } }));
                    } catch (e) {
                        this.$refs.body.innerHTML = '<p class="text-sm text-red-600 p-4">Could not load this section.</p>';
                    } finally {
                        this.loading = false;
                    }
                }
            };
        }

        // overview / reports-analytics / rest-api-integration / settings partials each
        // register a named component that extends sectionData() with page-specific
        // behaviour. These MUST be registered on 'alpine:init', which fires before
        // Alpine.start() runs in app.js — Blade prints this block before </body>,
        // so by the time app.js's Alpine.start() executes, these are already registered.
        document.addEventListener('alpine:init', () => {
            Alpine.data('overviewSection', () => ({
                ...sectionData("{{ route('admin.api.overview') }}", 'dashboard'),
                activity: [],
                disputed: [],

                async fetch() {
                    this.loading = true;
                    try {
                        const res = await window.fetch(this.endpoint, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        const json = await res.json();
                        this.items = json.data.awaiting_verification ?? [];
                        this.activity = json.data.recent_activity ?? [];
                        this.disputed = json.data.disputed ?? [];
                        this.fetchedOnce = true;
                    } finally {
                        this.loading = false;
                    }
                },

            }));

            Alpine.data('analyticsSection', () => ({
                ...sectionData("{{ route('admin.api.analytics') }}", 'analytics'),
                auditLog: [],
                statusChart: null,
                reportsChart: null,

                async fetch() {
                    this.loading = true;
                    try {
                        const res = await window.fetch(this.endpoint, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        const json = await res.json();
                        this.auditLog = json.data.audit_log ?? [];
                        this.renderCharts(json.data.status_breakdown ?? {}, json.data.reports_weekly ?? {});
                        this.fetchedOnce = true;
                    } finally {
                        this.loading = false;
                    }
                },

                renderCharts(statusBreakdown, reportsWeekly) {
                    this.statusChart?.destroy();
                    this.statusChart = new Chart(this.$refs.statusChart, {
                        type: 'doughnut',
                        data: {
                            labels: Object.keys(statusBreakdown),
                            datasets: [{ data: Object.values(statusBreakdown), backgroundColor: ['#2563eb', '#f59e0b', '#ef4444', '#10b981', '#94a3b8', '#6366f1'] }],
                        },
                        options: { plugins: { legend: { position: 'bottom' } } },
                    });

                    this.reportsChart?.destroy();
                    this.reportsChart = new Chart(this.$refs.reportsChart, {
                        type: 'bar',
                        data: {
                            labels: reportsWeekly.labels ?? [],
                            datasets: [
                                { label: 'Submitted', data: reportsWeekly.submitted ?? [], backgroundColor: '#2563eb' },
                                { label: 'Due', data: reportsWeekly.due ?? [], backgroundColor: '#e2e8f0' },
                            ],
                        },
                        options: { responsive: true, plugins: { legend: { position: 'bottom' } } },
                    });
                }
            }));

            Alpine.data('syncSection', () => ({
                ...sectionData("{{ route('admin.api.syncLogs') }}", 'sync'),
                syncing: false,

                async syncNow() {
                    this.syncing = true;
                    try {
                        await this.postAction("{{ route('admin.jobportal.sync') }}");
                        await this.fetch();
                    } catch (e) {
                        this.error = 'Job Portal is currently unavailable, try again later.';
                    } finally {
                        this.syncing = false;
                    }
                }
            }));

            Alpine.data('settingsSection', () => ({
                ...sectionData("{{ route('admin.api.settings') }}", 'settings'),
                rotating: false,
                newToken: null,
                config: {},

                async fetch() {
                    this.loading = true;
                    try {
                        const res = await window.fetch(this.endpoint, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        const json = await res.json();
                        this.config = json.data ?? {};
                        this.fetchedOnce = true;
                    } finally {
                        this.loading = false;
                    }
                },

                async rotateToken() {
                    this.rotating = true;
                    try {
                        const json = await this.postAction("{{ route('admin.settings.rotateToken') }}");
                        this.newToken = json.data.token;
                    } finally {
                        this.rotating = false;
                    }
                }
            }));
        });
    </script>
</body>

</html>