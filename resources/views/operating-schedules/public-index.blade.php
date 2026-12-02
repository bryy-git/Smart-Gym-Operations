@extends($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.account')

@section('title', 'Gym Hours')

@section('content')
<div class="record-directory gym-hours-page">
    <header class="record-directory-heading">
        <div>
            <h1>Gym Hours</h1>
            <p>Philippine time (UTC+8)</p>
        </div>
    </header>

    <div class="gym-hours-layout">
        <section class="record-directory-panel" aria-labelledby="gym-weekly-hours">
            <div class="record-directory-list-heading gym-hours-panel-heading">
                <h2 id="gym-weekly-hours">Weekly schedule</h2>
            </div>
            <table class="gym-hours-table" aria-labelledby="gym-weekly-hours">
                <thead>
                    <tr><th scope="col">Day</th><th scope="col">Regular hours</th></tr>
                </thead>
                <tbody>
                    @foreach ($dayNames as $day => $dayName)
                        @php
                            $daySchedules = $schedules->get($day, collect());
                            $isToday = $day === $today->dayOfWeekIso;
                        @endphp
                        <tr @class(['gym-hours-current-day' => $isToday])>
                            <th scope="row">
                                <span class="gym-hours-day">
                                    {{ $dayName }}
                                    @if ($isToday)
                                        <span class="record-directory-status record-directory-status-active">Today</span>
                                    @endif
                                </span>
                            </th>
                            <td>
                                @if ($daySchedules->isEmpty())
                                    <span class="record-directory-meta">Closed</span>
                                @else
                                    <div class="gym-hours-intervals">
                                        @foreach ($daySchedules as $schedule)
                                            @php
                                                $opens = $today->copy()->setTimeFromTimeString($schedule->opening_time);
                                                $closes = $today->copy()->setTimeFromTimeString($schedule->closing_time);
                                            @endphp
                                            <span><time datetime="{{ $opens->format('H:i') }}">{{ $opens->format('g:i A') }}</time>–<time datetime="{{ $closes->format('H:i') }}">{{ $closes->format('g:i A') }}</time></span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="record-directory-panel" aria-labelledby="gym-closure-notices">
            <div class="record-directory-list-heading gym-hours-panel-heading">
                <h2 id="gym-closure-notices">Closure notices</h2>
            </div>
            @forelse ($closures as $closure)
                @php
                    $starts = $closure->start_datetime->setTimezone($today->timezone);
                    $ends = $closure->end_datetime->setTimezone($today->timezone);
                @endphp
                <article class="record-directory-entry gym-hours-closure">
                    <div class="record-directory-list-heading">
                        <h3>{{ $closure->title }}</h3>
                        <span @class(['record-directory-status', 'record-directory-status-attention' => $closure->display_status === 'Active'])>{{ $closure->display_status === 'Active' ? 'In effect' : 'Scheduled' }}</span>
                    </div>
                    <p class="record-directory-meta">
                        <time datetime="{{ $starts->toIso8601String() }}">{{ $starts->format('D, M j · g:i A') }}</time>
                        to <time datetime="{{ $ends->toIso8601String() }}">{{ $ends->format($starts->isSameDay($ends) ? 'g:i A' : 'D, M j · g:i A') }}</time>
                    </p>
                    @if (filled($closure->reason))
                        <p class="gym-hours-closure-details">{{ $closure->reason }}</p>
                    @endif
                </article>
            @empty
                <div class="record-directory-entry">
                    <p class="record-directory-meta">No active or upcoming closures.</p>
                </div>
            @endforelse
        </section>
    </div>
</div>
@endsection
