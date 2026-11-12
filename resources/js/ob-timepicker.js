/** x-ob-timepicker: close the open panel on outside click or Escape; open it on the side that fits. */
(function () {
    'use strict';

    function closeAll(except) {
        document.querySelectorAll('[data-ob-timepicker][open]').forEach(function (d) {
            if (d !== except) d.removeAttribute('open');
        });
    }

    // The panel hangs from the button's right edge; when the button is near the left edge of the
    // screen that would push it out of view, so it hangs from the left edge instead.
    document.addEventListener('toggle', function (e) {
        var d = e.target;
        if (!d.matches || !d.matches('[data-ob-timepicker]') || !d.open) return;
        var panel = d.querySelector('.ob-timepicker-panel');
        if (!panel) return;
        d.classList.remove('is-left');
        if (panel.getBoundingClientRect().left < 8) d.classList.add('is-left');
    }, true);

    document.addEventListener('click', function (e) {
        closeAll(e.target.closest ? e.target.closest('[data-ob-timepicker]') : null);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        var open = document.querySelector('[data-ob-timepicker][open]');
        if (open) {
            open.removeAttribute('open');
            var s = open.querySelector('summary');
            if (s) s.focus();
        }
    });
})();
