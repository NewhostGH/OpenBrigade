// Diplomas of a training activity (legacy pdf_diplome.php, #8): one A4
// landscape page per trainee, the fields of Paramétrage ▸ Diplômes at their
// position (x from the left, y = text baseline from the top, in mm), with the
// background image on white paper and a DUPLICATA mark on the preview.

import { PDFDocument, StandardFonts, rgb, degrees } from 'pdf-lib';

const MM = 2.8346;
const W = 297 * MM;
const H = 210 * MM;
const SIGNATURE = 12;

const FONT_NAMES = {
    Courier: [StandardFonts.Courier, StandardFonts.CourierBold, StandardFonts.CourierOblique, StandardFonts.CourierBoldOblique],
    Helvetica: [StandardFonts.Helvetica, StandardFonts.HelveticaBold, StandardFonts.HelveticaOblique, StandardFonts.HelveticaBoldOblique],
    Times: [StandardFonts.TimesRoman, StandardFonts.TimesRomanBold, StandardFonts.TimesRomanItalic, StandardFonts.TimesRomanBoldItalic],
};

async function image(doc, url) {
    if (!url) return null;
    try {
        const resp = await fetch(url);
        if (!resp.ok) return null;
        const bytes = await resp.arrayBuffer();
        return (resp.headers.get('content-type') || '').includes('png') ? await doc.embedPng(bytes) : await doc.embedJpg(bytes);
    } catch {
        return null;
    }
}

/** Standard fonts only encode WinAnsi: replace what they cannot draw. */
function safe(font, text) {
    let out = '';
    for (const ch of String(text ?? '')) {
        try { font.encodeText(ch); out += ch; } catch { out += ch === ' ' || ch === ' ' ? ' ' : '?'; }
    }
    return out;
}

async function build(d) {
    const doc = await PDFDocument.create();
    doc.setTitle(d.filename);
    const cache = new Map();
    const font = async (name, bold, italic) => {
        const key = `${name}${bold}${italic}`;
        if (!cache.has(key)) {
            const variants = FONT_NAMES[name] || FONT_NAMES.Helvetica;
            cache.set(key, await doc.embedFont(variants[(bold ? 1 : 0) + (italic ? 2 : 0)]));
        }
        return cache.get(key);
    };
    const background = await image(doc, d.background);
    const signature = await image(doc, d.signature);
    const markFont = await font('Helvetica', true, false);

    for (const p of d.pages) {
        const page = doc.addPage([W, H]);
        if (background) page.drawImage(background, { x: 0, y: 0, width: W, height: H });
        if (d.duplicata) {
            page.drawText(d.duplicata, { x: 60 * MM, y: 40 * MM, size: 110, font: markFont, color: rgb(0.8, 0.8, 0.8), opacity: 0.45, rotate: degrees(25) });
        }
        for (let i = 0; i < d.fields.length; i++) {
            const f = d.fields[i];
            if (!f.active) continue;
            if (f.content === SIGNATURE) {
                if (signature) {
                    const w = 40 * MM;
                    const h = (signature.height / signature.width) * w;
                    page.drawImage(signature, { x: f.x * MM, y: H - f.y * MM - h, width: w, height: h });
                }
                continue;
            }
            const text = p.texts[i];
            if (!text) continue;
            let size = f.size;
            if (f.shrink) size -= text.length >= 36 ? 3 : (text.length >= 24 ? 2 : 0); // legacy: long names
            const fnt = await font(f.font, f.bold, f.italic);
            page.drawText(safe(fnt, text), { x: f.x * MM, y: H - f.y * MM, size, font: fnt, color: rgb(0, 0, 0) });
        }
    }
    return doc.save();
}

async function download(url, button) {
    const original = button.innerHTML;
    button.disabled = true;
    try {
        const resp = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!resp.ok) throw new Error(String(resp.status));
        const d = await resp.json();
        if (!d.pages.length) { window.obDialog.alert(d.empty); return; }
        button.textContent = button.dataset.generating || '…';
        const blob = new Blob([await build(d)], { type: 'application/pdf' });
        const a = Object.assign(document.createElement('a'), { href: URL.createObjectURL(blob), download: d.filename });
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(a.href);
    } catch (e) {
        console.error(e);
        window.obDialog.alert(button.dataset.error);
    } finally {
        button.disabled = false;
        button.innerHTML = original;
    }
}

document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-diploma-pdf]');
    if (button) download(button.dataset.diplomaPdf, button);
});
