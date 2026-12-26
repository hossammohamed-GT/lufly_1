(function () {
    'use strict';

    const root = document.querySelector('[data-hotline]');
    if (!root) return;

    const storageKey = 'lufly-hotline-dismissed';
    let closed = false;
    let visible = false;
    let showTimer = null;
    let hideTimer = null;

    function timing(name, fallback, minimum) {
        const raw = root.getAttribute(name);
        if (raw === null || raw === '') return fallback;
        const value = Number(raw);
        return Number.isFinite(value) ? Math.max(minimum, value) : fallback;
    }

    const initialDelay = timing('data-initial-delay', 10000, 0);
    const visibleDuration = timing('data-visible-duration', 10000, 1000);
    const repeatDelay = timing('data-repeat-delay', 30000, 1000);

    function hasDismissed() {
        try {
            if (window.localStorage.getItem(storageKey) === '1') return true;
        } catch (error) { /* Storage can be disabled by the browser. */ }
        try {
            if (window.sessionStorage.getItem(storageKey) === '1') return true;
        } catch (error) { /* Use the in-memory state for this page. */ }
        return false;
    }

    function rememberDismissed() {
        try { window.localStorage.setItem(storageKey, '1'); } catch (error) { /* See above. */ }
        try { window.sessionStorage.setItem(storageKey, '1'); } catch (error) { /* See above. */ }
    }

    function removeRoot() {
        if (root.parentNode) root.parentNode.removeChild(root);
    }

    function clearShowTimer() {
        if (showTimer !== null) {
            window.clearTimeout(showTimer);
            showTimer = null;
        }
    }

    function clearHideTimer() {
        if (hideTimer !== null) {
            window.clearTimeout(hideTimer);
            hideTimer = null;
        }
    }

    function clearTimers() {
        clearShowTimer();
        clearHideTimer();
    }

    function scheduleShow(delay) {
        clearShowTimer();
        if (closed || visible) return;
        showTimer = window.setTimeout(show, delay);
    }

    function show() {
        showTimer = null;
        if (closed || visible) return;
        if (document.hidden) {
            showTimer = window.setTimeout(show, 500);
            return;
        }
        visible = true;
        root.hidden = false;
        window.requestAnimationFrame(function () {
            if (!closed && visible) root.classList.add('is-visible');
        });
        clearHideTimer();
        hideTimer = window.setTimeout(hide, visibleDuration);
    }

    function hide() {
        hideTimer = null;
        if (closed || !visible) return;
        visible = false;
        root.classList.remove('is-visible');
        root.hidden = true;
        // Automatic hiding is not a dismissal: the next page/cycle can show it again.
        scheduleShow(repeatDelay);
    }

    function dismiss() {
        if (closed) return;
        closed = true;
        visible = false;
        clearTimers();
        root.classList.remove('is-visible');
        root.hidden = true;
        rememberDismissed();
        removeRoot();
    }

    if (hasDismissed()) {
        closed = true;
        removeRoot();
        return;
    }

    const closeButton = root.querySelector('[data-hotline-close]');
    if (closeButton) closeButton.addEventListener('click', dismiss);

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            clearTimers();
            return;
        }
        if (closed) return;
        clearTimers();
        if (visible) {
            hideTimer = window.setTimeout(hide, visibleDuration);
        } else {
            scheduleShow(initialDelay);
        }
    });

    window.addEventListener('pagehide', clearTimers);
    window.addEventListener('pageshow', function () {
        if (closed) return;
        clearTimers();
        if (visible) {
            hideTimer = window.setTimeout(hide, visibleDuration);
        } else {
            scheduleShow(initialDelay);
        }
    });

    if (!document.hidden) scheduleShow(initialDelay);
})();
