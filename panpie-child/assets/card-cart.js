/**
 * Product cards: quantity stepper + AJAX "Add to cart" (no page reload).
 *
 * - The stepper is always visible and starts at 1. + / - / typing only change the number.
 * - "Add to cart" adds that many items to the cart, then resets the stepper to 1.
 * - Buttons are locked while the request runs.
 */
(function () {
    'use strict';

    var cfg = window.manoushCardCart;
    var $ = window.jQuery;
    if (!cfg) { return; }

    var MAX = 999;

    function post(data) {
        var body = new URLSearchParams();
        body.append('action', 'manoush_card_cart');
        body.append('nonce', cfg.nonce);
        Object.keys(data).forEach(function (k) { body.append(k, data[k]); });

        return fetch(cfg.ajax, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        }).then(function (r) { return r.json(); });
    }

    function parts(root) {
        return {
            add: root.querySelector('.mcc-add'),
            input: root.querySelector('.mcc-input'),
            minus: root.querySelector('.mcc-minus'),
            plus: root.querySelector('.mcc-plus'),
            msg: root.querySelector('.mcc-msg'),
            label: root.querySelector('.mcc-add span')
        };
    }

    function clamp(n) {
        n = parseInt(n, 10);
        if (!n || n < 1) { n = 1; }
        return Math.min(n, MAX);
    }

    function currentQty(root) { return clamp(parts(root).input.value); }

    function setBusy(root, busy) {
        var p = parts(root);
        root.classList.toggle('is-busy', busy);
        [p.add, p.minus, p.plus, p.input].forEach(function (el) {
            if (el) { el.disabled = busy; }
        });
    }

    function showMessage(root, text) {
        var p = parts(root);
        if (!p.msg) { return; }
        clearTimeout(root.__msgTimer);
        if (!text) {
            p.msg.hidden = true;
            p.msg.textContent = '';
            return;
        }
        p.msg.textContent = text;
        p.msg.hidden = false;
        root.__msgTimer = setTimeout(function () { p.msg.hidden = true; }, 5000);
    }

    // Brief confirmation on the button itself.
    function flashAdded(root) {
        var p = parts(root);
        if (!p.label) { return; }
        if (!root.__label) { root.__label = p.label.textContent; }
        p.label.textContent = cfg.i18n.added;
        p.add.classList.add('is-added');
        clearTimeout(root.__flashTimer);
        root.__flashTimer = setTimeout(function () {
            p.label.textContent = root.__label;
            p.add.classList.remove('is-added');
        }, 1500);
    }

    function applyFragments(fragments) {
        if (!fragments || !$) { return; }
        $.each(fragments, function (selector, html) {
            $(selector).replaceWith(html);
        });
        $(document.body).trigger('wc_fragments_refreshed');
    }

    function add(root) {
        var qty = currentQty(root);
        parts(root).input.value = qty;
        setBusy(root, true);
        showMessage(root, '');

        post({ op: 'add', product_id: root.getAttribute('data-product-id'), qty: qty })
            .then(function (res) {
                setBusy(root, false);
                if (res && res.success) {
                    applyFragments(res.data.fragments);
                    if (res.data.message) {
                        showMessage(root, res.data.message);
                    } else {
                        parts(root).input.value = 1;
                        flashAdded(root);
                    }
                } else {
                    showMessage(root, res && res.data && res.data.message ? res.data.message : cfg.i18n.error);
                }
            })
            .catch(function () {
                setBusy(root, false);
                showMessage(root, cfg.i18n.error);
            });
    }

    document.addEventListener('click', function (e) {
        var t = e.target.closest ? e.target.closest('.mcc-add, .mcc-plus, .mcc-minus') : null;
        if (!t) { return; }
        var root = t.closest('.mcc-actions[data-product-id]');
        if (!root) { return; } // plain link buttons keep working normally
        e.preventDefault();
        if (root.classList.contains('is-busy')) { return; }

        var p = parts(root);
        if (t.classList.contains('mcc-add')) {
            add(root);
        } else if (t.classList.contains('mcc-plus')) {
            p.input.value = clamp(currentQty(root) + 1);
        } else {
            p.input.value = clamp(currentQty(root) - 1);
        }
    });

    document.addEventListener('change', function (e) {
        var input = e.target.closest ? e.target.closest('.mcc-input') : null;
        if (input) { input.value = clamp(input.value); }
    });

    // Enter in the quantity box adds to cart.
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.classList && e.target.classList.contains('mcc-input')) {
            e.preventDefault();
            e.target.value = clamp(e.target.value);
            var root = e.target.closest('.mcc-actions[data-product-id]');
            if (root && !root.classList.contains('is-busy')) { add(root); }
        }
    });
})();
