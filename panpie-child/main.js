(function () {
    'use strict';

    /* ---------- helpers ---------- */
    function closeAll(except, focusToggle) {
        document.querySelectorAll('[data-wqms-account].is-open').forEach(function (w) {
            if (w === except) {
                return;
            }

            w.classList.remove('is-open');

            var toggle = w.querySelector('.wqms-account__toggle');

            if (toggle) {
                toggle.setAttribute('aria-expanded', 'false');

                if (focusToggle) {
                    toggle.focus();
                }
            }
        });
    }

    /* ---------- account dropdown click delegation ---------- */
    document.addEventListener('click', function (e) {
        var toggle = e.target.closest
            ? e.target.closest('.wqms-account__toggle')
            : null;

        if (toggle) {
            e.preventDefault();

            var widget = toggle.closest('[data-wqms-account]');

            if (!widget) {
                return;
            }

            var open = !widget.classList.contains('is-open');

            closeAll(widget, false);

            widget.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');

            return;
        }

        /* Click outside any widget closes all */
        if (
            !e.target.closest ||
            !e.target.closest('[data-wqms-account]')
        ) {
            closeAll(null, false);
        }
    });

    /* ---------- keyboard ---------- */
    document.addEventListener('keydown', function (e) {
        /* Escape closes all and focuses first toggle */
        if (e.key === 'Escape') {
            closeAll(null, true);
            return;
        }

        var widget = e.target.closest
            ? e.target.closest('[data-wqms-account].is-open')
            : null;

        if (!widget) {
            return;
        }

        /* Arrow navigation */
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();

            var links = Array.prototype.slice.call(
                widget.querySelectorAll('.wqms-account__menu a')
            );

            if (!links.length) {
                return;
            }

            var i = links.indexOf(document.activeElement);

            var next = e.key === 'ArrowDown'
                ? (i + 1) % links.length
                : (i - 1 + links.length) % links.length;

            links[next].focus();

            return;
        }

        /* Enter / Space on trigger */
        if (
            (e.key === 'Enter' || e.key === ' ') &&
            e.target.classList.contains('wqms-account__toggle')
        ) {
            e.preventDefault();
            e.target.click();
        }
    });

    /* ---------- logged-in state ---------- */
    function syncLoggedInState() {
        if (!document.body) {
            return;
        }

        var loggedIn =
            document.body.classList.contains('logged-in') ||
            document.body.classList.contains('woocommerce-logged-in') ||
            document.body.classList.contains('user-logged-in');

        document.querySelectorAll('[data-wqms-account]').forEach(function (w) {
            var attr = w.getAttribute('data-logged-in');

            if (attr === '1' || attr === 'true') {
                w.classList.add('is-logged-in');
            } else if (attr === '0' || attr === 'false') {
                w.classList.remove('is-logged-in');
            } else if (loggedIn) {
                w.classList.add('is-logged-in');
            }
        });
    }

    /* ---------- login page tabs ---------- */
    function initLoginTabs() {
        var tabBar = document.querySelector('.manoush-login__tabs');

        if (!tabBar) {
            return;
        }

        tabBar.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('.manoush-login__tab') : null;

            if (!btn) {
                return;
            }

            var target = btn.getAttribute('data-manoush-tab');

            // Update tab buttons
            tabBar.querySelectorAll('.manoush-login__tab').forEach(function (t) {
                var active = t === btn;
                t.classList.toggle('is-active', active);
                t.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            // Update panels
            document.querySelectorAll('.manoush-login__panel').forEach(function (panel) {
                var panelTarget = panel.id.replace('manoush-panel-', '');
                if (panelTarget === target) {
                    panel.removeAttribute('hidden');
                } else {
                    panel.setAttribute('hidden', '');
                }
            });
        });
    }

    /* ---------- nav toggle ---------- */
    function initNavToggle() {
        if (typeof jQuery === 'undefined') {
            console.log('jQuery is not Loaded');
            return;
        }

        console.log('jQuery is Loaded');
        console.log('Manoush JS Loaded');

        jQuery(document).on('click', '.manoush--toggleNav', function (e) {
            e.preventDefault();

            jQuery(this).toggleClass('active');
            jQuery('body').toggleClass('nav-open');
        });
    }

    /* ---------- DOM ready ---------- */
    function init() {
        syncLoggedInState();
        initNavToggle();
        initLoginTabs();

        /* Observe body class changes only after body exists */
        if (document.body && typeof MutationObserver !== 'undefined') {
            var observer = new MutationObserver(function () {
                syncLoggedInState();
            });

            observer.observe(document.body, {
                attributes: true,
                attributeFilter: ['class']
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    /* ---------- initial focus management ---------- */
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' && e.key !== ' ') {
            return;
        }

        var toggle = e.target.closest
            ? e.target.closest('.wqms-account__toggle')
            : null;

        if (!toggle) {
            return;
        }

        setTimeout(function () {
            var widget = toggle.closest('[data-wqms-account]');

            if (
                widget &&
                widget.classList.contains('is-open')
            ) {
                var first = widget.querySelector(
                    '.wqms-account__menu a'
                );

                if (first) {
                    first.focus();
                }
            }
        }, 50);
    });

})();