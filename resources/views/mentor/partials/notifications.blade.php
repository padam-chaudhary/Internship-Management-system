<x-mentor-dashboard-layout :mentor="$mentor">
    <div class="p-6 space-y-6">
        <div class="flex justify-between items-center">
            <h1 class="text-xl font-semibold">Notifications <span class="text-sm text-gray-500">({{ $unreadCount }}
                    unread)</span></h1>
            <form method="POST" action="{{ route('mentor.notifications.readAll') }}">
                @csrf @method('PATCH')
                <button class="text-blue-600">Mark all read</button>
            </form>
        </div>

        <div class="flex gap-3 text-sm">
            @foreach ($filters as $f)
                <a href="{{ route('mentor.notifications.index', ['filter' => $f]) }}"
                    class="{{ $activeFilter === $f ? 'font-semibold underline' : 'text-gray-600' }}">{{ $f }}</a>
            @endforeach
        </div>

        @if ($quickStats)
            <p class="text-sm text-gray-600">{{ $quickStats['activeInterns'] }} active interns &middot;
                {{ $quickStats['reportsPending'] }} reports pending &middot; {{ $quickStats['evaluationsDue'] }} evaluations
                due</p>
        @endif

        @foreach (['Today' => $todayNotifications, 'Yesterday' => $yesterdayNotifications, 'Earlier' => $earlierNotifications] as $heading => $group)
            @if ($group->isNotEmpty())
                <h2 class="font-semibold">{{ $heading }}</h2>
                <ul class="bg-white rounded shadow divide-y">
                    @foreach ($group as $n)
                        <li class="px-4 py-3 flex justify-between gap-4 {{ $n->read_at ? 'text-gray-500' : '' }}">
                            <div>
                                <div class="font-medium">{{ $n->title }}</div>
                                <div class="text-sm">{{ $n->body }}</div>
                            </div>
                            <div class="flex gap-2 text-sm shrink-0">
                                @unless ($n->read_at)
                                    <form method="POST" action="{{ route('mentor.notifications.read', $n) }}">@csrf
                                        @method('PATCH')<button class="text-blue-600">Read</button></form>
                                @endunless
                                <form method="POST" action="{{ route('mentor.notifications.destroy', $n) }}">@csrf
                                    @method('DELETE')<button class="text-red-600">Delete</button></form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endforeach

        @if ($todayNotifications->isEmpty() && $yesterdayNotifications->isEmpty() && $earlierNotifications->isEmpty())
            <p class="text-gray-500">No notifications.</p>
        @endif
    </div>
</x-mentor-dashboard-layout>