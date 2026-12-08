/**
 * Manoush & Co — Order Received countdown.
 *
 * Reads window.manoushThankyou (set by wp_localize_script):
 *   state        'running' while counting down, otherwise nothing to do
 *   phase        ontime | delay1 | delay2 | overdue | ready | done | waiting
 *   timeDiff     seconds left in the current phase (server-calculated)
 *   total        full length in seconds of the current phase (for the ring)
 *   delaySeconds length of each delay phase
 *   phases       text for each phase
 *
 * Flow: ontime -> delay1 -> delay2 -> overdue (stops at 00:00, no loop).
 * The server derives the same phase on every page load, so a refresh always
 * lands on the right one.
 */
(function () {
    'use strict';

    var cfg = window.manoushThankyou;
    var root = document.querySelector('[data-manoush-thankyou]');

    if (!cfg || !root || cfg.state !== 'running') {
        return;
    }

    var order = ['ontime', 'delay1', 'delay2', 'overdue'];
    var index = order.indexOf(cfg.phase);

    if (index < 0 || index > 2) {
        return;
    }

    var els = {
        time: root.querySelector('[data-mt-time]'),
        unit: root.querySelector('[data-mt-unit]'),
        eyebrow: root.querySelector('[data-mt-eyebrow]'),
        headline: root.querySelector('[data-mt-headline]'),
        message: root.querySelector('[data-mt-message]'),
        progress: root.querySelector('.manoush-timer__progress')
    };

    var delayMs = Number(cfg.delaySeconds) * 1000;
    var totalMs = Number(cfg.total) * 1000;
    var phaseEnd = Date.now() + Number(cfg.timeDiff) * 1000;
    var timerId = null;

    function pad(n) {
        return n < 10 ? '0' + n : String(n);
    }

    /* Swap the texts and the phase class (colours come from CSS). */
    function applyPhase(name) {
        var copy = cfg.phases[name];

        root.setAttribute('data-phase', name);

        if (!copy) {
            return;
        }

        els.eyebrow.textContent = copy.eyebrow;
        els.message.textContent = copy.message;
        els.unit.textContent = copy.unit;

        if (copy.headline) {
            els.headline.textContent = copy.headline;
        }
    }

    function render(remainingMs) {
        var secs = Math.max(0, Math.ceil(remainingMs / 1000));
        var mins = Math.ceil(secs / 60);
        var fill = 1 - Math.min(1, Math.max(0, remainingMs / totalMs));

        els.time.textContent = pad(Math.floor(secs / 60)) + ':' + pad(secs % 60);

        if (order[index] !== 'overdue') {
            els.headline.textContent = mins + ' ' + (mins === 1 ? cfg.minute : cfg.minutes);
        }

        els.progress.style.strokeDashoffset = (fill * 100).toFixed(2);
        els.progress.classList.toggle('is-empty', fill >= 1);
    }

    function tick() {
        var now = Date.now();
        var remaining = phaseEnd - now;

        /* Move through any phases that have already run out (also covers a
           tab that was asleep for a while). */
        while (remaining <= 0 && index < 3) {
            index++;

            if (order[index] === 'overdue') {
                applyPhase('overdue');
                els.time.textContent = '00:00';
                els.progress.style.strokeDashoffset = '100';
                els.progress.classList.add('is-empty');
                window.clearInterval(timerId);
                return;
            }

            totalMs = delayMs;
            phaseEnd += delayMs;
            remaining = phaseEnd - now;
            applyPhase(order[index]);
        }

        render(remaining);
    }

    applyPhase(order[index]);
    tick();
    timerId = window.setInterval(tick, 1000);

    /* Catch up straight away when the tab becomes visible again. */
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && order[index] !== 'overdue') {
            tick();
        }
    });
})();
