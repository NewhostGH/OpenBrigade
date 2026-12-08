// Motion that needs to know where things are (UI migration plan §2):
// a modal opens out of its trigger, a tab pane enters from the side of the
// tab you came from. CSS in ob-motion.css; reduced motion zeroes both.

document.addEventListener('show.bs.modal', (e) => {
    const btn = e.relatedTarget;
    if (!(btn instanceof Element)) {
        e.target.style.removeProperty('--ob-from-x');
        e.target.style.removeProperty('--ob-from-y');
        return;
    }
    const r = btn.getBoundingClientRect();
    e.target.style.setProperty('--ob-from-x', `${r.left + r.width / 2 - window.innerWidth / 2}px`);
    e.target.style.setProperty('--ob-from-y', `${r.top + r.height / 2 - window.innerHeight / 2}px`);
});

document.addEventListener('show.bs.tab', (e) => {
    const bar = e.target.closest('.nav');
    const pane = document.querySelector(e.target.dataset.bsTarget || e.target.getAttribute('href') || '');
    if (!bar || !pane || !e.relatedTarget) return;
    const tabs = [...bar.querySelectorAll('[data-bs-toggle="tab"], [data-bs-toggle="pill"]')];
    const dir = tabs.indexOf(e.target) > tabs.indexOf(e.relatedTarget) ? 'ob-in-right' : 'ob-in-left';
    pane.classList.remove('ob-in-right', 'ob-in-left');
    void pane.offsetWidth;
    pane.classList.add(dir);
});
