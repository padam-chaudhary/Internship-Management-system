{{-- resources/views/admin/dashboard.blade.php --}}
{{-- Route: GET /admin  →  AdminDashboardController@index --}}
<x-admin-layout>

    <div x-show="active === 'dashboard'"    x-cloak>@include('admin.partials.overview')</div>
    <div x-show="active === 'students'"     x-cloak>@include('admin.partials.students')</div>
    <div x-show="active === 'internships'"  x-cloak>@include('admin.partials.internships')</div>
    <div x-show="active === 'companies'"    x-cloak>@include('admin.partials.companies')</div>
    <div x-show="active === 'faculty'"      x-cloak>@include('admin.partials.faculty-supervisors')</div>
    <div x-show="active === 'mentors'"      x-cloak>@include('admin.partials.company-mentors')</div>
    <div x-show="active === 'reports'"      x-cloak>@include('admin.partials.weekly-reports')</div>
    <div x-show="active === 'documents'"    x-cloak>@include('admin.partials.documents')</div>
    <div x-show="active === 'evaluations'"  x-cloak>@include('admin.partials.evaluations')</div>
    <div x-show="active === 'notifications'" x-cloak>@include('admin.partials.notifications')</div>
    <div x-show="active === 'analytics'"    x-cloak>@include('admin.partials.reports-analytics')</div>
    <div x-show="active === 'sync'"         x-cloak>@include('admin.partials.rest-api-integration')</div>
    <div x-show="active === 'settings'"     x-cloak>@include('admin.partials.settings')</div>

</x-admin-layout>