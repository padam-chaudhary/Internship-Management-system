<x-mentor-dashboard-layout :mentor="$mentor">
    <div class="p-6 space-y-6">
        <h1 class="text-xl font-semibold">Dashboard</h1>
        @if (session('success'))
            <div class="rounded bg-green-100 text-green-800 px-4 py-2">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded bg-red-100 text-red-800 px-4 py-2">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded bg-red-100 text-red-800 px-4 py-2">{{ $errors->first() }}</div>
        @endif

        <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
            <div class="bg-white rounded shadow p-4">Active interns<div class="text-2xl font-semibold">
                    {{ $activeInternsCount }}</div>
                <div class="text-xs text-gray-500">{{ $newInternsThisMonth }} new this month</div>
            </div>
            <div class="bg-white rounded shadow p-4">Pending approvals<div class="text-2xl font-semibold">
                    {{ $pendingApprovalsCount }}</div>
                <div class="text-xs text-gray-500">{{ $dueToday }} submitted today</div>
            </div>
            <div class="bg-white rounded shadow p-4">Avg performance<div class="text-2xl font-semibold">
                    {{ $avgPerformance }}%</div>
            </div>
            <div class="bg-white rounded shadow p-4">Certificates this year<div class="text-2xl font-semibold">
                    {{ $totalCertificates }}</div>
            </div>
            <div class="bg-white rounded shadow p-4">Evaluations done<div class="text-2xl font-semibold">
                    {{ $quarterlyProgress }}%</div>
            </div>
        </div>

        <div class="bg-white rounded shadow">
            <h2 class="px-4 py-3 font-semibold border-b">Reports awaiting review</h2>
            <ul class="divide-y">
                @forelse ($reportsQueue as $report)
                    <li class="px-4 py-3 flex justify-between">
                        <span>{{ $report->internship?->student?->name }} &middot; Week {{ $report->week_number }}</span>
                        <a class="text-blue-600"
                            href="{{ route('mentor.weekly-reports.index', ['student_code' => $report->internship?->student?->student_code]) }}">Review</a>
                    </li>
                @empty
                    <li class="px-4 py-3 text-gray-500">Nothing pending.</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-mentor-dashboard-layout>