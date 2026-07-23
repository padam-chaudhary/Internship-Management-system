<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'IMS Dashboard') }} - Account Settings</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts / Tailwind build -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
    <div class="min-h-screen bg-[#f4f6fb] flex">

        {{-- ===================== SIDEBAR ===================== --}}
        <aside class="w-64 bg-[#131a2b] text-slate-300 flex flex-col shrink-0">
            {{-- Logo --}}
            <div class="flex items-center gap-3 px-6 py-6">
                <div class="w-9 h-9 rounded-lg bg-blue-600 flex items-center justify-center text-white font-bold">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7" />
                    </svg>
                </div>
                <span class="text-white font-semibold text-lg">IMS Dashboard</span>
            </div>

            {{-- Profile summary card --}}
            <div class="mx-4 mb-6 p-4 rounded-xl bg-white/5 flex items-center gap-3">
                <img src="https://ui-avatars.com/api/?name={{ urlencode($user->name ?? 'Alex Thompson') }}&background=2563eb&color=fff"
                     alt="{{ $user->name ?? 'Alex Thompson' }}" class="w-11 h-11 rounded-full object-cover">
                <div class="min-w-0">
                    <p class="text-white font-medium truncate">{{ $user->name ?? 'Alex Thompson' }}</p>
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
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition
                              {{ $active ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                        </svg>
                        <span class="flex-1">{{ $item['label'] }}</span>
                        @if (!empty($item['badge']))
                            <span class="w-5 h-5 flex items-center justify-center text-[11px] font-semibold rounded-full bg-red-500 text-white">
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
                    <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-rose-400 hover:bg-white/5 hover:text-rose-300 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        Logout
                    </button>
                </form>
            </div>
        </aside>

        {{-- ===================== MAIN ===================== --}}
        <div class="flex-1 min-w-0 flex flex-col">

            {{-- Content --}}
            <main class="flex-1 p-8">
                <div class="max-w-4xl">

                    {{-- Page heading --}}
                    <div class="mb-6">
                        <h1 class="text-xl font-semibold text-slate-800">Account Settings</h1>
                        <p class="text-sm text-slate-500 mt-1">Manage your profile, security, and account preferences.</p>
                    </div>

                    <div class="space-y-6">
                        {{-- ---------- Profile Information ---------- --}}
                        <div class="bg-white rounded-2xl border border-slate-200 p-6">
                            @include('profile.partials.update-profile-information-form')
                        </div>

                        {{-- ---------- Update Password ---------- --}}
                        <div class="bg-white rounded-2xl border border-slate-200 p-6">
                            @include('profile.partials.update-password-form')
                        </div>

                        {{-- ---------- Delete Account ---------- --}}
                        <div class="bg-white rounded-2xl border border-slate-200 p-6">
                            @include('profile.partials.delete-user-form')
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>
</body>
</html>