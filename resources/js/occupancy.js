export const initializeOccupancy = (signal) => {
    const value = document.getElementById('occupancy-value');
    if (!value) return;

    const description = document.getElementById('occupancy-description');
    const meter = document.getElementById('occupancy-meter');
    const warning = document.getElementById('occupancy-warning');
    const errorMessage = document.getElementById('occupancy-error');
    const formatter = new Intl.NumberFormat(document.documentElement.lang);

    async function refreshOccupancy() {
        try {
            const response = await fetch(value.dataset.occupancyEndpoint, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal,
                cache: 'no-store',
            });
            if (!response.ok) {
                throw new Error('Occupancy request failed');
            }

            const { occupancy, maximum_capacity: capacity = null, at_capacity: atCapacity } = await response.json();
            const count = formatter.format(occupancy);
            const displayValue = capacity === null ? count : count + ' / ' + formatter.format(capacity);
            if (value.textContent.trim() !== displayValue) value.textContent = displayValue;
            errorMessage.hidden = true;

            if (!meter) return;

            description.textContent = capacity === null
                ? 'People in the gym. No capacity limit configured.'
                : 'People in the gym / maximum capacity';
            meter.hidden = capacity === null;
            meter.max = capacity ?? 1;
            meter.value = Math.min(occupancy, meter.max);
            const message = capacity !== null && occupancy > capacity
                ? 'Over capacity. Valid check-ins are still allowed.'
                : 'At capacity. Valid check-ins are still allowed.';
            if (warning.textContent.trim() !== message) {
                warning.textContent = message;
            }
            warning.hidden = !atCapacity;
        } catch {
            if (!signal.aborted) errorMessage.hidden = false;
        }
    }

    refreshOccupancy();
    const timer = window.setInterval(refreshOccupancy, 5000);
    signal.addEventListener('abort', () => window.clearInterval(timer), { once: true });
};
