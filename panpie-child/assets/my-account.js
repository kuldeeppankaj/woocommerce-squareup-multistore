/**
 * Manoush & Co — My Account.
 * Mobile Account drawer (opened from the bottom bar).
 */
(function () {
    'use strict';

    /* ---------- Account drawer ---------- */

    var drawer = document.getElementById('manoush-drawer');
    var opener = document.querySelector('[data-manoush-drawer-open]');
    var closer = document.querySelector('[data-manoush-drawer-close]');
    var desktop = window.matchMedia('(min-width: 769px)');

    function focusables() {
        return Array.prototype.slice.call(
            drawer.querySelectorAll('a[href], button:not([disabled])')
        );
    }

    function openDrawer() {
        drawer.classList.add('is-open');
        drawer.setAttribute('aria-hidden', 'false');
        opener.setAttribute('aria-expanded', 'true');
        document.body.classList.add('manoush-drawer-open');
        closer.focus();
    }

    function closeDrawer(returnFocus) {
        if (!drawer.classList.contains('is-open')) {
            return;
        }

        drawer.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        opener.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('manoush-drawer-open');

        if (returnFocus) {
            opener.focus();
        }
    }

    if (drawer && opener && closer) {
        opener.addEventListener('click', openDrawer);

        closer.addEventListener('click', function () {
            closeDrawer(true);
        });

        document.addEventListener('keydown', function (e) {
            if (!drawer.classList.contains('is-open')) {
                return;
            }

            if (e.key === 'Escape') {
                closeDrawer(true);
                return;
            }

            /* Keep Tab inside the drawer while it is open. */
            if (e.key === 'Tab') {
                var items = focusables();
                var first = items[0];
                var last = items[items.length - 1];

                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        });

        /* Rotating to a wide screen: close it so scroll lock is released. */
        var onChange = function (e) {
            if (e.matches) {
                closeDrawer(false);
            }
        };

        if (desktop.addEventListener) {
            desktop.addEventListener('change', onChange);
        } else if (desktop.addListener) {
            desktop.addListener(onChange);
        }
    }
})();
