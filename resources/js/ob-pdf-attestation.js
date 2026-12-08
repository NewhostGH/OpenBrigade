// Attestations (training, fiscal) drawn in the browser with pdf-lib on the
// section letterhead (#32). The server sends ready-made page texts.

import { PDFDocument, StandardFonts, rgb } from 'pdf-lib';

const MM = 2.8346;
const A4W = 595.28;
const A4H = 841.89;
const DARK = rgb(0.1, 0.1, 0.1);
const GRAY = rgb(0.45, 0.45, 0.45);
const BRAND = rgb(0.17, 0.14, 0.31);

async function fetchBytes(url) {
    if (!url) return null;
    try {
        const resp = await fetch(url);
        if (!resp.ok) return null;
        return { bytes: await resp.arrayBuffer(), type: resp.headers.get('content-type') || '' };
    } catch {
        return null;
    }
}

function wrap(text, font, size, width) {
    const lines = [];
    for (const para of String(text ?? '').split(/\r?\n/)) {
        let line = '';
        for (const word of para.split(/\s+/)) {
            const test = line ? `${line} ${word}` : word;
            if (font.widthOfTextAtSize(test, size) > width && line) {
                lines.push(line);
                line = word;
            } else {
                line = test;
            }
        }
        lines.push(line);
    }
    return lines;
}

function drawPage(doc, f, letterhead, lh, signature, p) {
    const page = doc.addPage([A4W, A4H]);
    if (letterhead) page.drawPage(letterhead, { x: 0, y: 0, width: A4W, height: A4H });
    const left = (lh?.marge_left ?? 15) * MM + 10 * MM;
    const width = A4W - 2 * left;
    let y = (lh?.texte_top ?? 40) * MM + 10 * MM;
    const text = (str, x, size, font, color = DARK) => page.drawText(String(str ?? ''), { x, y: A4H - y - size, size, font, color });
    const centered = (str, size, font, color = DARK) => {
        for (const line of wrap(str, font, size, width)) {
            text(line, left + (width - font.widthOfTextAtSize(line, size)) / 2, size, font, color);
            y += size + 4;
        }
    };
    const paragraph = (str, size = 11, font = f.regular) => {
        for (const line of wrap(str, font, size, width)) {
            text(line, left, size, font);
            y += size + 5;
        }
        y += 6;
    };

    centered(p.title, 18, f.bold, BRAND);
    if (p.subtitle) { y += 2; centered(p.subtitle, 10, f.italic, GRAY); }
    y += 24;
    paragraph(p.intro);
    y += 6;
    centered(p.person, 15, f.bold);
    if (p.personDetail) centered(p.personDetail, 10, f.regular, GRAY);
    y += 14;
    // Invoice lines: label on the left, amount on the right, ruled above and below.
    if (p.lines?.length) {
        const rule = () => page.drawLine({ start: { x: left, y: A4H - y }, end: { x: left + width, y: A4H - y }, thickness: 0.6, color: GRAY });
        rule();
        y += 7;
        for (const [label, amount] of p.lines) {
            text(amount, left + width - f.bold.widthOfTextAtSize(String(amount), 11), 11, f.bold);
            for (const line of wrap(label, f.regular, 11, width - 40 * MM)) {
                text(line, left, 11, f.regular);
                y += 16;
            }
        }
        y += 3;
        rule();
        y += 16;
    }
    for (const para of p.paragraphs) paragraph(para);
    y += 18;
    paragraph(p.placeDate, 11, f.regular);
    y += 6;

    // Signatory block, right aligned, with the section's signature image.
    const right = left + width;
    for (const line of p.signatory) {
        text(line, right - f.bold.widthOfTextAtSize(line, 10), 10, f.bold);
        y += 14;
    }
    if (signature) {
        const h = 22 * MM;
        const w = signature.width * (h / signature.height);
        page.drawImage(signature, { x: right - w, y: A4H - y - h, width: w, height: h });
    }

    const bottom = A4H - (lh?.texte_bottom ?? 25) * MM;
    page.drawText(String(p.reference ?? ''), { x: left, y: A4H - bottom, size: 7, font: f.italic, color: GRAY });
}

async function download(url, button) {
    const original = button.innerHTML;
    button.disabled = true;
    try {
        const resp = await fetch(url, { headers: { Accept: 'application/json' } });
        const d = await resp.json();
        if (resp.status === 409 && d.blocked) { window.alert(d.blocked); return; }
        if (!resp.ok || !d.pages?.length) throw new Error(String(resp.status));
        button.textContent = d.labels.generating;

        const doc = await PDFDocument.create();
        const f = {
            regular: await doc.embedFont(StandardFonts.Helvetica),
            bold: await doc.embedFont(StandardFonts.HelveticaBold),
            italic: await doc.embedFont(StandardFonts.HelveticaOblique),
        };
        const lhFile = await fetchBytes(d.letterhead?.pdf_url);
        const letterhead = lhFile ? (await doc.embedPdf(lhFile.bytes))[0] : null;
        const sigFile = await fetchBytes(d.signature);
        let signature = null;
        if (sigFile) {
            try {
                signature = sigFile.type.includes('png') ? await doc.embedPng(sigFile.bytes) : await doc.embedJpg(sigFile.bytes);
            } catch { signature = null; }
        }
        d.pages.forEach((p) => drawPage(doc, f, letterhead, d.letterhead, signature, p));

        const blob = new Blob([await doc.save()], { type: 'application/pdf' });
        const a = Object.assign(document.createElement('a'), { href: URL.createObjectURL(blob), download: d.filename });
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(a.href);
    } catch (e) {
        console.error(e);
        window.alert(button.dataset.error);
    } finally {
        button.disabled = false;
        button.innerHTML = original;
    }
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-attestation-pdf]');
    if (button) {
        event.preventDefault();
        download(button.dataset.attestationPdf, button);
    }
});
