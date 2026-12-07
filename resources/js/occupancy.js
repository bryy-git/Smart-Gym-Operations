export const initializeOccupancy = (signal) => {
    document.querySelectorAll('[data-gym-occupancy]').forEach((root) => initializeGymOccupancy(root, signal));
    document.querySelectorAll('[data-gym-heatmap]').forEach((root) => initializeHeatmap(root, signal));
};

const number = new Intl.NumberFormat('en-PH', { maximumFractionDigits: 4 });
const timestamp = new Intl.DateTimeFormat('en-PH', {
    hour: 'numeric', minute: '2-digit', second: '2-digit', hour12: true, timeZone: 'Asia/Manila',
});
const countLabel = (value) => value === null || value === undefined ? '–' : number.format(value);
const statusLabels = {
    quiet: 'Not busy', moderate: 'Moderately busy', busy: 'Very busy', full: 'Full',
    over: 'Over capacity', unconfigured: 'Capacity unavailable',
};

const weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
const historyDate = new Intl.DateTimeFormat('en-PH', {
    month: 'short', day: 'numeric', year: 'numeric', timeZone: 'UTC',
});
const hourLabel = (hour) => `${hour % 12 || 12} ${hour < 12 ? 'AM' : 'PM'}`;

const renderHeatmap = (grid, hours, heatmap) => {
    const highestCount = Math.round(Math.max(0, ...heatmap.flatMap(({ cells }) => cells.map(({ average }) => average ?? 0))));
    const header = grid.querySelector('thead tr');
    const body = grid.querySelector('tbody');

    for (const { hour } of hours) {
        const heading = document.createElement('th');
        heading.scope = 'col';
        heading.textContent = hourLabel(hour);
        header.append(heading);
    }

    for (const { weekday, cells } of heatmap) {
        const row = body.insertRow();
        const day = document.createElement('th');
        day.scope = 'row';
        day.textContent = weekdays[weekday - 1];
        row.append(day);

        for (const { average, open } of cells) {
            const cell = row.insertCell();
            if (average === null) {
                cell.dataset.level = open ? 'unrecorded' : 'closed';
                const mark = document.createElement('span');
                mark.setAttribute('aria-hidden', 'true');
                mark.textContent = open ? '·' : '–';
                const label = document.createElement('span');
                label.className = 'visually-hidden';
                label.textContent = open ? 'No records' : 'Closed';
                cell.append(mark, label);
                continue;
            }

            const count = Math.round(average);
            const ratio = highestCount > 0 ? count / highestCount : 0;
            cell.dataset.level = ratio >= 2 / 3 ? 'high' : ratio >= 1 / 3 ? 'medium' : 'low';
            cell.textContent = countLabel(count);
        }
    }
};

const initializeHeatmap = (root, signal) => {
    const grid = root.querySelector('[data-heatmap-grid]');
    const legend = root.querySelector('[data-heatmap-legend]');
    const period = root.querySelector('[data-heatmap-period]');
    const status = root.querySelector('[data-heatmap-status]');
    const retry = root.querySelector('[data-heatmap-retry]');

    const load = async () => {
        status.hidden = false;
        status.textContent = 'Loading attendance history…';
        retry.disabled = true;

        try {
            const response = await fetch(root.dataset.historyUrl, {
                headers: { Accept: 'application/json' },
                signal: AbortSignal.any([signal, AbortSignal.timeout(10000)]),
                cache: 'no-store',
            });
            if (!response.ok) throw new Error('Occupancy history request failed');
            const { from, through, average, hours, heatmap } = await response.json();
            if (signal.aborted) return;

            const dateRange = historyDate.formatRange(new Date(from), new Date(through));
            const hasHours = hours.length > 0;
            if (hasHours) renderHeatmap(grid, hours, heatmap);

            period.textContent = dateRange;
            period.hidden = false;
            grid.hidden = !hasHours;
            legend.hidden = !hasHours;
            status.textContent = '';
            if (!hasHours) status.textContent = 'No operating hours were available for this period.';
            else if (average === null) status.textContent = 'No attendance history is available for this period yet.';
            status.hidden = status.textContent === '';
            retry.hidden = true;
        } catch {
            if (signal.aborted) return;
            status.textContent = 'Could not load the weekly heatmap.';
            retry.hidden = false;
        } finally {
            retry.disabled = false;
        }
    };

    retry.addEventListener('click', load, { signal });
    load();
};

const initializeGymOccupancy = (root, signal) => {
    const find = (name) => root.querySelector(`[data-gym-${name}]`);
    const update = (node, text) => {
        if (node && node.textContent !== text) node.textContent = text;
    };
    const summary = root.querySelector('.gym-occupancy-summary');
    const metrics = root.querySelectorAll('[data-gym-metric]');
    const meter = find('meter');
    const updated = find('updated');
    const liveBadge = find('live');
    const liveError = find('live-error');
    let live;
    let revision = 'initial';
    let running = false;
    let lastSuccess = 0;
    let staleTimer;

    const reportLiveError = () => {
        liveBadge.hidden = true;
        liveError.hidden = false;
        update(liveError, live
            ? 'Live connection interrupted. Showing the last available reading.'
            : 'Live occupancy is temporarily unavailable. Retrying automatically.');
        if (!live) {
            update(find('crowd'), 'Live reading unavailable');
        }
    };

    const refreshLive = async () => {
        if (running || signal.aborted || document.hidden) return;
        running = true;

        try {
            const response = await fetch(root.dataset.liveUrl, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-Occupancy-Revision': revision,
                },
                signal: AbortSignal.any([signal, AbortSignal.timeout(8000)]),
                cache: 'no-store',
            });
            if (!response.ok) throw new Error('Occupancy request failed');
            const snapshot = response.status === 204 ? null : await response.json();
            if (signal.aborted) return;

            if (snapshot) {
                live = snapshot;
                summary.dataset.crowd = live.status;
                for (const metric of metrics) update(metric, countLabel(live[metric.dataset.gymMetric]));
                update(find('crowd'), statusLabels[live.status]);
                update(find('percent'), live.percentage === null ? '' : `${number.format(live.percentage)}% occupied`);
                meter.hidden = live.percentage === null;
                meter.value = Math.min(live.percentage ?? 0, 100);
            }

            revision = response.headers.get('X-Occupancy-Revision') ?? 'initial';
            const checkedAt = response.headers.get('X-Occupancy-Checked-At') ?? live.updated_at;
            updated.dateTime = checkedAt;
            update(updated, `${timestamp.format(new Date(checkedAt))} PHT`);
            lastSuccess = Date.now();
            window.clearTimeout(staleTimer);
            staleTimer = window.setTimeout(reportLiveError, 25000);
            liveBadge.hidden = false;
            liveError.hidden = true;
        } catch {
            if (!signal.aborted) reportLiveError();
        } finally {
            running = false;
        }
    };

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) return;
        if (live && Date.now() - lastSuccess >= 25000) reportLiveError();
        refreshLive();
    }, { signal });
    const timer = window.setInterval(refreshLive, Number(root.dataset.liveRefreshInterval || 10000));
    signal.addEventListener('abort', () => {
        window.clearInterval(timer);
        window.clearTimeout(staleTimer);
    }, { once: true });
    refreshLive();
};
