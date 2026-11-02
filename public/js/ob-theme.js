/*
 * Theme before first paint (UI migration plan §4). <html data-theme-pref>
 * holds the user's choice: "transition", "nuit" or "auto" (follow the device,
 * the default). This sets <html data-theme> to the variant to show and
 * follows the device while the choice is "auto". Plain script, loaded
 * synchronously in <head>: a module would run after paint and flash.
 */
(function () {
    var root = document.documentElement;
    var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    function apply() {
        var pref = root.getAttribute('data-theme-pref') || 'auto';
        root.setAttribute('data-theme', pref === 'auto' ? (media && media.matches ? 'nuit' : 'transition') : pref);
    }
    apply();
    if (media && media.addEventListener) {
        media.addEventListener('change', apply);
    }
    window.obApplyTheme = apply;
}());
