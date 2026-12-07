const pause = () => new Promise((resolve) => setTimeout(resolve, 650));

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-scan-rfid]');
    if (!button) return;

    const enrollment = button.closest('[data-rfid-enrollment]');
    const form = button.closest('form');
    const input = enrollment.querySelector('[name=rfid_uid]');
    const feedback = enrollment.querySelector('[role=status]');
    const dialog = enrollment.closest('dialog');
    const headers = {
        Accept: 'application/json',
        'X-CSRF-TOKEN': form.querySelector('[name=_token]').value,
    };
    let stopped = false;
    let scanUrl;
    let captured = false;

    const cancelPending = () => {
        if (scanUrl && !captured) {
            fetch(scanUrl, { method: 'DELETE', headers, keepalive: true }).catch(() => {});
            scanUrl = undefined;
        }
    };
    const stop = () => {
        stopped = true;
        button.disabled = false;
        feedback.textContent = 'Scan cancelled.';
        cancelPending();
    };

    button.disabled = true;
    feedback.textContent = 'Starting RFID scan…';
    dialog?.addEventListener('close', stop);
    document.addEventListener('turbo:before-cache', stop);
    window.addEventListener('pagehide', stop);

    try {
        const started = await fetch(enrollment.dataset.enrollmentUrl, {
            method: 'POST', headers, signal: AbortSignal.timeout(6000),
        });
        if (!started.ok) {
            if (!stopped) {
                feedback.textContent = started.status === 409
                    ? 'Another card scan is in progress. Try again shortly.'
                    : 'Unable to start the scan. Refresh the page and try again.';
            }
            return;
        }
        ({ url: scanUrl } = await started.json());
        if (!stopped) feedback.textContent = 'Tap the unassigned card on either RFID reader now.';

        const deadline = Date.now() + 28000;
        while (!stopped && Date.now() < deadline) {
            await pause();
            if (stopped) return;

            const response = await fetch(scanUrl, { headers, signal: AbortSignal.timeout(6000) });
            if (!response.ok) throw new Error('Unable to check scan');
            const result = await response.json();
            if (stopped) return;

            if (result.status === 'captured') {
                captured = true;
                input.value = result.uid;
                feedback.textContent = 'Card scanned. Save the form to assign it.';
                return;
            }
            if (result.status === 'expired') break;
        }
        if (!stopped) feedback.textContent = 'No card received. Check the ESP32 Wi-Fi and try again.';
    } catch {
        if (!stopped) feedback.textContent = 'Unable to check the scan. Check your connection and try again.';
    } finally {
        dialog?.removeEventListener('close', stop);
        document.removeEventListener('turbo:before-cache', stop);
        window.removeEventListener('pagehide', stop);
        button.disabled = false;
        cancelPending();
    }
});
