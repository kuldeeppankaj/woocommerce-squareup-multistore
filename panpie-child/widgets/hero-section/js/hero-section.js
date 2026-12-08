/**
 * Manoush Hero Section.
 *
 * 1) Sets --mhs-vw (the visible page width, without the scrollbar) on full-width heroes
 *    so they can span the browser without causing sideways scrolling.
 * 2) Entrance animation: when the section comes into view its elements appear one by one
 *    (.mhs--in), then it stays still. When the section leaves the view the animation is
 *    reset, so scrolling back plays it again.
 */
(function () {
    'use strict';

    /* ---------- full width ---------- */

    function setWidth(scope) {
        var width = document.documentElement.clientWidth;
        (scope || document).querySelectorAll('.mhs--bleed').forEach(function (el) {
            el.style.setProperty('--mhs-vw', width + 'px');
        });
    }

    /* ---------- entrance animation ---------- */

    // In reveal order: [selector, animation type]
    var SEQUENCE = [
        ['.mhs__ribbon', 'left'],
        ['.mhs__heading', 'up'],
        ['.mhs__sub', 'up'],
        ['.mhs__list-item', 'up'],
        ['.mhs__btn', 'up'],
        ['.mhs__pizza', 'zoom'],
        ['.mhs__float--1', 'pop'],
        ['.mhs__float--2', 'pop'],
        ['.mhs__corner--1', 'pop'],
        ['.mhs__corner--2', 'pop']
    ];

    function isEditor() {
        return !!(window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode());
    }

    function initAnimation(el) {
        if (!el.classList.contains('mhs--anim')) { return; }

        if (el.__mhsObserver) {
            el.__mhsObserver.disconnect();
            el.__mhsObserver = null;
        }

        // Keep the editor static so content is always visible while editing.
        if (isEditor() || !('IntersectionObserver' in window)) {
            el.classList.remove('mhs--armed');
            return;
        }

        var index = 0;
        SEQUENCE.forEach(function (step) {
            el.querySelectorAll(step[0]).forEach(function (node) {
                node.classList.add('mhs-a', 'mhs-a--' + step[1]);
                node.style.setProperty('--mhs-i', index);
                index++;
            });
        });

        el.classList.add('mhs--armed');

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.intersectionRatio >= 0.25) {
                    el.classList.add('mhs--in');
                } else if (!entry.isIntersecting) {
                    // Fully out of view: reset so it plays again next time.
                    el.classList.remove('mhs--in');
                }
            });
        }, { threshold: [0, 0.25] });

        observer.observe(el);
        el.__mhsObserver = observer;
    }

    function initAll(scope) {
        (scope || document).querySelectorAll('.mhs').forEach(initAnimation);
    }

    document.addEventListener('DOMContentLoaded', function () { setWidth(); initAll(); });
    window.addEventListener('load', function () { setWidth(); });
    window.addEventListener('resize', function () { setWidth(); });

    // Elementor editor / preview: re-run when the widget is (re)rendered.
    window.addEventListener('elementor/frontend/init', function () {
        if (window.elementorFrontend && window.elementorFrontend.hooks) {
            window.elementorFrontend.hooks.addAction('frontend/element_ready/manoush-hero-section.default', function ($el) {
                var scope = $el && $el[0] ? $el[0] : document;
                setWidth(scope);
                initAll(scope);
            });
        }
    });
})();
