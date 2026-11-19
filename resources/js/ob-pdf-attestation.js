/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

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

// A page description: title, optional subtitle, info (label / value lines), intro, person,
// personDetail, lines (invoice), paragraphs, table ({ headers, rows, widths? } ruled, carried
// over to following sheets with its header), placeDate, signatory, reference. Every part but
// the title is optional.
function drawPage(doc, f, letterhead, lh, signature, p) {
    const left = (lh?.marge_left ?? 15) * MM + 10 * MM;
    const width = A4W - 2 * left;
    const top = (lh?.texte_top ?? 40) * MM + 10 * MM;
    const bottom = A4H - (lh?.texte_bottom ?? 25) * MM;
    let page;
    let y;
    const sheet = () => {
        page = doc.addPage([A4W, A4H]);
        if (letterhead) page.drawPage(letterhead, { x: 0, y: 0, width: A4W, height: A4H });
        page.drawText(String(p.reference ?? ''), { x: left, y: A4H - bottom, size: 7, font: f.italic, color: GRAY });
        y = top;
    };
    // Room for `need` points above the reference line, else go on a new sheet.
    const room = (need) => { if (y + need > bottom - 12) sheet(); };
    const text = (str, x, size, font, color = DARK) => page.drawText(String(str ?? ''), { x, y: A4H - y - size, size, font, color });
    const centered = (str, size, font, color = DARK) => {
        for (const line of wrap(str, font, size, width)) {
            room(size + 4);
            text(line, left + (width - font.widthOfTextAtSize(line, size)) / 2, size, font, color);
            y += size + 4;
        }
    };
    const paragraph = (str, size = 11, font = f.regular) => {
        for (const line of wrap(str, font, size, width)) {
            room(size + 5);
            text(line, left, size, font);
            y += size + 5;
        }
        y += 6;
    };
    const rule = (x1, y1, x2, y2, thickness = 0.6) => page.drawLine({ start: { x: x1, y: A4H - y1 }, end: { x: x2, y: A4H - y2 }, thickness, color: GRAY });

    sheet();
    centered(p.title, 18, f.bold, BRAND);
    if (p.subtitle) { y += 2; centered(p.subtitle, 10, f.italic, GRAY); }
    y += p.info?.length ? 14 : 24;

    // Facts under the title: bold label, value beside it.
    for (const [label, value] of p.info ?? []) {
        const lw = f.bold.widthOfTextAtSize(`${label} `, 10);
        const lines = wrap(value, f.regular, 10, width - lw);
        room(lines.length * 14);
        text(label, left, 10, f.bold);
        for (const line of lines) {
            text(line, left + lw, 10, f.regular);
            y += 14;
        }
    }
    if (p.info?.length) y += 10;

    if (p.intro) { paragraph(p.intro); y += 6; }
    if (p.person) centered(p.person, 15, f.bold);
    if (p.personDetail) centered(p.personDetail, 10, f.regular, GRAY);
    if (p.person) y += 14;

    // Invoice lines: label on the left, amount on the right, ruled above and below.
    if (p.lines?.length) {
        rule(left, y, left + width, y);
        y += 7;
        for (const [label, amount] of p.lines) {
            text(amount, left + width - f.bold.widthOfTextAtSize(String(amount), 11), 11, f.bold);
            for (const line of wrap(label, f.regular, 11, width - 40 * MM)) {
                text(line, left, 11, f.regular);
                y += 16;
            }
        }
        y += 3;
        rule(left, y, left + width, y);
        y += 16;
    }
    for (const para of p.paragraphs ?? []) paragraph(para);

    // Ruled table; `widths` are shares of the text width (default: equal columns).
    if (p.table?.headers?.length) {
        const n = p.table.headers.length;
        const shares = p.table.widths?.length === n ? p.table.widths : Array(n).fill(1);
        const total = shares.reduce((a, b) => a + b, 0);
        const cols = shares.map((w) => (width * w) / total);
        const size = 9;
        const pad = 3;
        const row = (cells, font, minHeight) => {
            const wrapped = cells.map((c, i) => wrap(c, font, size, cols[i] - 2 * pad));
            const h = Math.max(minHeight, Math.max(...wrapped.map((w) => w.length)) * (size + 3) + 2 * pad);
            if (y + h > bottom - 12) { sheet(); head(); }
            let x = left;
            const y0 = y;
            wrapped.forEach((cellLines, i) => {
                let ty = y0 + pad;
                for (const line of cellLines) {
                    page.drawText(line, { x: x + pad, y: A4H - ty - size, size, font, color: DARK });
                    ty += size + 3;
                }
                rule(x, y0, x, y0 + h);
                x += cols[i];
            });
            rule(left + width, y0, left + width, y0 + h);
            rule(left, y0 + h, left + width, y0 + h);
            y = y0 + h;
        };
        const head = () => {
            rule(left, y, left + width, y, 1);
            row(p.table.headers, f.bold, 0);
        };
        room(60);
        head();
        for (const cells of p.table.rows ?? []) row(cells, f.regular, p.table.rowHeight ?? 0);
        y += 18;
    }

    if (p.placeDate) {
        y += p.table ? 0 : 18;
        room(60);
        paragraph(p.placeDate, 11, f.regular);
        y += 6;
    }

    // Signatory block, right aligned, with the section's signature image.
    const right = left + width;
    for (const line of p.signatory ?? []) {
        room(14);
        text(line, right - f.bold.widthOfTextAtSize(line, 10), 10, f.bold);
        y += 14;
    }
    if (signature && p.signatory?.length) {
        const h = 22 * MM;
        const w = signature.width * (h / signature.height);
        page.drawImage(signature, { x: right - w, y: A4H - y - h, width: w, height: h });
    }
}

async function download(url, button) {
    const original = button.innerHTML;
    button.disabled = true;
    try {
        const resp = await fetch(url, { headers: { Accept: 'application/json' } });
        const d = await resp.json();
        if (resp.status === 409 && d.blocked) { window.obDialog.alert(d.blocked); return; }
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
        window.obDialog.alert(button.dataset.error);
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
