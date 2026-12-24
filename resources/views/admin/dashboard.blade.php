{{-- resources/views/admin/dashboard.blade.php --}}
{{-- Route: GET /admin  →  AdminDashboardController@index --}}
<x-admin-layout>

    <div x-show="active === 'dashboard'" x-cloak>@include('admin.partials.overview')</div>

    {{-- Remaining sections are fetched on demand (first activation) to keep the
         initial document small instead of server-rendering all 14 partials. --}}
    @foreach ([
        'users', 'students', 'internships', 'companies', 'faculty', 'mentors',
        'reports', 'documents', 'evaluations', 'notifications', 'analytics',
        'sync', 'settings',
    ] as $section)
        <div x-show="active === '{{ $section }}'" x-cloak>
            <div x-data="sectionLoader('{{ $section }}', '{{ route('admin.api.section', $section) }}')" x-init="init()">
                <div x-ref="body"></div>
            </div>
        </div>
    @endforeach

</x-admin-layout>