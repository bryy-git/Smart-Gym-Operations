export const initializeOccupancy = (signal) => {
    document.querySelectorAll('[data-gym-occupancy]').forEach((root) => initializeGymOccupancy(root, signal));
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
