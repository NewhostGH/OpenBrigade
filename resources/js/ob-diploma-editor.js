// Paramétrage ▸ Diplômes (#8): the diploma fields shown at scale on an A4
// landscape preview; drag a field to move it, or type its position in mm.
// y is the text baseline, as on the printed diploma.

const form = document.querySelector('[data-diploma-editor]');
const sheet = form?.querySelector('[data-sheet]');

if (form && sheet) {
    const PT_MM = 0.3528;
    const SIGNATURE = '12';
    const CUSTOM = '9';
    const fonts = ['"Courier New", monospace', 'Arial, Helvetica, sans-serif', '"Times New Roman", serif'];

    const scale = () => sheet.clientWidth / 297; // px per mm
    const input = (i, key) => form.querySelector(`[data-row="${i}"] [data-k="${key}"]${key === 'active' ? '[type="checkbox"]' : ''}`);

    function draw(i) {
        const label = sheet.querySelector(`[data-label="${i}"]`);
        const content = input(i, 'content');
        const option = content.options[content.selectedIndex];
        const pt = Number(input(i, 'size').selectedOptions[0].dataset.pt);
        const style = Number(input(i, 'style').value);
        const s = scale();
        const fontPx = pt * PT_MM * s;
        label.textContent = content.value === CUSTOM ? (input(i, 'text').value || option.textContent) : option.dataset.sample;
        label.style.fontSize = `${fontPx}px`;
        label.style.fontFamily = fonts[Number(input(i, 'font').value)] || fonts[1];
        label.style.fontWeight = style === 1 || style === 3 ? 'bold' : 'normal';
        label.style.fontStyle = style === 2 || style === 3 ? 'italic' : 'normal';
        label.style.left = `${Number(input(i, 'x').value) * s}px`;
        // Place the baseline (≈ 0.8 em under the top of the text) at y.
        const height = content.value === SIGNATURE ? 15 * s : fontPx;
        label.style.top = `${Number(input(i, 'y').value) * s - (content.value === SIGNATURE ? 0 : fontPx * 0.8)}px`;
        label.style.minHeight = content.value === SIGNATURE ? `${height}px` : '';
        label.style.opacity = input(i, 'active').checked ? '1' : '0.3';
    }

    const count = sheet.querySelectorAll('[data-label]').length;
    const drawAll = () => { for (let i = 0; i < count; i++) draw(i); };

    form.addEventListener('input', (e) => {
        const row = e.target.closest('[data-row]');
        if (row) draw(Number(row.dataset.row));
    });
    form.addEventListener('change', (e) => {
        const row = e.target.closest('[data-row]');
        if (row) draw(Number(row.dataset.row));
    });
    new ResizeObserver(drawAll).observe(sheet);

    // Drag: move the label, write the new position in mm (0.5 mm steps).
    let drag = null;
    sheet.addEventListener('pointerdown', (e) => {
        const label = e.target.closest('[data-label]');
        if (!label) return;
        const i = Number(label.dataset.label);
        const s = scale();
        drag = { i, label, dx: e.clientX / s - Number(input(i, 'x').value), dy: e.clientY / s - Number(input(i, 'y').value) };
        label.setPointerCapture(e.pointerId);
        label.style.cursor = 'grabbing';
        input(i, 'active').checked = true;
        form.querySelector(`[data-row="${i}"]`).classList.add('table-active');
    });
    sheet.addEventListener('pointermove', (e) => {
        if (!drag) return;
        const s = scale();
        const round = (v, max) => Math.min(max, Math.max(0, Math.round(v * 2) / 2));
        input(drag.i, 'x').value = round(e.clientX / s - drag.dx, 297);
        input(drag.i, 'y').value = round(e.clientY / s - drag.dy, 210);
        draw(drag.i);
    });
    const end = () => {
        if (!drag) return;
        drag.label.style.cursor = 'grab';
        form.querySelector(`[data-row="${drag.i}"]`).classList.remove('table-active');
        drag = null;
    };
    sheet.addEventListener('pointerup', end);
    sheet.addEventListener('pointercancel', end);

    drawAll();
}
