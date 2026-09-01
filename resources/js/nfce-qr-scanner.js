import { Html5Qrcode } from 'html5-qrcode';

let scanner = null;

export function initScanner(containerId, inputSelector) {
    const container = document.getElementById(containerId);
    if (!container) {
        return;
    }

    const stop = async () => {
        if (scanner) {
            try {
                await scanner.stop();
            } catch (e) {
            }
            scanner.clear();
            scanner = null;
            container.hidden = true;
        }
    };

    window.stopQrScanner = stop;

    if (!('mediaDevices' in navigator && 'getUserMedia' in navigator.mediaDevices)) {
        container.hidden = false;
        container.textContent = 'Este navegador não suporta acesso à câmera.';
        return;
    }

    const input = document.querySelector(inputSelector);
    container.hidden = false;

    scanner = new Html5Qrcode(containerId);
    scanner.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: { width: 250, height: 250 } },
        (decodedText) => {
            if (input) {
                input.value = decodedText;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
            if (window.Livewire) {
                window.Livewire.find(
                    document.querySelector('[wire\\:snapshot]')?.__livewire?.id ?? null
                )?.set('url', decodedText);
            }
            stop();
        },
        () => {},
    ).catch((err) => {
        container.textContent = 'Não foi possível abrir a câmera: ' + err;
        scanner = null;
    });
}
