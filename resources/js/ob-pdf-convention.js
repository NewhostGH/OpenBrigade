// Activité ▸ Convention: the activity's convention text (HTML from the TipTap
// editor) drawn in the browser with pdf-lib on the section letterhead (#14).
// Supported: h1-h3, p, ul/ol, blockquote, strong/b, em/i, br, text-align.
// <hr> starts a new page; a paragraph holding only ##signature## is where the
// section signature image goes (signed copy) or blank space (unsigned).

import { PDFDocument, StandardFonts, rgb } from 'pdf-lib';

const MM = 2.8346;
const A4W = 595.28;
const A4H = 841.89;
const C = {
    brand: rgb(0.17, 0.14, 0.31),
    dark: rgb(0.1, 0.1, 0.1),
    gray: rgb(0.4, 0.4, 0.4),
};
const SIGNATURE = '##signature##';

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

async function embedImage(doc, url) {
    if (!url) return null;
    try {
        const resp = await fetch(url);
        if (!resp.ok) return null;
        const bytes = await resp.arrayBuffer();
        const type = resp.headers.get('content-type') || '';
        return type.includes('png') ? await doc.embedPng(bytes) : await doc.embedJpg(bytes);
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
        this.cache = new Map();
        this.newPage();
    }

    newPage() {
        this.page = this.doc.addPage([A4W, A4H]);
        if (this.letterhead) this.page.drawPage(this.letterhead, { x: 0, y: 0, width: A4W, height: A4H });
        this.y = this.top;
        this.fresh = true;
    }

    ensure(height) {
        if (this.y + height > this.bottom) this.newPage();
    }

    /** Standard fonts only encode WinAnsi: replace what they cannot draw. */
    safe(text, font) {
        let out = '';
        for (const ch of text) {
            const key = font.name + ch;
            if (!this.cache.has(key)) {
                let ok = true;
                try { font.encodeText(ch); } catch { ok = false; }
                this.cache.set(key, ok);
            }
            out += this.cache.get(key) ? ch : (ch === ' ' || ch === ' ' ? ' ' : '?');
        }
        return out;
    }

    font(run) {
        if (run.bold && run.italic) return this.f.boldItalic;
        if (run.bold) return this.f.bold;
        if (run.italic) return this.f.italic;
        return this.f.regular;
    }

    /**
     * Lay out inline runs in lines of at most $width, then draw them.
     * @param {Array<{text: string, bold: boolean, italic: boolean}>} runs
     */
    flow(runs, { size = 9.5, indent = 0, align = 'left', color = C.dark, gap = 4, bullet = null } = {}) {
        const width = this.width - indent;
        const lineHeight = size * 1.35;
        const lines = [[]];
        let lineWidth = 0;
        const push = (piece) => { lines[lines.length - 1].push(piece); lineWidth += piece.w; };

        for (const run of runs) {
            const font = this.font(run);
            const parts = run.text.split('\n');
            parts.forEach((part, p) => {
                if (p > 0) { lines.push([]); lineWidth = 0; }
                for (const word of part.split(/(\s+)/)) {
                    if (word === '') continue;
                    const text = this.safe(word.replace(/\s+/g, ' '), font);
                    const w = font.widthOfTextAtSize(text, size);
                    const current = lines[lines.length - 1];
                    if (text === ' ' && current.length === 0) continue;
                    if (lineWidth + w > width && current.length > 0 && text !== ' ') {
                        while (current.length && current[current.length - 1].text === ' ') { lineWidth -= current.pop().w; }
                        lines.push([]);
                        lineWidth = 0;
                    }
                    push({ text, font, w, color: run.color || color });
                }
            });
        }

        lines.forEach((line, i) => {
            while (line.length && line[line.length - 1].text === ' ') line.pop();
            this.ensure(lineHeight);
            const used = line.reduce((sum, piece) => sum + piece.w, 0);
            let x = this.left + indent;
            if (align === 'center') x += (width - used) / 2;
            if (align === 'right') x += width - used;
            if (bullet && i === 0) {
                this.page.drawText(bullet, { x: this.left + indent - 12, y: A4H - this.y - size, size, font: this.f.regular, color });
            }
            for (const piece of line) {
                if (piece.text !== ' ') this.page.drawText(piece.text, { x, y: A4H - this.y - size, size, font: piece.font, color: piece.color });
                x += piece.w;
            }
            this.y += lineHeight;
        });
        this.y += gap;
        this.fresh = false;
    }
}

/** Inline runs of an element: text with bold / italic, <br> as a line break. */
function runs(node, style = { bold: false, italic: false }, out = []) {
    for (const child of node.childNodes) {
        if (child.nodeType === Node.TEXT_NODE) {
            out.push({ text: child.textContent, ...style });
        } else if (child.nodeType === Node.ELEMENT_NODE) {
            const tag = child.tagName.toLowerCase();
            if (tag === 'br') { out.push({ text: '\n', ...style }); continue; }
            runs(child, {
                bold: style.bold || tag === 'strong' || tag === 'b',
                italic: style.italic || tag === 'em' || tag === 'i',
            }, out);
        }
    }
    return out;
}

function alignOf(el) {
    const a = (el.style && el.style.textAlign) || '';
    return ['center', 'right'].includes(a) ? a : 'left';
}

function render(w, body, signature) {
    const block = (el, indent = 0) => {
        const tag = el.tagName.toLowerCase();
        switch (tag) {
            case 'h1':
            case 'h2':
                if (!w.fresh) w.y += 6;
                w.ensure(40);
                w.flow(runs(el, { bold: true, italic: false }), { size: tag === 'h1' ? 15 : 12.5, align: alignOf(el), color: C.brand, gap: 5 });
                break;
            case 'h3':
            case 'h4':
                w.ensure(30);
                w.flow(runs(el, { bold: true, italic: false }), { size: 10.5, align: alignOf(el), gap: 3 });
                break;
            case 'hr':
                if (!w.fresh) w.newPage();
                break;
            case 'ul':
            case 'ol':
                [...el.children].forEach((li, i) => {
                    const inner = [...li.children].filter((c) => ['ul', 'ol'].includes(c.tagName.toLowerCase()));
                    const own = li.cloneNode(true);
                    own.querySelectorAll('ul, ol').forEach((n) => n.remove());
                    w.flow(runs(own), { indent: indent + 16, bullet: tag === 'ol' ? `${i + 1}.` : '•', gap: 2 });
                    inner.forEach((list) => block(list, indent + 16));
                });
                w.y += 3;
                break;
            case 'blockquote':
                [...el.children].forEach((child) => {
                    w.flow(runs(child, { bold: false, italic: true }), { indent: indent + 14, color: C.gray });
                });
                break;
            case 'p':
            case 'div': {
                if (el.textContent.trim() === SIGNATURE) {
                    const height = 70;
                    w.ensure(height);
                    if (signature) {
                        const scale = Math.min((45 * MM) / signature.width, height / signature.height);
                        const sw = signature.width * scale;
                        const align = alignOf(el);
                        const x = align === 'right' ? w.left + w.width - sw : (align === 'center' ? w.left + (w.width - sw) / 2 : w.left);
                        w.page.drawImage(signature, { x, y: A4H - w.y - signature.height * scale, width: sw, height: signature.height * scale });
                    }
                    w.y += height;
                    break;
                }
                const r = runs(el);
                if (r.every((x) => x.text.trim() === '')) { w.y += 6; break; }
                w.flow(r, { indent, align: alignOf(el) });
                break;
            }
            default:
                if (el.textContent.trim() !== '') w.flow(runs(el), { indent });
        }
    };
    [...body.children].forEach((el) => block(el));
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
        doc.setTitle(d.title);
        const fonts = {
            regular: await doc.embedFont(StandardFonts.Helvetica),
            bold: await doc.embedFont(StandardFonts.HelveticaBold),
            italic: await doc.embedFont(StandardFonts.HelveticaOblique),
            boldItalic: await doc.embedFont(StandardFonts.HelveticaBoldOblique),
        };
        const writer = new Writer(doc, fonts, await embedLetterhead(doc, d.letterhead), d.letterhead);
        const body = new DOMParser().parseFromString(`<body>${d.html}</body>`, 'text/html').body;
        render(writer, body, await embedImage(doc, d.signature));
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

document.querySelectorAll('[data-convention-pdf]').forEach((button) => {
    button.addEventListener('click', () => download(button.dataset.conventionPdf, button));
});
