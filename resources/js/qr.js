/*
| x-qr="url" (M1-3 · Member 1). Draws a QR code for the URL as a crisp SVG (prints sharply at any size).
| Used by the printable fault-report sheet: each machine's code opens /report/{code}?src=qr.
*/
import qrcode from 'qrcode-generator';

export function registerQr(Alpine) {
    Alpine.directive('qr', (el, { expression }, { evaluate }) => {
        const text = String(evaluate(expression) ?? '');
        if (!text) return;
        const qr = qrcode(0, 'M'); // auto size, ~15% error correction (survives a scratched sticker)
        qr.addData(text);
        qr.make();
        el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
        const svg = el.querySelector('svg');
        if (svg) {
            svg.setAttribute('role', 'img');
            svg.setAttribute('aria-label', `QR code for ${text}`);
            svg.classList.add('h-full', 'w-full');
        }
    });
}
