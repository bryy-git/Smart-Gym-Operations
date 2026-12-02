const uidLine = /^(?:(?:ENTRY|EXIT) )?UID:\s*([A-F\d:]+)$/i;
const validUid = /^(?:[A-F\d]{8}|[A-F\d]{14}|[A-F\d]{20})$/i;

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-scan-rfid]');
    if (!button) {
        return;
    }

    const enrollment = button.closest('[data-rfid-enrollment]');
    const input = enrollment.querySelector('#rfid_uid');
    const feedback = enrollment.querySelector('#rfid-feedback');
    if (!navigator.serial) {
        feedback.textContent = 'Open this page in desktop Chrome on localhost or HTTPS to scan by USB.';
        return;
    }

    let port;
    let reader;
    let writer;
    let timeout;
    let probe;
    let opened = false;
    let timedOut = false;
    const stopReading = () => {
        clearInterval(probe);
        return reader?.cancel().catch(() => {});
    };
    button.disabled = true;
    document.addEventListener('turbo:before-cache', stopReading);

    try {
        port = await navigator.serial.requestPort();
        await port.open({ baudRate: 115200 });
        opened = true;
        if (!enrollment.isConnected) {
            return;
        }

        reader = port.readable.getReader();
        writer = port.writable.getWriter();
        const decoder = new TextDecoder();
        const encoder = new TextEncoder();
        let pending = '';
        let ready = false;
        feedback.textContent = 'Preparing the RFID reader…';
        const timeOut = () => {
            timedOut = true;
            stopReading();
        };
        probe = setInterval(() => writer.write(encoder.encode('E')).catch(stopReading), 500);
        timeout = setTimeout(timeOut, 8000);

        while (true) {
            const { done, value } = await reader.read();
            if (done) {
                if (!timedOut) {
                    feedback.textContent = 'Reader disconnected. Reconnect the ESP32 and try again.';
                } else {
                    feedback.textContent = ready
                        ? 'No card detected. Try scanning again.'
                        : 'The ESP32 did not respond. Select its USB port and try again.';
                }
                break;
            }
            const lines = (pending + decoder.decode(value, { stream: true })).split('\n');
            pending = lines.pop().slice(-256);
            for (const line of lines) {
                if (!ready && line.trim() === 'RFID enrollment ready.') {
                    ready = true;
                    clearInterval(probe);
                    clearTimeout(timeout);
                    timeout = setTimeout(timeOut, 20000);
                    feedback.textContent = 'Tap the card on either RFID reader.';
                    continue;
                }
                if (!ready) {
                    continue;
                }
                const uid = line.trim().match(uidLine)?.[1].replaceAll(':', '').toUpperCase();
                if (uid && validUid.test(uid)) {
                    input.value = uid;
                    feedback.textContent = input.readOnly
                        ? 'Card added. It will be registered when you create the member.'
                        : 'Card scanned. Click Save Changes to assign it.';
                    return;
                }
            }
        }
    } catch (error) {
        feedback.textContent = error.name === 'NotFoundError'
            ? 'No serial port selected. Try scanning again.'
            : 'Could not read the ESP32. Close the PlatformIO Monitor and try again.';
    } finally {
        clearInterval(probe);
        clearTimeout(timeout);
        document.removeEventListener('turbo:before-cache', stopReading);
        reader?.releaseLock();
        if (writer) {
            await writer.write(new Uint8Array([65])).catch(() => {}); // Resume attendance scans.
            writer.releaseLock();
        }
        if (opened) {
            await port.close().catch(() => {});
        }
        button.disabled = false;
    }
});
