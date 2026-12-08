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

// Activité ▸ Facturation: quote, invoice, reminder and paid-invoice PDFs
// (legacy pdf.php?pdf=devis|facture|relance|facturepayee), drawn in the
// browser with pdf-lib on the section letterhead (#15).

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
    paid: rgb(0.18, 0.49, 0.2),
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

/** Page writer with a top-down cursor inside the letterhead text zone. */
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
        const w = font.widthOfTextAtSize(String(str ?? ''), size);
        this.text(str, right - w, size, font, color);
    }

    rect(x, y, w, h, color) {
        this.page.drawRectangle({ x, y: A4H - y - h, width: w, height: h, color });
    }

    /** Wrap $str to $width; returns the lines. */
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

    paragraph(str, size = 9, font = this.f.regular, color = C.dark) {
        if (!str) return;
        for (const line of this.wrap(str, this.width, size, font)) {
            this.ensure(size + 3);
            this.text(line, this.left, size, font, color);
            this.y += size + 3;
        }
        this.y += 4;
    }
}

function build(w, d) {
    const L = d.labels;
    const right = w.left + w.width;

    // Issuer (left) and document title (right)
    w.text(d.issuer.name, w.left, 11, w.f.bold, C.brand);
    let y0 = w.y;
    w.y += 14;
    for (const line of d.issuer.lines) {
        w.text(line, w.left, 8, w.f.regular, C.gray);
        w.y += 10;
    }
    const issuerBottom = w.y;
    w.y = y0;
    w.textRight(d.title, right, 16, w.f.bold, C.brand);
    w.y += 20;
    if (d.number) {
        w.textRight(`${L.number} ${d.number}`, right, 9, w.f.bold);
        w.y += 12;
    }
    w.textRight(`${L.date} : ${d.date}`, right, 9);
    w.y = Math.max(issuerBottom, w.y + 12) + 10;

    // Client box (right half)
    const boxX = w.left + w.width / 2;
    const boxH = 14 + d.client.length * 11;
    w.rect(boxX, w.y, w.width / 2, boxH, C.light);
    w.text(L.client, boxX + 6, 7, w.f.bold, C.gray);
    let cy = w.y + 12;
    d.client.forEach((line, i) => {
        w.page.drawText(String(line), { x: boxX + 6, y: A4H - cy - 9, size: 9, font: i === 0 ? w.f.bold : w.f.regular, color: C.dark });
        cy += 11;
    });
    w.y += boxH + 14;

    // Reminder / paid banner
    if (d.reminder) {
        w.paragraph(L.reminder.replace(':number', d.reminder.number).replace(':date', d.reminder.invoiceDate), 10, w.f.bold, C.brand);
        w.paragraph(d.reminder.comment);
    }

    w.paragraph(d.intro);

    // Activity
    w.text(`${L.activity} : ${d.activity.label}`, w.left, 9, w.f.bold);
    w.y += 12;
    if (d.activity.place) { w.text(`${L.place} : ${d.activity.place}`, w.left, 8, w.f.regular, C.gray); w.y += 10; }
    if (d.activity.dates) {
        for (const line of w.wrap(`${L.dates} : ${d.activity.dates}`, w.width, 8)) { w.text(line, w.left, 8, w.f.regular, C.gray); w.y += 10; }
    }
    w.y += 8;

    // Lines table
    const cols = [
        { key: 'label', title: L.label, x: w.left + 4, w: w.width * 0.42 },
        { key: 'qty', title: L.qty, right: w.left + w.width * 0.52 },
        { key: 'price', title: L.price, right: w.left + w.width * 0.66 },
        { key: 'discount', title: L.discount, right: w.left + w.width * 0.76 },
        { key: 'vat', title: L.vat, right: w.left + w.width * 0.85 },
        { key: 'total', title: L.total, right: right - 4 },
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
        const labelLines = w.wrap(l.label, cols[0].w, 9);
        const h = labelLines.length * 11 + 4;
        if (w.y + h > w.bottom) { w.newPage(); header(); }
        if (i % 2 === 1) w.rect(w.left, w.y - 2, w.width, h, C.light);
        labelLines.forEach((line, k) => { w.y += k ? 11 : 0; w.text(line, cols[0].x, 9); });
        w.y -= (labelLines.length - 1) * 11;
        w.textRight(String(l.qty), cols[1].right, 9);
        w.textRight(money(l.price), cols[2].right, 9);
        w.textRight(l.discount ? `${l.discount} %` : '', cols[3].right, 9);
        w.textRight(l.vat ? `${l.vat} %` : '', cols[4].right, 9);
        w.textRight(money(l.total), cols[5].right, 9);
        w.y += h;
    });
    w.page.drawLine({ start: { x: w.left, y: A4H - w.y }, end: { x: right, y: A4H - w.y }, thickness: 0.6, color: C.sep });
    w.y += 8;

    // Totals
    const rows = [[L.total_ht, d.totals.ht], [L.total_vat, d.totals.tva], [L.total_ttc, d.totals.ttc, true]];
    if (d.totals.deposit > 0) rows.push([L.deposit, -d.totals.deposit], [L.due, d.paid ? 0 : d.totals.due, true]);
    for (const [label, value, strong] of rows) {
        w.ensure(14);
        w.textRight(label, right - 90, 9, strong ? w.f.bold : w.f.regular);
        w.textRight(money(value), right - 4, 9, strong ? w.f.bold : w.f.regular);
        w.y += 13;
    }
    if (d.vatMention) { w.y += 2; w.textRight(d.vatMention, right - 4, 7, w.f.italic, C.gray); w.y += 12; }
    w.y += 10;

    if (d.paid) {
        w.ensure(30);
        const label = L.paid.replace(':date', d.paid);
        const tw = w.f.bold.widthOfTextAtSize(label, 13);
        w.page.drawRectangle({ x: right - tw - 24, y: A4H - w.y - 26, width: tw + 20, height: 24, borderColor: C.paid, borderWidth: 1.5 });
        w.y += 7;
        w.textRight(label, right - 14, 13, w.f.bold, C.paid);
        w.y += 30;
    }

    if (d.comment) w.paragraph(`${L.comment} : ${d.comment}`, 8, w.f.regular, C.gray);
    w.paragraph(d.closing);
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

document.querySelectorAll('[data-billing-pdf]').forEach((button) => {
    button.addEventListener('click', () => download(button.dataset.billingPdf, button));
});
