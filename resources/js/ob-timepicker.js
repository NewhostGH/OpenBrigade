/** x-ob-timepicker: close the open panel on outside click or Escape. */
(function () {
    'use strict';

    function closeAll(except) {
        document.querySelectorAll('[data-ob-timepicker][open]').forEach(function (d) {
            if (d !== except) d.removeAttribute('open');
        });
    }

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
