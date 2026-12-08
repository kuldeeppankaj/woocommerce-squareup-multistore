/**
 * Manoush & Co — Elementor section widgets.
 *
 * Packages: category filter tabs. Uses one delegated listener, so it works
 * for any number of widget instances and survives Elementor editor re-renders.
 */
(function () {
    'use strict';

    if (window.manoushWidgetsInit) {
        return;
    }
    window.manoushWidgetsInit = true;

    document.addEventListener('click', function (e) {
        var tab = e.target.closest ? e.target.closest('.manoush-tab') : null;

        if (!tab) {
            return;
        }

        var root = tab.closest('.manoush-packages');

        if (!root) {
            return;
        }

        var filter = tab.getAttribute('data-filter');

        root.querySelectorAll('.manoush-tab').forEach(function (t) {
            t.setAttribute('aria-pressed', t === tab ? 'true' : 'false');
        });

        root.querySelectorAll('.manoush-pkg').forEach(function (pkg) {
            var cats = ' ' + (pkg.getAttribute('data-cats') || '') + ' ';
            pkg.hidden = !(filter === '*' || cats.indexOf(' ' + filter + ' ') !== -1);
        });
    });
})();
