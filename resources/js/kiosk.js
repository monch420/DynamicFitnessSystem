import { BrowserQRCodeReader } from '@zxing/browser';

const kiosk = document.querySelector('[data-kiosk]');

if (kiosk) {
    const video = document.getElementById('scannerVideo');
    const placeholder = document.getElementById('scannerPlaceholder');
    const startButton = document.getElementById('startScanner');
    const fullscreenButton = document.getElementById('fullscreenToggle');
    const cameraStatus = document.getElementById('cameraStatus');
    const result = document.getElementById('kioskResult');
    const resultTitle = document.getElementById('kioskResultTitle');
    const resultMember = document.getElementById('kioskResultMember');
    const resultMessage = document.getElementById('kioskResultMessage');
    const reader = new BrowserQRCodeReader();
    let scannerControls = null;
    let requestInFlight = false;
    let lastCode = '';
    let lastCodeAt = 0;
    let resultTimer = null;

    fullscreenButton.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement) {
                await document.exitFullscreen();
            } else {
                await document.documentElement.requestFullscreen();
            }
        } catch {
            cameraStatus.textContent = 'Fullscreen is unavailable in this browser.';
        }
    });

    document.addEventListener('fullscreenchange', () => {
        const isFullscreen = document.fullscreenElement === document.documentElement;
        fullscreenButton.innerHTML = isFullscreen
            ? '<i class="bi bi-fullscreen-exit me-1"></i>Exit fullscreen'
            : '<i class="bi bi-fullscreen me-1"></i>Fullscreen';
    });

    const showResult = (state, title, memberName, message) => {
        result.className = `kiosk-result mt-4 ${state}`;
        result.hidden = false;
        resultTitle.textContent = title;
        resultMember.textContent = memberName || '';
        resultMember.hidden = !memberName;
        resultMessage.textContent = message;
        window.clearTimeout(resultTimer);
        resultTimer = window.setTimeout(() => {
            result.hidden = true;
            if (scannerControls) {
                cameraStatus.textContent = 'Scanner is active and ready for the next member.';
            }
        }, 6000);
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
            success: 'Active',
            warning: 'Expiring Soon',
            expired: 'Expired',
            not_found: 'Not Found',
        };
        const state = payload.state === 'warning' ? 'warning' : (payload.state === 'success' ? 'success' : 'error');
        showResult(
            state,
            titles[payload.state] || 'Unable to check in',
            payload.member_name,
            payload.message || 'Check-in could not be completed. Please try again.'
        );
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
            cameraStatus.textContent = 'Camera scanning requires a secure connection and a browser with camera support.';
            showResult('error', 'Camera unavailable', '', 'Ask the owner to check the kiosk camera setup.');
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
                ? 'Camera permission was denied. Allow camera access in your browser settings.'
                : 'Could not start the camera. Check camera permission and try again.';
            showResult('error', 'Scanner could not start', '', cameraStatus.textContent);
        } finally {
            startButton.disabled = false;
        }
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
