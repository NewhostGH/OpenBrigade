// Bulk competence entry: only the rows the user touched are submitted, so a
// large section stays under PHP's max_input_vars.
document.querySelectorAll('[data-qualif-bulk]').forEach((form) => {
    form.addEventListener('change', (e) => {
        const row = e.target.closest('[data-row]');
        if (row) {
            row.querySelector('[data-changed]').disabled = false;
            row.classList.add('table-warning');
        }
    });
    form.addEventListener('submit', () => {
        form.querySelectorAll('[data-row]').forEach((row) => {
            if (row.querySelector('[data-changed]').disabled) {
                row.querySelectorAll('input').forEach((i) => { i.disabled = true; });
            }
        });
    });
});
