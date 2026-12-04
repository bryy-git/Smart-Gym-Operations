<section class="gym-occupancy-card gym-occupancy-summary" aria-labelledby="gym-occupancy-summary-title" data-crowd="unconfigured">
    <div class="gym-occupancy-heading">
        <h2 id="gym-occupancy-summary-title">{{ $dashboard ? 'Gym Occupancy' : 'Current occupancy' }}</h2>
        <span class="gym-occupancy-live" data-gym-live hidden>Live</span>
    </div>
    <dl class="gym-occupancy-numbers">
        <div><dt>Currently inside</dt><dd data-gym-metric="occupancy">{{ isset($initialCount) ? number_format($initialCount) : '–' }}</dd></div>
        <div><dt>Max capacity</dt><dd data-gym-metric="maximum_capacity">–</dd></div>
        <div><dt>Available slots</dt><dd data-gym-metric="available_slots">–</dd></div>
    </dl>
    <progress aria-label="Gym capacity used" max="100" value="0" data-gym-meter hidden></progress>
    <div class="gym-occupancy-reading">
        <span data-gym-crowd>Loading occupancy…</span>
        <strong data-gym-percent></strong>
    </div>
    <div class="gym-occupancy-footer">
        <span>Last updated <time data-gym-updated>–</time></span>
        @if (! $dashboard && $routePrefix === 'admin')
            <a href="{{ route('admin.attendance.index') }}">Manage capacity</a>
        @endif
    </div>
    <p class="gym-occupancy-error" data-gym-live-error role="status" hidden></p>
</section>
