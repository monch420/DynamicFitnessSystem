import { BrowserQRCodeReader } from '@zxing/browser';

const kiosk = document.querySelector('[data-kiosk]');

if (kiosk) {
    const video = document.getElementById('scannerVideo');
    const placeholder = document.getElementById('scannerPlaceholder');
    const startButton = document.getElementById('startScanner');
    const cameraStatus = document.getElementById('cameraStatus');
    const result = document.getElementById('kioskResult');
    const resultTitle = document.getElementById('kioskResultTitle');
    const resultMessage = document.getElementById('kioskResultMessage');
    const reader = new BrowserQRCodeReader();
    let scannerControls = null;
    let requestInFlight = false;
    let lastCode = '';
    let lastCodeAt = 0;

    const showResult = (state, title, message) => {
        result.className = `kiosk-result mt-4 ${state}`;
        result.hidden = false;
        resultTitle.textContent = title;
        resultMessage.textContent = message;
    };

    const post = async (url, values) => {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(values),
        });
        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw { response, payload };
        }

        return payload;
    };

    const displayResponse = (payload) => {
        const titles = {
            success: 'Check-in complete',
            warning: 'Check-in complete · Renewal soon',
            expired: 'Membership expired',
            not_found: 'Code not found',
        };
        const state = payload.state === 'warning' ? 'warning' : (payload.state === 'success' ? 'success' : 'error');
        showResult(state, titles[payload.state] || 'Unable to check in', payload.member_name ? `${payload.member_name} · ${payload.message}` : payload.message);
    };

    const sendMemberCode = async (code) => {
        const normalizedCode = code.trim().toUpperCase();
        const now = Date.now();

        if (!normalizedCode || requestInFlight || (normalizedCode === lastCode && now - lastCodeAt < 4000)) {
            return;
        }

        requestInFlight = true;
        lastCode = normalizedCode;
        lastCodeAt = now;
        try {
            const payload = await post(kiosk.dataset.memberUrl, { member_code: code });
            displayResponse(payload);
        } catch (error) {
            displayResponse(error.payload || { state: 'error', message: 'Check-in failed. Please try again.' });
        } finally {
            requestInFlight = false;
        }
    };

    startButton.addEventListener('click', async () => {
        if (scannerControls) {
            return;
        }

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            cameraStatus.textContent = 'Camera access needs HTTPS and a Safari version that supports camera scanning. Use manual member-code entry instead.';
            showResult('error', 'Camera unavailable', 'Open this kiosk over HTTPS, allow camera access, or enter the member code manually.');
            return;
        }

        startButton.disabled = true;
        cameraStatus.textContent = 'Requesting camera permission…';
        try {
            scannerControls = await reader.decodeFromVideoDevice(undefined, video, (scanResult) => {
                if (scanResult) {
                    sendMemberCode(scanResult.getText());
                }
            });
            placeholder.hidden = true;
            cameraStatus.textContent = 'Scanner is active. Hold the member QR pass in front of the camera.';
            startButton.innerHTML = '<i class="bi bi-camera-video me-2"></i>Scanner active';
        } catch (error) {
            scannerControls = null;
            const permissionDenied = error?.name === 'NotAllowedError' || error?.name === 'PermissionDeniedError';
            cameraStatus.textContent = permissionDenied
                ? 'Camera permission was denied. Allow camera access in Safari Settings or use manual entry.'
                : 'Could not start the camera. Check Safari camera permission and use manual entry if needed.';
            showResult('error', 'Scanner could not start', cameraStatus.textContent);
        } finally {
            startButton.disabled = false;
        }
    });

    document.getElementById('manualMemberForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const code = document.getElementById('memberCode');
        await sendMemberCode(code.value);
        code.select();
    });

    document.querySelectorAll('[data-visitor-type]').forEach((button) => {
        button.addEventListener('click', async () => {
            if (requestInFlight) {
                return;
            }

            requestInFlight = true;
            button.disabled = true;
            try {
                const payload = await post(kiosk.dataset.visitorUrl, {
                    type: button.dataset.visitorType,
                    visitor_name: document.getElementById('visitorName').value.trim() || null,
                });
                displayResponse(payload);
            } catch (error) {
                displayResponse(error.payload || { state: 'error', message: 'Could not log this visit. Please try again.' });
            } finally {
                requestInFlight = false;
                button.disabled = false;
            }
        });
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden && scannerControls) {
            scannerControls.stop();
            scannerControls = null;
            video.srcObject?.getTracks().forEach((track) => track.stop());
            placeholder.hidden = false;
            cameraStatus.textContent = 'Scanner paused while this page was hidden. Tap Start scanner to resume.';
            startButton.innerHTML = '<i class="bi bi-camera me-2"></i>Start scanner';
        }
    });

    window.addEventListener('pagehide', () => {
        scannerControls?.stop();
        video.srcObject?.getTracks().forEach((track) => track.stop());
    });
}
