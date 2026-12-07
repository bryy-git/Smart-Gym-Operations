<section class="gym-occupancy-card gym-heatmap" aria-labelledby="gym-heatmap-title"
    data-gym-heatmap data-history-url="{{ route($routePrefix.'.gym-occupancy.history', ['days' => 30]) }}">
    <div class="gym-occupancy-heading">
        <h2 id="gym-heatmap-title">Weekly Crowd Heatmap</h2>
        <p class="gym-heatmap-period" data-heatmap-period hidden></p>
    </div>
    <p id="gym-heatmap-description" class="gym-heatmap-description">Average number of people inside by weekday and hour over the last 30 completed days, rounded to the nearest whole person.</p>

    <p class="gym-heatmap-status" data-heatmap-status role="status" hidden></p>
    <button class="gym-heatmap-retry" data-heatmap-retry type="button" hidden>Retry loading heatmap</button>

    <div class="gym-heatmap-grid" data-heatmap-grid role="region" aria-labelledby="gym-heatmap-title" tabindex="0" hidden>
        <table aria-describedby="gym-heatmap-description">
            <caption class="visually-hidden">Average number of people inside the gym</caption>
            <thead><tr><th scope="col">Day</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>

    <ul class="gym-heatmap-legend" data-heatmap-legend aria-label="Heatmap legend" hidden>
        <li><span data-level="low" aria-hidden="true"></span>Lower average</li>
        <li><span data-level="medium" aria-hidden="true"></span>Mid-range</li>
        <li><span data-level="high" aria-hidden="true"></span>Higher average</li>
        <li><span data-level="closed" aria-hidden="true">&ndash;</span>Closed</li>
        <li><span data-level="unrecorded" aria-hidden="true">&middot;</span>No records</li>
    </ul>
</section>
