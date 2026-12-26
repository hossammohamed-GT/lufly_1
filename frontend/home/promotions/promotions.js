(function () {
    'use strict';

    const root = document.querySelector('[data-home-promotions]');
    if (!root) return;

    const deck = root.querySelector('[data-hp-deck]');
    const cards = Array.prototype.slice.call(root.querySelectorAll('[data-hp-card]'));
    const dots = Array.prototype.slice.call(root.querySelectorAll('[data-hp-dot]'));
    const previous = root.querySelector('[data-hp-prev]');
    const next = root.querySelector('[data-hp-next]');
    const autoplayButton = root.querySelector('[data-hp-autoplay]');
    const autoplayLabel = root.querySelector('[data-hp-autoplay-label]');
    const detailNumber = root.querySelector('[data-hp-detail-number]');
    const detailEyebrow = root.querySelector('[data-hp-detail-eyebrow]');
    const detailTitle = root.querySelector('[data-hp-detail-title]');
    const detailDescription = root.querySelector('[data-hp-detail-description]');
    const detailLink = root.querySelector('[data-hp-detail-link]');
    if (!deck || cards.length === 0) return;

    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const audioSource = root.getAttribute('data-flip-audio') || '';
    let active = 0;
    let sectionActive = false;
    let hovering = false;
    let focusWithin = false;
    let autoplayEnabled = !reducedMotion;
    let autoplayTimer = null;
    let flipTimer = null;
    let audioPool = [];
    let unlockAudioElement = null;
    let audioCursor = 0;

    function clearTimers() {
        if (autoplayTimer !== null) {
            window.clearTimeout(autoplayTimer);
            autoplayTimer = null;
        }
        if (flipTimer !== null) {
            window.clearTimeout(flipTimer);
            flipTimer = null;
        }
    }

    function pauseAudio() {
        audioPool.forEach(function (audio) {
            try {
                audio.pause();
                audio.currentTime = 0;
            } catch (error) {
                // A browser can reject currentTime before metadata is loaded.
            }
        });
        if (unlockAudioElement) {
            try {
                unlockAudioElement.pause();
                unlockAudioElement.currentTime = 0;
            } catch (error) {
                // The unlock element may not have metadata yet.
            }
        }
    }

    function resetFlips() {
        cards.forEach(function (card) {
            card.classList.remove('is-flipped');
        });
    }

    function ensureAudioPool() {
        if (audioPool.length > 0 || !audioSource || typeof window.Audio !== 'function') {
            return audioPool;
        }
        // Lazy construction is intentional: no audio is loaded while above the section.
        audioPool = [0, 1, 2].map(function () {
            const audio = new window.Audio(audioSource);
            audio.preload = 'auto';
            audio.volume = 1;
            return audio;
        });
        return audioPool;
    }

    function playFlipSound() {
        // This guard is the main protection against sound above/outside the section.
        // Reduced motion disables autoplay, but an explicit flip can still have sound.
        if (!isSectionInView()) return;
        const pool = ensureAudioPool();
        if (pool.length === 0) return;
        const audio = pool[audioCursor % pool.length];
        audioCursor += 1;
        try {
            audio.muted = false;
            audio.currentTime = 0;
            const promise = audio.play();
            if (promise && typeof promise.then === 'function') {
                // A delayed play promise must not restart audio after leaving the section.
                promise.then(function () {
                    if (!isSectionInView()) audio.pause();
                }).catch(function () {
                    // Auto-play can be rejected until the visitor interacts with this section.
                });
            }
        } catch (error) {
            // Sound is optional; flipping and navigation still work.
        }
    }

    function unlockAudio() {
        if (!isSectionInView() || reducedMotion || !audioSource || typeof window.Audio !== 'function') return;
        // Use a separate silent element so unlocking cannot pause a flip sound
        // that starts from the same pointer/keyboard interaction.
        if (!unlockAudioElement) {
            unlockAudioElement = new window.Audio(audioSource);
            unlockAudioElement.preload = 'auto';
        }
        try {
            unlockAudioElement.muted = true;
            const promise = unlockAudioElement.play();
            if (promise && typeof promise.then === 'function') {
                promise.then(function () {
                    unlockAudioElement.pause();
                    unlockAudioElement.currentTime = 0;
                }).catch(function () {});
            } else {
                unlockAudioElement.pause();
                unlockAudioElement.currentTime = 0;
            }
        } catch (error) {
            // A later explicit flip can still request audio directly.
        }
    }

    function isSectionInView() {
        if (!sectionActive || document.hidden) return false;
        const rect = root.getBoundingClientRect();
        const viewportWidth = window.innerWidth || document.documentElement.clientWidth;
        const viewportHeight = window.innerHeight || document.documentElement.clientHeight;
        return rect.width > 0 && rect.height > 0 && rect.bottom > 0 && rect.top < viewportHeight
            && rect.right > 0 && rect.left < viewportWidth;
    }

    function canAutoPlay() {
        return isSectionInView() && autoplayEnabled && !hovering && !focusWithin && cards.length > 1;
    }

    function scheduleAutoplay() {
        clearTimers();
        if (!canAutoPlay()) return;
        autoplayTimer = window.setTimeout(autoFlip, 4200);
    }

    function autoFlip() {
        autoplayTimer = null;
        if (!canAutoPlay()) return;
        const card = cards[active];
        card.classList.add('is-flipped');
        playFlipSound();
        flipTimer = window.setTimeout(function () {
            flipTimer = null;
            if (!isSectionInView()) {
                stopSection();
                return;
            }
            card.classList.remove('is-flipped');
            setActive((active + 1) % cards.length);
            scheduleAutoplay();
        }, reducedMotion ? 0 : 900);
    }

    function updateDetail() {
        const card = cards[active];
        if (!card) return;
        const title = card.getAttribute('data-title') || '';
        const description = card.getAttribute('data-description') || '';
        const eyebrow = card.getAttribute('data-eyebrow') || '';
        const cta = card.getAttribute('data-cta') || '';
        const url = card.getAttribute('data-url') || '';
        if (detailNumber) {
            detailNumber.textContent = String(active + 1).padStart(2, '0') + ' / ' + String(cards.length).padStart(2, '0');
        }
        if (detailEyebrow) detailEyebrow.textContent = eyebrow;
        if (detailTitle) detailTitle.textContent = title;
        if (detailDescription) detailDescription.textContent = description;
        if (detailLink) {
            detailLink.hidden = url === '';
            if (url === '') {
                detailLink.removeAttribute('href');
            } else {
                detailLink.setAttribute('href', url);
                detailLink.textContent = cta + ' →';
            }
        }
    }

    function layoutDeck() {
        const narrow = window.innerWidth < 700;
        const spacing = narrow ? 24 : 48;
        cards.forEach(function (card, index) {
            const offset = index - active;
            const distance = Math.abs(offset);
            const visible = distance <= 3;
            card.style.setProperty('--hp-x', (offset * spacing) + 'px');
            card.style.setProperty('--hp-r', (offset * -3.2) + 'deg');
            card.style.setProperty('--hp-s', String(Math.max(0.82, 1 - distance * 0.055)));
            card.style.setProperty('--hp-o', visible ? String(Math.max(0.18, 1 - distance * 0.22)) : '0');
            card.style.setProperty('--hp-z', String(100 - distance));
            card.classList.toggle('is-active', index === active);
            card.setAttribute('aria-hidden', visible ? 'false' : 'true');
            // Keep off-deck controls out of the keyboard tab order.
            card.inert = distance > 2;
        });
        dots.forEach(function (dot, index) {
            const current = index === active;
            dot.classList.toggle('is-active', current);
            dot.setAttribute('aria-current', current ? 'true' : 'false');
        });
    }

    function setActive(index) {
        clearTimers();
        resetFlips();
        active = (index + cards.length) % cards.length;
        updateDetail();
        layoutDeck();
        scheduleAutoplay();
    }

    function move(direction) {
        if (!isSectionInView()) return;
        setActive(active + direction);
    }

    function stopSection() {
        sectionActive = false;
        root.setAttribute('data-section-active', 'false');
        root.classList.remove('is-active');
        clearTimers();
        resetFlips();
        pauseAudio();
    }

    function startSection() {
        if (sectionActive) {
            scheduleAutoplay();
            return;
        }
        sectionActive = true;
        root.setAttribute('data-section-active', 'true');
        root.classList.add('is-active');
        layoutDeck();
        scheduleAutoplay();
    }

    cards.forEach(function (card) {
        const flip = card.querySelector('[data-hp-flip]');
        if (!flip) return;
        flip.addEventListener('click', function () {
            // A click outside the visible section must never flip or make sound.
            if (!isSectionInView()) return;
            clearTimers();
            const index = Number(card.getAttribute('data-index'));
            if (index !== active) setActive(index);
            const willFlip = !card.classList.contains('is-flipped');
            card.classList.toggle('is-flipped', willFlip);
            if (willFlip) playFlipSound();
            scheduleAutoplay();
        });
    });

    dots.forEach(function (dot) {
        dot.addEventListener('click', function () {
            if (!isSectionInView()) return;
            setActive(Number(dot.getAttribute('data-index')) || 0);
        });
    });
    if (previous) previous.addEventListener('click', function () { move(-1); });
    if (next) next.addEventListener('click', function () { move(1); });

    function updateAutoplayButton() {
        if (!autoplayButton) return;
        autoplayButton.setAttribute('aria-pressed', autoplayEnabled ? 'true' : 'false');
        if (autoplayLabel) {
            // The label describes the action: pause while playing, play while paused.
            autoplayLabel.textContent = autoplayEnabled
                ? (autoplayButton.getAttribute('data-pause-label') || 'Pause auto-play')
                : (autoplayButton.getAttribute('data-autoplay-label') || 'Auto-play');
        }
    }

    if (autoplayButton) {
        updateAutoplayButton();
        autoplayButton.addEventListener('click', function () {
            autoplayEnabled = !autoplayEnabled;
            updateAutoplayButton();
            if (autoplayEnabled) scheduleAutoplay(); else clearTimers();
        });
    }

    root.addEventListener('pointerenter', function (event) {
        if (event.pointerType && event.pointerType !== 'mouse') return;
        hovering = true;
        clearTimers();
        pauseAudio();
    });
    root.addEventListener('pointerleave', function (event) {
        if (event.pointerType && event.pointerType !== 'mouse') return;
        hovering = false;
        scheduleAutoplay();
    });
    root.addEventListener('focusin', function () {
        focusWithin = true;
        clearTimers();
        pauseAudio();
    });
    root.addEventListener('focusout', function () {
        if (root.contains(document.activeElement)) return;
        focusWithin = false;
        scheduleAutoplay();
    });
    // Audio unlock listeners are scoped to this section, never window/global.
    root.addEventListener('pointerdown', unlockAudio, { passive: true });
    root.addEventListener('touchstart', unlockAudio, { passive: true });
    root.addEventListener('keydown', unlockAudio);

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            clearTimers();
            pauseAudio();
        } else {
            scheduleAutoplay();
        }
    });
    window.addEventListener('pagehide', stopSection);
    window.addEventListener('resize', layoutDeck, { passive: true });

    deck.classList.add('is-enhanced');
    updateDetail();
    layoutDeck();

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting && entry.intersectionRatio >= 0.15) startSection();
                else stopSection();
            });
        }, { threshold: [0, 0.15, 0.35, 0.6] });
        observer.observe(root);
    } else {
        const checkPosition = function () {
            const rect = root.getBoundingClientRect();
            const visible = rect.bottom > 0 && rect.top < (window.innerHeight || document.documentElement.clientHeight);
            if (visible) startSection(); else stopSection();
        };
        window.addEventListener('scroll', checkPosition, { passive: true });
        checkPosition();
    }
})();
