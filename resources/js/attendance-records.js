export function initializeAttendanceRecords(signal) {
    let records = document.getElementById('attendance-records');
    const count = document.getElementById('attendance-session-count');
    const value = document.querySelector('#occupancy-value[data-attendance-revision]');
    if (!records || !count || !value) return;

    const url = window.location.href;
    const description = document.getElementById('occupancy-description');
    const meter = document.getElementById('occupancy-meter');
    const warning = document.getElementById('occupancy-warning');
    const errorMessage = document.getElementById('occupancy-error');
    const formatter = new Intl.NumberFormat(document.documentElement.lang);
    let pendingRecords;
    let refreshing = false;

    function updateOccupancy({ occupancy, maximum_capacity: capacity, at_capacity: atCapacity }) {
        const currentCount = formatter.format(occupancy);
        const displayValue = capacity === null ? currentCount : currentCount + ' / ' + formatter.format(capacity);
        if (value.textContent.trim() !== displayValue) value.textContent = displayValue;
        description.textContent = capacity === null
            ? 'People in the gym. No capacity limit configured.'
            : 'People in the gym / maximum capacity';
        meter.hidden = capacity === null;
        meter.max = capacity ?? 1;
        meter.value = Math.min(occupancy, meter.max);
        const message = capacity !== null && occupancy > capacity
            ? 'Over capacity. Valid check-ins are still allowed.'
            : 'At capacity. Valid check-ins are still allowed.';
        if (warning.textContent.trim() !== message) warning.textContent = message;
        warning.hidden = !atCapacity;
    }

    function updateRecords() {
        if (!pendingRecords || records.contains(document.activeElement) || records.querySelector('form[aria-busy="true"]')) return;

        const latest = pendingRecords;
        pendingRecords = undefined;
        if (latest.dataset.sessionCount !== records.dataset.sessionCount || latest.innerHTML !== records.innerHTML) {
            records.replaceWith(latest);
            records = latest;
            if (count.textContent !== latest.dataset.sessionCount) count.textContent = latest.dataset.sessionCount;
        }
    }

    async function refreshAttendance() {
        if (signal.aborted || document.hidden || !records.isConnected) return;
        updateRecords();
        if (refreshing) return;

        refreshing = true;
        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Attendance-Revision': value.dataset.attendanceRevision },
                signal: AbortSignal.any([signal, AbortSignal.timeout(8000)]),
                cache: 'no-store',
                redirect: 'error',
            });
            if (response.status !== 204) {
                if (!response.ok) throw new Error('Attendance refresh failed');
                const snapshot = await response.json();
                const latest = new DOMParser().parseFromString(snapshot.records, 'text/html').getElementById('attendance-records');
                if (!latest) throw new Error('Attendance records missing from response');
                if (signal.aborted || document.hidden || !records.isConnected) return;

                updateOccupancy(snapshot.occupancy);
                pendingRecords = latest;
                updateRecords();
                value.dataset.attendanceRevision = snapshot.revision;
            }
            if (!signal.aborted && records.isConnected) errorMessage.hidden = true;
        } catch {
            if (!signal.aborted && !document.hidden && records.isConnected) errorMessage.hidden = false;
        } finally {
            refreshing = false;
        }
    }

    const timer = window.setInterval(refreshAttendance, 3000);
    document.addEventListener('visibilitychange', refreshAttendance, { signal });
    signal.addEventListener('abort', () => window.clearInterval(timer), { once: true });
}
