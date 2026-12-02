<section class="record-directory-panel member-dashboard-card" aria-labelledby="member-gym-hours">
    <div class="record-directory-list-heading">
        <h2 id="member-gym-hours">Gym Hours Today</h2>
        <a href="{{ route('member.operating-schedules.index') }}">View weekly schedule</a>
    </div>

    <div class="member-gym-hours-status">
        <span @class(['record-directory-status', 'record-directory-status-active' => $gymHours['closesAt'] !== null])>
            @if ($gymHours['closesAt'])
                Open now
            @elseif ($gymHours['intervals'] === [])
                Closed today
            @else
                Closed now
            @endif
        </span>
        @if ($gymHours['closesAt'])
            <p>Closes at <time datetime="{{ $gymHours['closesAt']->toIso8601String() }}">{{ $gymHours['closesAt']->format('g:i A') }}</time></p>
        @elseif ($gymHours['opensAt'])
            @php
                $openingDay = match (true) {
                    $gymHours['opensAt']->isSameDay($gymHours['date']) => 'today',
                    $gymHours['opensAt']->isSameDay($gymHours['date']->copy()->addDay()) => 'tomorrow',
                    default => $gymHours['opensAt']->format('D, M j'),
                };
            @endphp
            <p>Opens <time datetime="{{ $gymHours['opensAt']->toIso8601String() }}">{{ $openingDay }} at {{ $gymHours['opensAt']->format('g:i A') }}</time></p>
        @endif
    </div>

    @if ($gymHours['intervals'] !== [])
        <div class="member-gym-hours-today">
            <p class="record-directory-meta">Today’s hours</p>
            <ul role="list">
                @foreach ($gymHours['intervals'] as $interval)
                    <li><time datetime="{{ $interval['start']->toIso8601String() }}">{{ $interval['start']->format('g:i A') }}</time>–<time datetime="{{ $interval['end']->toIso8601String() }}">{{ $interval['end']->format('g:i A') }}</time></li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($gymHours['closure'])
        <p class="record-directory-meta"><strong>Closure notice</strong> · {{ $gymHours['closure']->title }}</p>
    @endif
</section>
