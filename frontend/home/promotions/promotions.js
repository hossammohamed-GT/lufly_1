(function () {
    'use strict';

    const root = document.querySelector('[data-home-promotions]');
    if (!root) return;

    const deck = root.querySelector('[data-hp-deck]');
    const arena = root.querySelector('[data-hp-deck-arena]');
    const cards = Array.prototype.slice.call(root.querySelectorAll('[data-hp-card]'));
    const dots = Array.prototype.slice.call(root.querySelectorAll('[data-hp-dot]'));
    const previous = root.querySelector('[data-hp-prev]');
    const next = root.querySelector('[data-hp-next]');
    if (!deck || !arena || cards.length === 0) return;

    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const slots = [
        { x: 20, y: 4, z: 0, rz: 0.8, ry: -3.2, s: 1, brightness: 1, opacity: 1 },
        { x: 4, y: -4, z: -44, rz: -1.6, ry: -4.4, s: 0.972, brightness: 0.94, opacity: 1 },
        { x: -12, y: -12, z: -88, rz: -4, ry: -5.6, s: 0.944, brightness: 0.88, opacity: 1 },
        { x: -28, y: -20, z: -132, rz: -6.4, ry: -6.8, s: 0.916, brightness: 0.8, opacity: 0.98 },
        { x: -44, y: -28, z: -176, rz: -8.8, ry: -8, s: 0.888, brightness: 0.72, opacity: 0.94 },
        { x: -60, y: -36, z: -220, rz: -11.2, ry: -9.2, s: 0.86, brightness: 0.64, opacity: 0.86 }
    ];
    const dwellDuration = 4200;
    const order = cards.map(function (_, index) { return index; });
    let sectionActive = false;
    let hovering = false;
    let focusWithin = false;
    let dragging = null;
    let animating = false;
    let dwellElapsed = 0;
    let lastTick = performance.now();
    let rafId = null;
    let hoverX = 0;
    let hoverY = 0;
    let currentHoverX = 0;
    let currentHoverY = 0;

    function clearAnimationFrame() {
        if (rafId !== null) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
    }

    function isSectionInView() {
        if (!sectionActive || document.hidden) return false;
        const rect = root.getBoundingClientRect();
        const width = window.innerWidth || document.documentElement.clientWidth;
        const height = window.innerHeight || document.documentElement.clientHeight;
        return rect.width > 0 && rect.height > 0 && rect.bottom > 0 && rect.top < height && rect.right > 0 && rect.left < width;
    }

    function activeIndex() {
        return order[0];
    }

    function updateDots() {
        dots.forEach(function (dot, index) {
            const current = index === activeIndex();
            dot.classList.toggle('is-active', current);
            dot.setAttribute('aria-current', current ? 'true' : 'false');
            const fill = dot.querySelector('span');
            if (fill && !current) fill.style.width = '0%';
        });
    }

    function slotTransform(slot, depth) {
        const x = slot.x + currentHoverX * 16 * depth;
        const y = slot.y + currentHoverY * 11 * depth;
        const rz = slot.rz + currentHoverX * 2.4 * depth;
        const ry = slot.ry + currentHoverX * 14 * depth;
        const rx = -currentHoverY * 11 * depth;
        return 'translate3d(' + x.toFixed(2) + 'px, ' + y.toFixed(2) + 'px, ' + slot.z + 'px) rotateX(' + rx.toFixed(2) + 'deg) rotateY(' + ry.toFixed(2) + 'deg) rotateZ(' + rz.toFixed(2) + 'deg) scale(' + slot.s + ')';
    }

    function applySlot(card, slotIndex, instant) {
        const slot = slots[Math.min(slotIndex, slots.length - 1)];
        const depth = Math.max(0.24, 1 - slotIndex * 0.14);
        card.dataset.slot = String(slotIndex);
        card.style.zIndex = String(20 - Math.min(slotIndex, 19));
        if (instant || reducedMotion) card.classList.add('no-transition');
        card.style.transform = slotTransform(slot, depth);
        card.style.filter = 'drop-shadow(0 26px 42px rgba(23, 32, 31, ' + (0.18 + slotIndex * 0.025) + ')) brightness(' + slot.brightness + ')';
        card.style.opacity = String(slotIndex < slots.length ? slot.opacity : 0);
        const visible = slotIndex < slots.length;
        card.classList.toggle('is-active', slotIndex === 0);
        card.setAttribute('aria-hidden', visible ? 'false' : 'true');
        card.inert = !visible;
        if (instant || reducedMotion) {
            void card.offsetWidth;
            card.classList.remove('no-transition');
        }
    }

    function layoutDeck(instant) {
        order.forEach(function (cardIndex, slotIndex) {
            const card = cards[cardIndex];
            if (card) applySlot(card, slotIndex, instant);
        });
        updateDots();
    }

    function easeInOutSine(value) {
        return -(Math.cos(Math.PI * value) - 1) / 2;
    }

    function animateCard(card, start, end, direction, duration, onDone) {
        if (reducedMotion) {
            applySlot(card, Number(end.slot), true);
            onDone();
            return;
        }
        animating = true;
        card.classList.add('no-transition');
        const startTime = performance.now();
        const swing = direction * Math.max(110, deck.offsetWidth * 0.48);
        function frame(now) {
            const raw = Math.min(1, (now - startTime) / duration);
            const eased = easeInOutSine(raw);
            const arc = Math.sin(Math.PI * eased);
            const x = start.x + (end.x - start.x) * eased + swing * arc;
            const y = start.y + (end.y - start.y) * eased - 24 * arc;
            const z = start.z + (end.z - start.z) * eased;
            const rz = start.rz + (end.rz - start.rz) * eased + direction * 7 * arc;
            const ry = start.ry + (end.ry - start.ry) * eased - direction * 14 * arc;
            const scale = start.s + (end.s - start.s) * eased;
            card.style.transform = 'translate3d(' + x.toFixed(2) + 'px, ' + y.toFixed(2) + 'px, ' + z.toFixed(2) + 'px) rotateY(' + ry.toFixed(2) + 'deg) rotateZ(' + rz.toFixed(2) + 'deg) scale(' + scale.toFixed(4) + ')';
            card.style.opacity = String(start.opacity + (end.opacity - start.opacity) * eased);
            if (raw < 1) requestAnimationFrame(frame);
            else {
                card.classList.remove('no-transition');
                animating = false;
                onDone();
            }
        }
        requestAnimationFrame(frame);
    }

    function poseFor(card) {
        const slotIndex = Math.max(0, Math.min(slots.length - 1, Number(card.dataset.slot) || 0));
        return Object.assign({ slot: slotIndex }, slots[slotIndex]);
    }

    function finishMove() {
        animating = false;
        layoutDeck(false);
        dwellElapsed = 0;
    }

    function move(direction) {
        if (!isSectionInView() || animating || order.length < 2) return;
        animating = true;
        dwellElapsed = 0;
        const movedIndex = direction > 0 ? order.shift() : order.pop();
        if (direction > 0) order.push(movedIndex);
        else order.unshift(movedIndex);
        const movedCard = cards[movedIndex];
        const oldPose = poseFor(movedCard);
        const newSlot = direction > 0 ? order.length - 1 : 0;
        const end = Object.assign({ slot: newSlot }, slots[Math.min(newSlot, slots.length - 1)]);
        order.forEach(function (cardIndex, slotIndex) {
            if (cardIndex !== movedIndex) applySlot(cards[cardIndex], slotIndex, false);
        });
        updateDots();
        animateCard(movedCard, oldPose, end, direction, 720, function () {
            applySlot(movedCard, newSlot, true);
            finishMove();
        });
    }

    function bringToFront(target) {
        if (!isSectionInView() || animating || target === activeIndex()) return;
        const oldSlot = order.indexOf(target);
        if (oldSlot < 0) return;
        const card = cards[target];
        const oldPose = poseFor(card);
        order.splice(oldSlot, 1);
        order.unshift(target);
        animating = true;
        dwellElapsed = 0;
        order.forEach(function (cardIndex, slotIndex) {
            if (cardIndex !== target) applySlot(cards[cardIndex], slotIndex, false);
        });
        updateDots();
        animateCard(card, oldPose, Object.assign({ slot: 0 }, slots[0]), -1, 680, function () {
            applySlot(card, 0, true);
            finishMove();
        });
    }

    function canAutoPlay() {
        return isSectionInView() && !reducedMotion && !hovering && !focusWithin && !dragging && !animating && order.length > 1;
    }

    function tick(now) {
        const delta = Math.min(100, now - lastTick);
        lastTick = now;
        const targetX = hovering ? hoverX : 0;
        const targetY = hovering ? hoverY : 0;
        currentHoverX += (targetX - currentHoverX) * Math.min(1, delta / 120);
        currentHoverY += (targetY - currentHoverY) * Math.min(1, delta / 120);
        if (!animating && !dragging && (Math.abs(targetX - currentHoverX) > 0.002 || Math.abs(targetY - currentHoverY) > 0.002)) {
            order.forEach(function (cardIndex, slotIndex) {
                const card = cards[cardIndex];
                if (!card) return;
                card.style.transition = 'none';
                card.style.transform = slotTransform(slots[Math.min(slotIndex, slots.length - 1)], Math.max(0.24, 1 - slotIndex * 0.14));
            });
        } else if (!animating && !dragging) {
            order.forEach(function (cardIndex) {
                const card = cards[cardIndex];
                if (card && card.style.transition === 'none') card.style.transition = '';
            });
        }
        if (canAutoPlay()) {
            dwellElapsed += delta;
            const fill = dots[activeIndex()] && dots[activeIndex()].querySelector('span');
            if (fill) fill.style.width = Math.min(100, dwellElapsed / dwellDuration * 100) + '%';
            if (dwellElapsed >= dwellDuration) move(1);
        }
        rafId = requestAnimationFrame(tick);
    }

    function startLoop() {
        clearAnimationFrame();
        lastTick = performance.now();
        rafId = requestAnimationFrame(tick);
    }

    function stopLoop() {
        clearAnimationFrame();
    }

    cards.forEach(function (card, index) {
        let pointerId = null;
        let startX = 0;
        let startY = 0;
        let dx = 0;
        let dy = 0;
        let startedAt = 0;
        let originSlot = 0;
        let suppressClick = false;

        card.addEventListener('click', function (event) {
            if (!suppressClick) return;
            event.preventDefault();
            event.stopPropagation();
            suppressClick = false;
        });
        card.addEventListener('pointerdown', function (event) {
            if (animating || !isSectionInView()) return;
            if (event.button !== undefined && event.button !== 0) return;
            pointerId = event.pointerId;
            startX = event.clientX;
            startY = event.clientY;
            dx = 0;
            dy = 0;
            startedAt = performance.now();
            originSlot = Number(card.dataset.slot) || 0;
            dragging = card;
            card.classList.add('is-dragging');
            card.style.zIndex = '40';
            try { card.setPointerCapture(pointerId); } catch (error) {}
        });
        card.addEventListener('pointermove', function (event) {
            if (dragging !== card || event.pointerId !== pointerId) return;
            dx = event.clientX - startX;
            dy = event.clientY - startY;
            const base = slots[Math.min(originSlot, slots.length - 1)];
            const rz = base.rz + Math.max(-12, Math.min(12, dx * 0.04));
            const ry = base.ry + Math.max(-16, Math.min(16, -dx * 0.045));
            card.style.transform = 'translate3d(' + (base.x + dx).toFixed(1) + 'px, ' + (base.y + dy).toFixed(1) + 'px, 64px) rotateY(' + ry.toFixed(2) + 'deg) rotateZ(' + rz.toFixed(2) + 'deg) scale(1.03)';
            card.style.filter = 'drop-shadow(0 34px 48px rgba(23, 32, 31, .3)) brightness(1.03)';
        });
        function finishDrag(event) {
            if (dragging !== card || event.pointerId !== pointerId) return;
            try { card.releasePointerCapture(pointerId); } catch (error) {}
            card.classList.remove('is-dragging');
            dragging = null;
            pointerId = null;
            const elapsed = Math.max(1, performance.now() - startedAt);
            const distance = Math.hypot(dx, dy);
            const velocity = distance / elapsed;
            if (distance > 8) {
                suppressClick = true;
                window.setTimeout(function () { suppressClick = false; }, 300);
            }
            if (originSlot !== 0) {
                bringToFront(index);
                return;
            }
            if (Math.abs(dx) > 82 || distance > 120 || (distance > 34 && velocity > 0.42)) move(dx >= 0 ? -1 : 1);
            else applySlot(card, 0, false);
        }
        card.addEventListener('pointerup', finishDrag);
        card.addEventListener('pointercancel', finishDrag);
    });

    dots.forEach(function (dot) {
        dot.addEventListener('click', function () {
            if (!isSectionInView()) return;
            bringToFront(Number(dot.getAttribute('data-index')) || 0);
        });
    });
    if (previous) previous.addEventListener('click', function () { move(-1); });
    if (next) next.addEventListener('click', function () { move(1); });

    arena.addEventListener('pointermove', function (event) {
        if (!isSectionInView()) return;
        const rect = arena.getBoundingClientRect();
        hoverX = Math.max(-1, Math.min(1, ((event.clientX - rect.left) / rect.width - 0.5) * 2));
        hoverY = Math.max(-1, Math.min(1, ((event.clientY - rect.top) / rect.height - 0.5) * 2));
        const card = cards[activeIndex()];
        if (card) {
            const cardRect = card.getBoundingClientRect();
            card.style.setProperty('--glare-x', Math.max(0, Math.min(100, (event.clientX - cardRect.left) / Math.max(1, cardRect.width) * 100)) + '%');
            card.style.setProperty('--glare-y', Math.max(0, Math.min(100, (event.clientY - cardRect.top) / Math.max(1, cardRect.height) * 100)) + '%');
        }
    });
    arena.addEventListener('pointerleave', function () { hoverX = 0; hoverY = 0; });
    root.addEventListener('pointerenter', function (event) {
        if (event.pointerType && event.pointerType !== 'mouse') return;
        hovering = true;
        dwellElapsed = 0;
    });
    root.addEventListener('pointerleave', function (event) {
        if (event.pointerType && event.pointerType !== 'mouse') return;
        hovering = false;
        hoverX = 0;
        hoverY = 0;
        lastTick = performance.now();
    });
    root.addEventListener('focusin', function () { focusWithin = true; dwellElapsed = 0; });
    root.addEventListener('focusout', function () {
        if (root.contains(document.activeElement)) return;
        focusWithin = false;
        lastTick = performance.now();
    });
    root.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowRight') { event.preventDefault(); move(1); }
        if (event.key === 'ArrowLeft') { event.preventDefault(); move(-1); }
    });
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) stopLoop(); else { lastTick = performance.now(); startLoop(); }
    });
    window.addEventListener('pagehide', function () { sectionActive = false; root.setAttribute('data-section-active', 'false'); stopLoop(); });
    window.addEventListener('pageshow', function () { if (sectionActive) startLoop(); });
    window.addEventListener('resize', function () { layoutDeck(true); }, { passive: true });

    layoutDeck(true);
    startLoop();
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                sectionActive = entry.isIntersecting && entry.intersectionRatio >= 0.15;
                root.setAttribute('data-section-active', sectionActive ? 'true' : 'false');
                root.classList.toggle('is-active', sectionActive);
                if (sectionActive) { lastTick = performance.now(); startLoop(); }
            });
        }, { threshold: [0, 0.15, 0.35, 0.6] });
        observer.observe(root);
    } else {
        sectionActive = true;
        root.setAttribute('data-section-active', 'true');
        startLoop();
    }
})();
