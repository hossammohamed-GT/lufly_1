(function () {
    'use strict';

    const root = document.querySelector('[data-home-popup]');
    if (!root) return;
    const card = root.querySelector('.home-popup-card');
    if (!card) return;

    const storageKey = 'lufly.homePopup.shown';
    let shownThisPage = false;

    function hasShownInSession() {
        if (shownThisPage) return true;
        try {
            return window.sessionStorage.getItem(storageKey) === '1';
        } catch (error) {
            // Storage can be unavailable in hardened browsers. The in-memory
            // flag still prevents a second show on this page.
            return false;
        }
    }

    function markShownInSession() {
        try {
            window.sessionStorage.setItem(storageKey, '1');
        } catch (error) {
            // Keep the popup usable when storage is blocked.
        }
    }

    function removePopup() {
        if (root.parentNode) root.parentNode.removeChild(root);
    }

    if (hasShownInSession()) {
        removePopup();
        return;
    }

    const delay = Math.max(2000, Math.min(60000, Number(root.getAttribute('data-delay')) || 2500));
    const duration = Math.max(1000, Number(root.getAttribute('data-duration')) || 7000);
    let showTimer = null;
    let ticker = null;
    let remaining = duration;
    let lastTick = 0;
    let visible = false;
    let hovered = false;
    let pageHidden = document.hidden;
    let closed = false;

    function stopTicker() {
        if (ticker !== null) {
            window.clearInterval(ticker);
            ticker = null;
        }
    }

    // Account for elapsed time only while the popup is actually allowed to run.
    function tick() {
        if (!visible || closed) return;
        const now = performance.now();
        if (!hovered && !pageHidden) {
            remaining = Math.max(0, remaining - Math.max(0, now - lastTick));
        }
        lastTick = now;
        if (remaining <= 0 && !hovered && !pageHidden) close();
    }

    function syncTicker() {
        stopTicker();
        if (!visible || closed || hovered || pageHidden) return;
        lastTick = performance.now();
        ticker = window.setInterval(tick, 100);
    }

    function pauseForHover() {
        if (!visible || closed || hovered) return;
        // Flush the elapsed time before changing the paused state.
        tick();
        hovered = true;
        stopTicker();
    }

    function resumeFromHover() {
        if (!visible || closed || !hovered) return;
        hovered = false;
        lastTick = performance.now();
        syncTicker();
    }

    function show() {
        showTimer = null;
        if (closed) return;
        if (hasShownInSession()) {
            closed = true;
            stopTicker();
            removePopup();
            return;
        }
        if (document.hidden) {
            pageHidden = true;
            showTimer = window.setTimeout(show, 500);
            return;
        }
        pageHidden = false;
        visible = true;
        shownThisPage = true;
        markShownInSession();
        remaining = duration;
        root.hidden = false;
        // If the pointer is already over the card when it appears, keep it paused.
        hovered = card.matches(':hover');
        window.requestAnimationFrame(function () {
            if (!closed && visible) root.classList.add('is-visible');
        });
        syncTicker();
    }

    function close() {
        if (closed) return;
        closed = true;
        visible = false;
        if (showTimer !== null) {
            window.clearTimeout(showTimer);
            showTimer = null;
        }
        stopTicker();
        root.classList.remove('is-visible');
        root.hidden = true;
        // Keep the session flag: closing must not make the popup reappear.
        removePopup();
    }

    root.querySelectorAll('[data-popup-close]').forEach(function (button) {
        button.addEventListener('click', close);
    });
    const exploreLink = root.querySelector('[data-popup-explore]');
    if (exploreLink) {
        let linkPointer = null;
        let suppressLinkClick = false;
        const resetLinkClick = function () {
            window.setTimeout(function () { suppressLinkClick = false; }, 300);
        };
        exploreLink.addEventListener('dragstart', function (event) {
            event.preventDefault();
            suppressLinkClick = true;
            resetLinkClick();
        });
        exploreLink.addEventListener('pointerdown', function (event) {
            if (event.button !== undefined && event.button !== 0) return;
            linkPointer = { id: event.pointerId, x: event.clientX, y: event.clientY };
        });
        exploreLink.addEventListener('pointermove', function (event) {
            if (!linkPointer || event.pointerId !== linkPointer.id) return;
            if (Math.hypot(event.clientX - linkPointer.x, event.clientY - linkPointer.y) > 8) {
                suppressLinkClick = true;
            }
        });
        exploreLink.addEventListener('pointerup', function (event) {
            if (!linkPointer || event.pointerId !== linkPointer.id) return;
            const distance = Math.hypot(event.clientX - linkPointer.x, event.clientY - linkPointer.y);
            if (distance > 8) suppressLinkClick = true;
            linkPointer = null;
            if (suppressLinkClick) resetLinkClick();
        });
        exploreLink.addEventListener('pointercancel', function () { linkPointer = null; });
        exploreLink.addEventListener('click', function (event) {
            if (!suppressLinkClick) return;
            event.preventDefault();
            event.stopPropagation();
            suppressLinkClick = false;
        });
        if (!exploreLink.getAttribute('data-popup-url')) {
            exploreLink.addEventListener('click', function (event) {
                event.preventDefault();
            });
        }
    }

    card.addEventListener('mouseenter', pauseForHover);
    card.addEventListener('mouseleave', resumeFromHover);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && visible) close();
    });
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            // Flush time up to the hidden event, then remain paused while hidden.
            if (visible && !closed && !hovered) tick();
            pageHidden = true;
            stopTicker();
        } else {
            pageHidden = false;
            lastTick = performance.now();
            syncTicker();
        }
    });
    window.addEventListener('pagehide', function () {
        if (showTimer !== null) {
            window.clearTimeout(showTimer);
            showTimer = null;
        }
        stopTicker();
    });
    window.addEventListener('pageshow', function () {
        if (closed) return;
        pageHidden = document.hidden;
        if (!visible && showTimer === null) {
            showTimer = window.setTimeout(show, delay);
            return;
        }
        lastTick = performance.now();
        syncTicker();
    });

    showTimer = window.setTimeout(show, delay);
})();
