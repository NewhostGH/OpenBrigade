// Victim identification scan (#56, legacy scan_victime.php): reads a QR or
// bar code with the browser's BarcodeDetector, falls back to typing it.
const root = document.querySelector('[data-victim-scan]');
if (root) {
    const video = root.querySelector('[data-scan-video]');
    const message = root.querySelector('[data-scan-message]');
    const form = root.querySelector('[data-scan-form]');
    const input = form.querySelector('input[name="identification"]');
    const unsupported = () => { message.textContent = root.dataset.unsupported; message.hidden = false; input.focus(); };

    if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
        unsupported();
    } else {
        (async () => {
            try {
                const detector = new window.BarcodeDetector();
                const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                video.srcObject = stream;
                video.hidden = false;
                await video.play();
                const tick = async () => {
                    const codes = await detector.detect(video).catch(() => []);
                    if (codes.length && codes[0].rawValue) {
                        stream.getTracks().forEach((t) => t.stop());
                        input.value = codes[0].rawValue.slice(0, 40);
                        form.submit();
                        return;
                    }
                    requestAnimationFrame(tick);
                };
                tick();
            } catch {
                unsupported();
            }
        })();
    }
}
