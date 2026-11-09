import { approx, bars, ring, onResize, palette, scribbles, tally, token } from './ob-sketch.js';

const MONTH_LABELS = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];

function draw(id, render) {
    const el = document.getElementById(id);
    if (!el) return;
    const data = JSON.parse(el.dataset.values || '[]');
    const go = () => render(el, data);
    go();
    onResize(el, go);
}

document.addEventListener('DOMContentLoaded', () => {
    // Written numbers: rounded, the exact figure stays in the tooltip.
    document.querySelectorAll('[data-sketch-number]').forEach((n) => {
        const v = Number(n.dataset.sketchNumber);
        n.title = String(v);
        n.textContent = approx(v);
    });

    draw('chart-events-month', (el, d) => bars(el, MONTH_LABELS, d, token('--ob-ink')));
    draw('chart-participants-month', (el, d) => bars(el, MONTH_LABELS, d, token('--ob-ok-ink')));
    draw('chart-new-members', (el, d) => bars(el, Object.keys(d), Object.values(d).map(Number), token('--ob-red-ink'), { height: 190 }));
    draw('chart-events-type', (el, d) => {
        if (!Object.keys(d).length) {
            el.closest('.ob-napkin-fig')?.remove();
            return;
        }
        ring(el, d, palette());
    });
    document.querySelectorAll('[data-tally]').forEach((el) => tally(el, Number(el.dataset.tally), token('--ob-ink')));

    // Frames, circles and underlines go last: they size themselves to the laid-out page.
    scribbles();
});
