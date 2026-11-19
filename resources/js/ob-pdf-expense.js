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

// Personnel ▸ Notes de frais: the note as PDF (legacy pdf_document.php note),
// drawn in the browser with pdf-lib on the section letterhead (#34).

import { PDFDocument, StandardFonts, rgb } from 'pdf-lib';

const MM = 2.8346;
const A4W = 595.28;
const A4H = 841.89;
const C = {
    brand: rgb(0.17, 0.14, 0.31),
    dark: rgb(0.1, 0.1, 0.1),
    gray: rgb(0.45, 0.45, 0.45),
    light: rgb(0.95, 0.95, 0.96),
    sep: rgb(0.82, 0.82, 0.82),
    white: rgb(1, 1, 1),
};

const money = (n) => Number(n || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';

async function embedLetterhead(doc, lh) {
    if (!lh?.pdf_url) return null;
    try {
        const resp = await fetch(lh.pdf_url);
        if (!resp.ok) return null;
        const [page] = await doc.embedPdf(await resp.arrayBuffer());
        return page;
    } catch {
        return null;
    }
}

class Writer {
    constructor(doc, fonts, letterhead, lh) {
        this.doc = doc;
        this.f = fonts;
        this.letterhead = letterhead;
        this.left = (lh?.marge_left ?? 15) * MM;
        this.width = A4W - 2 * this.left;
        this.top = (lh?.texte_top ?? 40) * MM;
        this.bottom = A4H - (lh?.texte_bottom ?? 25) * MM;
        this.newPage();
    }

    newPage() {
        this.page = this.doc.addPage([A4W, A4H]);
        if (this.letterhead) this.page.drawPage(this.letterhead, { x: 0, y: 0, width: A4W, height: A4H });
        this.y = this.top;
    }

    ensure(height) {
        if (this.y + height > this.bottom) this.newPage();
    }

    text(str, x, size = 9, font = this.f.regular, color = C.dark) {
        this.page.drawText(String(str ?? ''), { x, y: A4H - this.y - size, size, font, color });
    }

    textRight(str, right, size = 9, font = this.f.regular, color = C.dark) {
        this.text(str, right - font.widthOfTextAtSize(String(str ?? ''), size), size, font, color);
    }

    rect(x, y, w, h, color) {
        this.page.drawRectangle({ x, y: A4H - y - h, width: w, height: h, color });
    }

    box(x, y, w, h) {
        this.page.drawRectangle({ x, y: A4H - y - h, width: w, height: h, borderColor: C.sep, borderWidth: 0.6 });
    }

    wrap(str, width, size = 9, font = this.f.regular) {
        const out = [];
        for (const para of String(str ?? '').split(/\r?\n/)) {
            let line = '';
            for (const word of para.split(/\s+/)) {
                const test = line ? line + ' ' + word : word;
                if (font.widthOfTextAtSize(test, size) > width && line) {
                    out.push(line);
                    line = word;
                } else {
                    line = test;
                }
            }
            out.push(line);
        }
        return out;
    }
}

function build(w, d) {
    const L = d.labels;
    const right = w.left + w.width;

    // Title, number, motif and status
    w.text(`${d.title} ${d.number}`, w.left, 15, w.f.bold, C.brand);
    w.textRight(d.status, right, 9, w.f.bold, C.gray);
    w.y += 20;
    if (d.motif) { w.text(d.motif, w.left, 10, w.f.bold); w.y += 16; }

    // Header rows (activity, beneficiary, address…)
    const labelW = 80;
    for (const [label, value] of d.rows) {
        const lines = w.wrap(value, w.width - labelW, 9);
        w.ensure(lines.length * 11 + 2);
        w.text(label, w.left, 9, w.f.bold, C.gray);
        lines.forEach((line, i) => { w.text(line, w.left + labelW, 9); w.y += i < lines.length - 1 ? 11 : 0; });
        w.y += 13;
    }
    w.y += 8;

    // Lines table
    const cols = [
        { key: 'date', title: L.date, x: w.left + 4, w: 50 },
        { key: 'place', title: L.place, x: w.left + 58, w: 75 },
        { key: 'type', title: L.type, x: w.left + 137, w: 95 },
        { key: 'description', title: L.description, x: w.left + 236, w: w.width - 236 - 120 },
        { key: 'qty', title: L.qty, right: right - 70 },
        { key: 'amount', title: L.amount, right: right - 4 },
    ];
    const header = () => {
        w.ensure(18);
        w.rect(w.left, w.y, w.width, 16, C.brand);
        w.y += 4;
        for (const c of cols) {
            if (c.right) w.textRight(c.title, c.right, 8, w.f.bold, C.white);
            else w.text(c.title, c.x, 8, w.f.bold, C.white);
        }
        w.y += 14;
    };
    header();
    d.lines.forEach((l, i) => {
        const wrapped = cols.filter((c) => c.w).map((c) => w.wrap(l[c.key], c.w, 8));
        const n = Math.max(...wrapped.map((x) => x.length));
        const h = n * 10 + 4;
        if (w.y + h > w.bottom) { w.newPage(); header(); }
        if (i % 2 === 1) w.rect(w.left, w.y - 2, w.width, h, C.light);
        cols.filter((c) => c.w).forEach((c, k) => {
            wrapped[k].forEach((line, j) => w.page.drawText(line, { x: c.x, y: A4H - w.y - 8 - j * 10, size: 8, font: w.f.regular, color: C.dark }));
        });
        w.textRight(l.qty, cols[4].right, 8);
        w.textRight(money(l.amount), cols[5].right, 8);
        w.y += h;
    });
    w.page.drawLine({ start: { x: w.left, y: A4H - w.y }, end: { x: right, y: A4H - w.y }, thickness: 0.6, color: C.sep });
    w.y += 6;
    w.textRight(L.total, right - 80, 10, w.f.bold);
    w.textRight(money(d.total), right - 4, 10, w.f.bold);
    w.y += 26;

    // Steps: creation, validations, reimbursement, with room to sign
    const boxW = w.width / d.steps.length;
    const boxH = 90;
    w.ensure(boxH + 20);
    d.steps.forEach(([label, done], k) => {
        const x = w.left + k * boxW;
        w.rect(x, w.y, boxW, 16, C.light);
        w.box(x, w.y, boxW, boxH);
        w.page.drawText(label, { x: x + 4, y: A4H - w.y - 11, size: 8, font: w.f.bold, color: C.dark });
        w.wrap(done, boxW - 8, 7).forEach((line, j) => {
            w.page.drawText(line, { x: x + 4, y: A4H - w.y - 28 - j * 9, size: 7, font: w.f.regular, color: C.gray });
        });
        if (done) w.page.drawText(L.signature, { x: x + 4, y: A4H - w.y - boxH + 6, size: 6, font: w.f.italic, color: C.sep });
    });
    w.y += boxH;
}

async function download(url, button) {
    const original = button.innerHTML;
    button.disabled = true;
    try {
        const resp = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!resp.ok) throw new Error(String(resp.status));
        const d = await resp.json();
        button.textContent = d.labels.generating;
        const doc = await PDFDocument.create();
        doc.setTitle(`${d.title} ${d.number}`);
        const fonts = {
            regular: await doc.embedFont(StandardFonts.Helvetica),
            bold: await doc.embedFont(StandardFonts.HelveticaBold),
            italic: await doc.embedFont(StandardFonts.HelveticaOblique),
        };
        build(new Writer(doc, fonts, await embedLetterhead(doc, d.letterhead), d.letterhead), d);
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

document.querySelectorAll('[data-expense-pdf]').forEach((button) => {
    button.addEventListener('click', () => download(button.dataset.expensePdf, button));
});
