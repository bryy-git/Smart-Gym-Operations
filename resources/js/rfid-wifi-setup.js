const encoder = new TextEncoder();
const lastNetworkKey = 'smartgym.rfid.last-saved-ssid';
const encodeHex = (bytes) => Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

const messages = {
    'RFID-WIFI SAVED': 'Device ready. Wi-Fi is saved and the attendance server responded.',
    'RFID-WIFI SERVER-ERROR': 'Wi-Fi connected, but the ESP32 could not verify the attendance server. Check the firmware URL, TLS certificate and network access. The previous settings were kept.',
    'RFID-WIFI AUTH-ERROR': 'Wi-Fi connected, but Laravel rejected this ESP32. Check the device token. The previous settings were kept.',
    'RFID-WIFI FAILED': 'Could not connect. Check the Wi-Fi name and password. The previous settings were kept.',
    'RFID-WIFI INVALID': 'The ESP32 rejected the Wi-Fi settings.',
    'RFID-WIFI STORAGE-ERROR': 'The ESP32 could not save the settings. The previous settings were kept.',
    'RFID-WIFI BUSY': 'The ESP32 is already testing Wi-Fi settings. Wait a moment and try again.',
};

function checkSerialAccess(feedback) {
    if (!window.isSecureContext) {
        const localUrl = new URL(window.location.pathname, window.location.origin);
        localUrl.hostname = 'localhost';
        const link = document.createElement('a');
        link.href = localUrl.href;
        link.textContent = 'Open RFID setup on localhost';
        feedback.replaceChildren('This address cannot access USB serial. On the computer running Laravel, ', link, '.');
        return false;
    }

    if (!navigator.serial) {
        feedback.textContent = 'Web Serial is unavailable in this browser. Update your desktop browser or open this page in desktop Chrome.';
        return false;
    }

    return true;
}

export function initializeRfidWifiSetup() {
    const panel = document.querySelector('[data-rfid-wifi-setup]');
    if (!panel) return;

    checkSerialAccess(panel.querySelector('[data-rfid-wifi-status]'));
    const summary = panel.querySelector('[data-rfid-last-network]');

    let savedNetwork;
    try {
        savedNetwork = localStorage.getItem(lastNetworkKey);
    } catch {
        return;
    }
    if (!savedNetwork) return;

    summary.querySelector('[data-rfid-last-ssid]').textContent = savedNetwork;
    summary.hidden = false;
}

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-save-rfid-wifi]');
    if (!button) return;

    const panel = button.closest('[data-rfid-wifi-setup]');
    const ssid = panel.querySelector('#rfid-wifi-ssid');
    const password = panel.querySelector('#rfid-wifi-password');
    const feedback = panel.querySelector('[data-rfid-wifi-status]');
    if (!checkSerialAccess(feedback)) return;

    const ssidBytes = encoder.encode(ssid.value);
    if (!ssidBytes.length || ssidBytes.length > 32 || ssidBytes.includes(0)) {
        feedback.textContent = 'Enter a Wi-Fi name between 1 and 32 bytes.';
        return;
    }
    if (password.value && !/^(?:[ -~]{8,63}|[0-9a-f]{64})$/i.test(password.value)) {
        feedback.textContent = 'Use 8–63 printable characters or a 64-character hexadecimal key.';
        return;
    }
    let attendanceUrl;
    try {
        attendanceUrl = new URL(panel.dataset.attendanceEndpoint);
    } catch {
        // Validation below handles a missing or invalid server URL.
    }
    const privateHttp = attendanceUrl?.protocol === 'http:' &&
        /^(?:10\.\d{1,3}|192\.168|172\.(?:1[6-9]|2\d|3[01]))\.\d{1,3}\.\d{1,3}$/.test(attendanceUrl.hostname);
    if (!attendanceUrl || (attendanceUrl.protocol !== 'https:' && !privateHttp)
        || attendanceUrl.username || attendanceUrl.password || attendanceUrl.search || attendanceUrl.hash
        || !attendanceUrl.pathname.endsWith('/api/rfid/scans') || attendanceUrl.href.length > 200) {
        feedback.textContent = 'The attendance server URL is unavailable. Check APP_URL for a hosted site or connect to the local gym network.';
        return;
    }

    let port;
    let reader;
    let writer;
    let probe;
    let timeout;
    let opened = false;
    let timedOut = false;
    let sent = false;
    const passwordBytes = encoder.encode(password.value);
    const stopReading = () => {
        clearInterval(probe);
        return reader?.cancel().catch(() => {});
    };
    const restoreInputs = () => {
        button.disabled = false;
        ssid.readOnly = false;
        password.readOnly = false;
    };
    const beforeCache = () => {
        password.value = '';
        restoreInputs();
        stopReading();
    };
    button.disabled = true;
    ssid.readOnly = true;
    password.readOnly = true;
    document.addEventListener('turbo:before-cache', beforeCache);

    try {
        port = await navigator.serial.requestPort();
        await port.open({ baudRate: 115200 });
        opened = true;
        if (!panel.isConnected) return;

        reader = port.readable.getReader();
        writer = port.writable.getWriter();
        const decoder = new TextDecoder();
        let pending = '';
        feedback.textContent = 'Waiting for the ESP32. Keep the USB cable connected.';
        probe = setInterval(() => writer.write(encoder.encode('?')).catch(stopReading), 500);
        timeout = setTimeout(() => {
            timedOut = true;
            stopReading();
        }, 32000);

        while (true) {
            const { done, value } = await reader.read();
            if (done) {
                feedback.textContent = timedOut && !sent
                    ? 'Wi-Fi setup firmware did not respond. Check the selected port and firmware.'
                    : 'No confirmation received. Keep the ESP32 connected and try again.';
                break;
            }
            const lines = (pending + decoder.decode(value, { stream: true })).split('\n');
            pending = lines.pop().slice(-256);
            for (const rawLine of lines) {
                const line = rawLine.trim();
                if (!sent && (line === 'RFID-WIFI READY' || line === 'RFID-WIFI READY 2')) {
                    feedback.textContent = 'Upload the latest Wi-Fi setup firmware to check the attendance server automatically.';
                    return;
                } else if (!sent && line === 'RFID-WIFI READY 3') {
                    clearInterval(probe);
                    sent = true;
                    const endpointHex = encodeHex(encoder.encode(attendanceUrl.href));
                    await writer.write(encoder.encode(`W${encodeHex(ssidBytes)}:${encodeHex(passwordBytes)}:${endpointHex}\n`));
                    feedback.textContent = 'Testing Wi-Fi and the attendance server…';
                } else if (sent && Object.hasOwn(messages, line)) {
                    feedback.textContent = messages[line];
                    if (line === 'RFID-WIFI SAVED') {
                        password.value = '';
                        try {
                            localStorage.setItem(lastNetworkKey, ssid.value);
                        } catch {
                            // The ESP32 has already saved the settings.
                        }
                        initializeRfidWifiSetup();
                    }
                    return;
                }
            }
        }
    } catch (error) {
        if (error.name === 'NotFoundError') {
            feedback.textContent = 'No USB port selected.';
        } else if (error.name === 'SecurityError') {
            feedback.textContent = 'The browser blocked serial access for this page. Check its Serial ports permission.';
        } else {
            feedback.textContent = 'Could not access the ESP32. Close the PlatformIO Monitor and try again.';
        }
    } finally {
        clearTimeout(timeout);
        clearInterval(probe);
        document.removeEventListener('turbo:before-cache', beforeCache);
        reader?.releaseLock();
        writer?.releaseLock();
        if (opened) await port.close().catch(() => {});
        restoreInputs();
    }
});
