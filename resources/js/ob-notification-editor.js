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

// Administration ▸ Notifications: TipTap editors, tag picker and live preview
// for templates and the shared e-mail layout (#116).

import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import TextAlign from '@tiptap/extension-text-align';
import { TextStyle, Color } from '@tiptap/extension-text-style';
import Image from '@tiptap/extension-image';

const form = document.querySelector('[data-ob-mail-form]');
let lastTarget = null; // last focused editor (Editor) or text field (HTMLElement)

async function prompted(message, current) {
    const value = await window.obDialog.prompt(message, current || '');
    return value === null ? null : value.trim();
}

function mountEditor(root) {
    const content = root.querySelector('[data-editor-content]');
    const input = root.querySelector('[data-editor-input]');
    const source = root.querySelector('[data-editor-source]');
    const toolbar = root.querySelector('[role="toolbar"]');
    const t = (key) => toolbar.querySelector(`[data-cmd="${key}"]`)?.getAttribute('title') || '';

    const editor = new Editor({
        element: content,
        content: input.value,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3] },
                link: {
                    openOnClick: false,
                    // Tags such as ##activite.lien## are valid link targets.
                    isAllowedUri: (url, ctx) => url.startsWith('##') || ctx.defaultValidate(url),
                },
            }),
            TextAlign.configure({ types: ['heading', 'paragraph'] }),
            TextStyle,
            Color,
            Image,
        ],
        editorProps: { attributes: { class: 'ob-mail-editor-body', style: 'outline:none; min-height:inherit;', role: 'textbox', 'aria-multiline': 'true', 'aria-label': root.dataset.label || '' } },
        onUpdate: ({ editor: e }) => {
            input.value = e.getHTML();
            schedulePreview();
        },
        onFocus: ({ editor: e }) => { lastTarget = e; },
        onSelectionUpdate: () => refreshToolbar(),
        onTransaction: () => refreshToolbar(),
    });

    const active = {
        bold: () => editor.isActive('bold'),
        italic: () => editor.isActive('italic'),
        underline: () => editor.isActive('underline'),
        strike: () => editor.isActive('strike'),
        h2: () => editor.isActive('heading', { level: 2 }),
        h3: () => editor.isActive('heading', { level: 3 }),
        bullet: () => editor.isActive('bulletList'),
        ordered: () => editor.isActive('orderedList'),
        quote: () => editor.isActive('blockquote'),
        left: () => editor.isActive({ textAlign: 'left' }),
        center: () => editor.isActive({ textAlign: 'center' }),
        right: () => editor.isActive({ textAlign: 'right' }),
        link: () => editor.isActive('link'),
    };

    function refreshToolbar() {
        Object.entries(active).forEach(([key, test]) => {
            toolbar.querySelector(`[data-cmd="${key}"]`)?.classList.toggle('active', test());
        });
    }

    const commands = {
        bold: (c) => c.toggleBold(),
        italic: (c) => c.toggleItalic(),
        underline: (c) => c.toggleUnderline(),
        strike: (c) => c.toggleStrike(),
        h2: (c) => c.toggleHeading({ level: 2 }),
        h3: (c) => c.toggleHeading({ level: 3 }),
        bullet: (c) => c.toggleBulletList(),
        ordered: (c) => c.toggleOrderedList(),
        quote: (c) => c.toggleBlockquote(),
        left: (c) => c.setTextAlign('left'),
        center: (c) => c.setTextAlign('center'),
        right: (c) => c.setTextAlign('right'),
        hr: (c) => c.setHorizontalRule(),
        undo: (c) => c.undo(),
        redo: (c) => c.redo(),
    };

    toolbar.addEventListener('click', async (event) => {
        const button = event.target.closest('button[data-cmd]');
        if (!button) return;
        const cmd = button.dataset.cmd;

        if (cmd === 'source') {
            const showing = !source.classList.contains('d-none');
            if (showing) {
                editor.commands.setContent(source.value, { emitUpdate: true });
                input.value = editor.getHTML();
            } else {
                source.value = editor.getHTML();
            }
            source.classList.toggle('d-none', showing);
            content.classList.toggle('d-none', !showing);
            button.classList.toggle('active', !showing);
            return;
        }
        if (cmd === 'link') {
            const url = await prompted(document.documentElement.dataset.linkPrompt || t('link'), editor.getAttributes('link').href);
            if (url === null) return;
            const chain = editor.chain().focus().extendMarkRange('link');
            (url === '' ? chain.unsetLink() : chain.setLink({ href: url })).run();
            return;
        }
        if (cmd === 'image') {
            const src = await prompted(t('image'), '');
            if (src) editor.chain().focus().setImage({ src }).run();
            return;
        }
        if (commands[cmd]) commands[cmd](editor.chain().focus()).run();
    });

    toolbar.querySelector('[data-cmd="color"]')?.addEventListener('input', (event) => {
        editor.chain().focus().setColor(event.target.value).run();
    });

    source.addEventListener('focus', () => { lastTarget = source; });
    source.addEventListener('input', () => {
        input.value = source.value;
        schedulePreview();
    });

    return editor;
}

const editors = [...document.querySelectorAll('[data-ob-editor]')].map(mountEditor);
if (editors.length > 0 && lastTarget === null) lastTarget = editors[0];

// ── Tag picker ────────────────────────────────────────────────────────────────

document.querySelectorAll('[data-tag-target]').forEach((field) => {
    field.addEventListener('focus', () => { lastTarget = field; });
    field.addEventListener('input', () => schedulePreview());
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-ob-tag]');
    if (!button || !lastTarget) return;
    const tag = button.dataset.obTag;

    if (lastTarget instanceof Editor) {
        lastTarget.chain().focus().insertContent(tag).run();
        return;
    }
    const field = lastTarget;
    const start = field.selectionStart ?? field.value.length;
    const end = field.selectionEnd ?? start;
    field.value = field.value.slice(0, start) + tag + field.value.slice(end);
    field.focus();
    field.selectionStart = field.selectionEnd = start + tag.length;
    field.dispatchEvent(new Event('input', { bubbles: true }));
});

// ── Preview ───────────────────────────────────────────────────────────────────

let previewTimer = null;

function schedulePreview() {
    clearTimeout(previewTimer);
    previewTimer = setTimeout(refreshPreview, 800);
}

async function refreshPreview() {
    if (!form) return;
    const frame = document.querySelector('[data-ob-preview-frame]');
    const subject = document.querySelector('[data-ob-preview-subject]');
    if (!frame) return;

    const data = new FormData(form);
    data.delete('_method');
    if (form.hasAttribute('data-ob-layout-form')) data.set('layout', '1');

    try {
        const response = await fetch(form.dataset.previewUrl, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: data,
        });
        if (!response.ok) return;
        const json = await response.json();
        frame.srcdoc = json.html;
        if (subject) subject.textContent = json.subject;
    } catch {
        // Preview is best-effort; saving still works.
    }
}

document.querySelector('[data-ob-preview-refresh]')?.addEventListener('click', refreshPreview);
form?.addEventListener('input', (event) => {
    if (event.target.matches('input[type="color"], input[type="checkbox"]')) schedulePreview();
});
form?.addEventListener('change', (event) => {
    if (event.target.matches('input[type="checkbox"]')) schedulePreview();
});
refreshPreview();
