{{-- Save as: resources/views/faculty/dashboard.blade.php --}}
<x-faculty-dashboard-layout :supervisor="$supervisor">

    <div x-show="active === 'dashboard'" x-cloak>
        @include('faculty.partials._overview')
    </div>

    <div x-show="active === 'cohort'" x-cloak>
        @include('faculty.partials._cohort')
    </div>

    <div x-show="active === 'students'" x-cloak>
        @include('faculty.partials._students')
    </div>

    <div x-show="active === 'reports'" x-cloak>
        @include('faculty.partials._reports')
    </div>

    <div x-show="active === 'evaluations'" x-cloak>
        @include('faculty.partials._evaluations')
    </div>

    <div x-show="active === 'documents'" x-cloak>
        @include('faculty.partials._documents')
    </div>

    <div x-show="active === 'notifications'" x-cloak>
        @include('faculty.partials._notifications')
    </div>

    <div x-show="active === 'profile'" x-cloak>
        @include('faculty.partials._profile')
    </div>

</x-faculty-dashboard-layout>