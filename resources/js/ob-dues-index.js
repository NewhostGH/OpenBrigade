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

// Cotisations sheet: every change is saved as it is made (no save button).
// window.COTIS_STATS: {paid, pending, total} over the whole search, set by the Blade template.

(function () {
    var root = document.querySelector('[data-ob-dues]');
    if (!root) return;

    var t = window.COTIS_I18N || {};
    var stats = window.COTIS_STATS || { paid: 0, pending: 0, total: 0 };
    var queue = {};
    var timer = null;
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var money = new Intl.NumberFormat((document.documentElement.lang === 'en' ? 'en-GB' : 'fr-FR'), { style: 'currency', currency: 'EUR' });

    function row(pid) { return document.getElementById('row-' + pid); }
    function field(prefix, pid) { return document.getElementById(prefix + '-' + pid); }

    function state(pid, kind, title) {
        var el = row(pid) && row(pid).querySelector('[data-dues-state]');
        if (!el) return;
        el.className = 'ob-dues-state ms-2 is-' + kind;
        el.title = title || '';
        el.innerHTML = kind === 'saving' ? '<i class="fas fa-circle-notch fa-spin" aria-hidden="true"></i>'
            : kind === 'saved' ? '<i class="fas fa-check" aria-hidden="true"></i>'
            : kind === 'error' ? '<i class="fas fa-triangle-exclamation" aria-hidden="true"></i>' : '';
        if (kind === 'saved') setTimeout(function () { if (el.classList.contains('is-saved')) state(pid, 'idle'); }, 1800);
    }

    function showStats() {
        var paid = document.getElementById('paidCounter');
        var pending = document.getElementById('pendingCounter');
        var total = document.getElementById('paidTotal');
        if (paid) paid.textContent = t.paid.replace(':count', stats.paid);
        if (pending) pending.textContent = t.pending.replace(':count', stats.pending);
        if (total) total.textContent = money.format(stats.total);
    }

    function payload(pid) {
        var paid = field('paid', pid);
        var mode = field('mode', pid);
        return {
            pid: pid,
            paid: !!(paid && paid.checked),
            montant: (field('montant', pid) || {}).value || 0,
            date: (field('date', pid) || {}).value || '',
            comment: (field('comment', pid) || {}).value || '',
            mode: mode ? mode.value : null,
        };
    }

    function flush() {
        timer = null;
        var pids = Object.keys(queue);
        queue = {};
        if (!pids.length) return;
        pids.forEach(function (pid) {
            state(pid, 'saving', t.saving || '');
            var m = field('mode', pid);
            if (m) delete m.dataset.dirty;
        });

        fetch(root.dataset.url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ year: root.dataset.year, periode: root.dataset.periode, rows: pids.map(payload) }),
        }).then(function (r) {
            if (!r.ok) throw new Error(r.status);
            return r.json();
        }).then(function (data) {
            data.saved.forEach(function (s) {
                var tr = row(s.pid);
                if (!tr) return;
                var wasPaid = tr.dataset.paid === '1';
                var was = parseFloat(tr.dataset.amount || '0');
                if (wasPaid) { stats.paid--; stats.total -= was; } else { stats.pending--; }
                if (s.paid) { stats.paid++; stats.total += s.montant; } else { stats.pending++; }
                tr.dataset.paid = s.paid ? '1' : '0';
                tr.dataset.amount = s.paid ? s.montant : 0;
                if (s.date && field('date', s.pid)) field('date', s.pid).value = s.date;
                state(s.pid, 'saved', t.saved || '');
            });
            stats.total = Math.round(stats.total * 100) / 100;
            showStats();
        }).catch(function () {
            pids.forEach(function (pid) { state(pid, 'error', t.failed || ''); });
        });
    }

    // Changes of one burst (typing, check all) leave in a single request.
    function schedule(pid) {
        var tr = row(pid);
        var paid = field('paid', pid);
        // An unpaid row that stays unpaid has nothing to record (the mode alone still goes).
        queue[pid] = true;
        if (tr && paid && !paid.checked && tr.dataset.paid !== '1' && !(field('mode', pid) && field('mode', pid).dataset.dirty)) {
            delete queue[pid];
            return;
        }
        clearTimeout(timer);
        timer = setTimeout(flush, 450);
    }

    window.onPaidToggle = function (checkbox) {
        var pid = checkbox.dataset.pid;
        var dateField = field('date', pid);
        var amountField = field('montant', pid);
        var tr = row(pid);

        if (checkbox.checked) {
            if (dateField && !dateField.value) dateField.value = checkbox.dataset.today;
            if (amountField) amountField.style.color = 'var(--ob-ok-ink)';
            if (tr) tr.classList.remove('table-light');
        } else {
            if (dateField) dateField.value = '';
            if (amountField) amountField.style.color = 'var(--bs-secondary)';
            if (tr) tr.classList.add('table-light');
        }
        schedule(pid);
    };

    window.onAmountChange = function (input, pid) {
        var check = field('paid', pid);
        if (check && !check.checked && parseFloat(input.value) > 0) {
            check.checked = true;
            check.dispatchEvent(new Event('change'));
        } else {
            schedule(pid);
        }
    };

    window.onDateChange = function (input, pid) {
        var check = field('paid', pid);
        if (check && !check.checked && input.value) {
            check.checked = true;
            check.dispatchEvent(new Event('change'));
        } else {
            schedule(pid);
        }
    };

    // Mass action: every ticked row has paid.
    document.addEventListener('click', function (e) {
        if (!e.target.closest || !e.target.closest('[data-dues-pay-selected]')) return;
        document.querySelectorAll('.cotisationsTable-row-check:checked').forEach(function (box) {
            var paid = field('paid', box.value);
            if (paid && !paid.checked) {
                paid.checked = true;
                paid.dispatchEvent(new Event('change'));
            }
        });
    });

    // Date, comment and payment mode: save when the field is left / chosen.
    root.addEventListener('change', function (e) {
        var t = e.target;
        var tr = t.closest && t.closest('tr[data-pid]');
        if (!tr) return;
        if (t.matches('[data-dues-mode]')) { t.dataset.dirty = '1'; schedule(tr.dataset.pid); }
        else if (t.id && t.id.indexOf('comment-') === 0) schedule(tr.dataset.pid);
    });
})();
