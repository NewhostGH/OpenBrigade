(function () {
    'use strict';

    window.personnelAction = function (action) {
        const ids = Array.from(
            document.querySelectorAll('.personnelTable-row-check:checked')
        ).map(cb => cb.value);

        if (!ids.length) { window.obDialog.alert(document.getElementById('personnelTable_form').dataset.selectOne); return; }

        document.getElementById('SelectionMail').value = ids.join(',');

        const form = document.getElementById('personnelTable_form');
        const actions = {
            mail:     form.dataset.composeUrl,
            emails:   form.dataset.exportEmailsUrl,
            contacts: form.dataset.exportContactsUrl,
        };
        form.action = actions[action] || form.dataset.composeUrl;
        form.method = (action === 'emails' || action === 'contacts') ? 'POST' : form.dataset.origMethod || 'POST';
        form.submit();
    };

    // Badges (#10): drawn in the browser by ob-pdf-personnel.js.
    window.personnelBadges = function (layout) {
        const ids = Array.from(
            document.querySelectorAll('.personnelTable-row-check:checked')
        ).map(cb => cb.value);

        if (!ids.length) { window.obDialog.alert(document.getElementById('personnelTable_form').dataset.selectOne); return; }
        if (window.__downloadBadgesPdf) {
            window.__downloadBadgesPdf(ids, layout, document.querySelector('[data-badges-btn]'));
        }
    };

    window.personnelMailto = function () {
        const emails = Array.from(
            document.querySelectorAll('.personnelTable-row-check:checked')
        ).map(cb => cb.dataset.email).filter(Boolean);

        if (!emails.length) { window.obDialog.alert(document.getElementById('personnelTable_form').dataset.selectOneEmail); return; }
        window.location.href = 'mailto:' + emails.join(',');
    };

}());
