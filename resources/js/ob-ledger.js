/**
 * Ledger (Bilan financier): hiding or showing a line swaps the ledger in place, so the open
 * folds and the scroll position stay as they are (no page reload).
 */
(function () {
    'use strict';

    function openFolds(root) {
        var open = [];
        root.querySelectorAll('details[data-fold][open]').forEach(function (d) { open.push(d.dataset.fold); });
        return open;
    }

    // Section and category eyes sit in a <summary>: not focusable, the H key does the same.
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'h' && e.key !== 'H') return;
        var s = document.activeElement;
        if (!s || s.tagName !== 'SUMMARY' || !s.closest('[data-ob-ledger]')) return;
        var eye = s.querySelector('[data-ob-hide]');
        if (eye) { e.preventDefault(); eye.click(); }
    });

    document.addEventListener('click', function (e) {
        var eye = e.target.closest ? e.target.closest('[data-ob-ledger] .ob-ledger-eye') : null;
        if (!eye || e.ctrlKey || e.metaKey || e.shiftKey) return;
        e.preventDefault();

        var ledger = eye.closest('[data-ob-ledger]');
        var url = eye.href || eye.dataset.obHide;
        var open = openFolds(ledger);
        var scroll = ledger.scrollLeft;

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var fresh = doc.querySelector('[data-ob-ledger]');
                if (!fresh) throw new Error('no ledger');

                fresh.querySelectorAll('details[data-fold]').forEach(function (d) {
                    d.open = open.indexOf(d.dataset.fold) !== -1;
                });
                ledger.replaceWith(fresh);
                fresh.scrollLeft = scroll;

                // Export tabs carry the hidden lines too.
                var tabs = document.querySelector('.ob-ls-tabs');
                var freshTabs = doc.querySelector('.ob-ls-tabs');
                if (tabs && freshTabs) tabs.replaceWith(freshTabs);

                history.replaceState(null, '', url);
            })
            .catch(function () { window.location.href = url; });
    }, true);
})();
