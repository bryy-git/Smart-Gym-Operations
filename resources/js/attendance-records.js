export function initializeAttendanceRecords(signal) {
    let records = document.getElementById('attendance-records');
    const count = document.getElementById('attendance-session-count');
    if (!records || !count) return;

    const url = window.location.href;
    let refreshing = false;

    const canRefresh = () =>
        !signal.aborted && !document.hidden && records.isConnected
        && !records.contains(document.activeElement)
        && !records.querySelector('form[aria-busy="true"]');

    async function refreshRecords() {
        if (refreshing || !canRefresh()) return;

        refreshing = true;
        try {
            const response = await fetch(url, {
                headers: { 'X-Attendance-Records': '1' },
                signal,
                cache: 'no-store',
                redirect: 'error',
            });
            if (!response.ok) return;

            const html = await response.text();
            const latest = new DOMParser().parseFromString(html, 'text/html').getElementById('attendance-records');
            if (!latest || !canRefresh()) return;

            if (latest.dataset.sessionCount !== records.dataset.sessionCount || latest.innerHTML !== records.innerHTML) {
                records.replaceWith(latest);
                records = latest;
                if (count.textContent !== latest.dataset.sessionCount) {
                    count.textContent = latest.dataset.sessionCount;
                }
            }
        } catch {
            // Keep the current records and retry on the next interval.
        } finally {
            refreshing = false;
        }
    }

    const timer = window.setInterval(refreshRecords, 3000);
    document.addEventListener('visibilitychange', refreshRecords, { signal });
    signal.addEventListener('abort', () => window.clearInterval(timer), { once: true });
}
