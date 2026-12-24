{{-- Save as: resources/views/internship/index.blade.php --}}
<x-student-dashboard-layout>

    @if (! $internship)
        <div class="max-w-2xl bg-white rounded-2xl border border-slate-200 p-8">
            <h2 class="text-slate-800 font-semibold text-lg">No Internship Found</h2>
            @if (config('ims.student_can_register_internship'))
            <p class="text-sm text-slate-500 mt-1">
                Already secured a placement? Register it below. A company mentor will verify it
                before you can start submitting weekly reports.
            </p>
            @else
            <p class="text-sm text-slate-500 mt-1">
                Your internship record has not been created yet. The college administrator creates it
                after your selection is confirmed on the Job Portal, then assigns your faculty supervisor
                and company mentor. You will be notified when it is ready.
            </p>
            @endif

            @if ($errors->any())
                <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (config('ims.student_can_register_internship'))
            <form method="POST" action="{{ route('internship.store') }}" class="mt-6 space-y-5"
                  x-data="{ companyId: '{{ old('company_id') }}' }">
                @csrf

                <div>
                    <label for="company_id" class="block text-sm font-medium text-slate-700 mb-1">Company</label>
                    <select id="company_id" name="company_id" x-model="companyId"
                            class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2 text-slate-700">
                        <option value="">My company isn't listed</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}">{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="!companyId" x-transition>
                    <label for="company_name" class="block text-sm font-medium text-slate-700 mb-1">Company name</label>
                    <input id="company_name" type="text" name="company_name" value="{{ old('company_name') }}"
                           class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2 text-slate-700">
                    <p class="text-xs text-slate-400 mt-1">An administrator will link unlisted companies before verification.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="position" class="block text-sm font-medium text-slate-700 mb-1">Position</label>
                        <input id="position" type="text" name="position" value="{{ old('position') }}" required
                               class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2 text-slate-700">
                    </div>
                    <div>
                        <label for="department" class="block text-sm font-medium text-slate-700 mb-1">Department <span class="text-slate-400 font-normal">(optional)</span></label>
                        <input id="department" type="text" name="department" value="{{ old('department') }}"
                               class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2 text-slate-700">
                    </div>
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-slate-700 mb-1">Start date</label>
                        <input id="start_date" type="date" name="start_date" value="{{ old('start_date') }}" required
                               class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2 text-slate-700">
                    </div>
                    <div>
                        <label for="end_date" class="block text-sm font-medium text-slate-700 mb-1">End date</label>
                        <input id="end_date" type="date" name="end_date" value="{{ old('end_date') }}" required
                               class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2 text-slate-700">
                    </div>
                </div>

                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg transition">
                    Submit for Verification
                </button>
            </form>
            @endif
        </div>
    @else
        @php
            $statusStyles = [
                'in_progress'          => 'text-emerald-600 bg-emerald-50',
                'completed'            => 'text-blue-600 bg-blue-50',
                'pending_verification' => 'text-amber-600 bg-amber-50',
                'pending_assignment'   => 'text-amber-600 bg-amber-50',
                'terminated'           => 'text-rose-600 bg-rose-50',
                'disputed'             => 'text-rose-600 bg-rose-50',
            ];
            $reportStatusStyles = [
                'PENDING'        => 'bg-amber-50 text-amber-600',
                'APPROVED'       => 'bg-emerald-50 text-emerald-600',
                'REJECTED'       => 'bg-rose-50 text-rose-600',
                'NEEDS_REVISION' => 'bg-orange-50 text-orange-600',
            ];
        @endphp

        <div class="space-y-6">

            {{-- ---------- Placement + Days Remaining ---------- --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-14 h-14 rounded-xl bg-blue-50 flex items-center justify-center shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7h-3V6a3 3 0 00-3-3h-4a3 3 0 00-3 3v1H4a1 1 0 00-1 1v11a2 2 0 002 2h14a2 2 0 002-2V8a1 1 0 00-1-1zM9 6a1 1 0 011-1h4a1 1 0 011 1v1H9V6z" />
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-slate-800 font-semibold text-lg">{{ $internship->company_name }}</h2>
                                <p class="text-sm text-blue-600 font-medium mt-0.5">{{ $internship->position }} &bull; {{ $internship->department }}</p>
                            </div>
                        </div>
                        <span class="text-xs font-semibold px-3 py-1 rounded-full whitespace-nowrap {{ $statusStyles[$internship->status] ?? 'text-slate-500 bg-slate-50' }}">
                            {{ ucwords(strtolower(str_replace('_', ' ', $internship->status))) }}
                        </span>
                    </div>

                    <div class="mt-6">
                        <div class="flex items-center justify-between text-xs font-medium text-slate-500 mb-2">
                            <span>Program Completion</span>
                            <span>{{ $internship->completion_percentage }}%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full bg-blue-600" style="width: {{ $internship->completion_percentage }}%"></div>
                        </div>
                    </div>
                </div>

                <div class="bg-blue-600 rounded-2xl p-6 text-white flex flex-col justify-between relative overflow-hidden">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-blue-300/60 absolute top-6 right-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <rect x="3" y="5" width="18" height="16" rx="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 3v4M8 3v4M3 10h18" />
                    </svg>

                    <div>
                        <p class="text-[11px] font-semibold tracking-widest text-blue-200 uppercase">Days Remaining</p>
                        <p class="text-4xl font-bold mt-2">{{ $internship->days_remaining }} Days</p>
                    </div>

                    <a href="#" class="mt-8 inline-flex items-center gap-1.5 text-sm font-medium text-white/90 hover:text-white transition">
                        View Calendar
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                        </svg>
                    </a>
                </div>
            </div>

            {{-- ---------- Internship Lifecycle ---------- --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-800 mb-8">Internship Lifecycle</h2>

                <div class="flex items-start">
                    @foreach ($lifecycleSteps as $step)
                        <div class="flex flex-col items-center text-center flex-1 px-2">
                            <div class="w-9 h-9 rounded-full flex items-center justify-center shrink-0
                                {{ $step['state'] === 'upcoming' ? 'bg-slate-100 text-slate-400' : 'bg-blue-600 text-white' }}">
                                @if ($step['state'] === 'done')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                @elseif ($step['state'] === 'current')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l2.5 2.5" />
                                        <circle cx="12" cy="12" r="9" stroke-linecap="round" />
                                    </svg>
                                @else
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v18M5 4h11l-2 3 2 3H5" />
                                    </svg>
                                @endif
                            </div>
                            <p class="mt-3 text-sm font-semibold {{ $step['state'] === 'upcoming' ? 'text-slate-400' : ($step['state'] === 'current' ? 'text-blue-600' : 'text-slate-800') }}">
                                {{ $step['title'] }}
                            </p>
                            <p class="text-xs text-slate-400 mt-0.5">{{ $step['date'] }}</p>
                        </div>

                        @if (!$loop->last)
                            <div class="flex-1 h-0.5 mt-[18px] {{ $step['state'] === 'done' ? 'bg-blue-600' : 'bg-slate-200' }}"></div>
                        @endif
                    @endforeach
                </div>
            </div>

            {{-- ---------- Weekly Reports + Key Contacts ---------- --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-semibold text-slate-800">Weekly Reports</h2>
                        <a href="{{ Route::has('reports.index') ? route('reports.index') : '#' }}"
                           class="inline-flex items-center gap-1 text-sm font-medium text-blue-600 hover:text-blue-700">
                            View All
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17L7 7m0 0v7m0-7h7" />
                            </svg>
                        </a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs text-slate-400 uppercase tracking-wide bg-slate-50">
                                    <th class="py-2.5 px-3 font-medium rounded-l-lg">Week</th>
                                    <th class="py-2.5 px-3 font-medium">Status</th>
                                    <th class="py-2.5 px-3 font-medium rounded-r-lg">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($weeklyReports as $report)
                                    <tr>
                                        <td class="py-3 px-3">
                                            <p class="font-medium text-slate-700">{{ $report['week'] }}</p>
                                            <p class="text-xs text-slate-400">{{ $report['period'] }}</p>
                                        </td>
                                        <td class="py-3 px-3">
                                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $reportStatusStyles[$report['status']] ?? 'bg-slate-50 text-slate-500' }}">
                                                {{ ucfirst(strtolower(str_replace('_', ' ', $report['status']))) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3">
                                            @if (Route::has('reports.show'))
                                                <a href="{{ route('reports.show', $report['id']) }}" class="text-blue-600 hover:text-blue-700 text-sm font-medium">View Report</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="py-6 px-3 text-center text-sm text-slate-400">No weekly reports submitted yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-6">
                    <h2 class="font-semibold text-slate-800 mb-4">Key Contacts</h2>

                    <div class="space-y-4">
                        @forelse ($keyContacts as $contact)
                            <div class="border border-slate-100 rounded-xl p-4">
                                <div class="flex items-center gap-3">
                                    <img src="https://ui-avatars.com/api/?name={{ urlencode($contact['avatar']) }}&background=e2e8f0&color=334155"
                                         alt="{{ $contact['name'] }}" class="w-10 h-10 rounded-full object-cover shrink-0">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-800 truncate">{{ $contact['name'] }}</p>
                                        <p class="text-xs text-blue-600 truncate">{{ $contact['role'] }}</p>
                                    </div>
                                </div>

                                <div class="flex gap-2 mt-3">
                                    @foreach ($contact['actions'] as $action)
                                        <a href="{{ $action === 'Email' ? 'mailto:'.$contact['email'] : 'tel:'.$contact['phone'] }}"
                                           class="flex-1 inline-flex items-center justify-center gap-1.5 text-xs font-medium text-slate-600 border border-slate-200 rounded-lg px-3 py-1.5 hover:bg-slate-50 transition">
                                            @if ($action === 'Email')
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                                </svg>
                                            @else
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.05 11.05 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                                </svg>
                                            @endif
                                            {{ $action }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400">No contacts assigned yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>
    @endif
</x-student-dashboard-layout>