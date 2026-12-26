(function () {
    'use strict';

    const root = document.querySelector('[data-home-promotions]');
    if (!root) return;

    const deck = root.querySelector('[data-hp-deck]');
    const arena = root.querySelector('[data-hp-deck-arena]');
    const cards = Array.prototype.slice.call(root.querySelectorAll('[data-hp-card]'));
    const dots = Array.prototype.slice.call(root.querySelectorAll('[data-hp-dot]'));
    const indexItems = Array.prototype.slice.call(root.querySelectorAll('[data-hp-index]'));
    const previous = root.querySelector('[data-hp-prev]');
    const next = root.querySelector('[data-hp-next]');
    const detail = root.querySelector('.hp-detail');
    const detailNumber = root.querySelector('[data-hp-detail-number]');
    const detailEyebrow = root.querySelector('[data-hp-detail-eyebrow]');
    const detailTitle = root.querySelector('[data-hp-detail-title]');
    const detailDescription = root.querySelector('[data-hp-detail-description]');
    const detailLink = root.querySelector('[data-hp-detail-link]');
    const mobileExplore = root.querySelector('[data-hp-mobile-explore]');
    const lightbox = document.querySelector('[data-hp-lightbox]');
    if (!deck || !arena || cards.length === 0) return;

    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const audioSource = root.getAttribute('data-card-audio') || '';
    const slots = [
        { x: 20, y: 4, z: 0, rz: 0.8, ry: -3.2, s: 1, brightness: 1, opacity: 1 },
        { x: 4, y: -4, z: -44, rz: -1.6, ry: -4.4, s: 0.972, brightness: 0.94, opacity: 1 },
        { x: -12, y: -12, z: -88, rz: -4, ry: -5.6, s: 0.944, brightness: 0.88, opacity: 1 },
        { x: -28, y: -20, z: -132, rz: -6.4, ry: -6.8, s: 0.916, brightness: 0.8, opacity: 0.98 },
        { x: -44, y: -28, z: -176, rz: -8.8, ry: -8, s: 0.888, brightness: 0.72, opacity: 0.94 },
        { x: -60, y: -36, z: -220, rz: -11.2, ry: -9.2, s: 0.86, brightness: 0.64, opacity: 0.86 }
    ];
    const dwellDuration = 4200;
    let order = cards.map(function (_, index) { return index; });
    let sectionActive = false;
    let pageActive = true;
    let hovering = false;
    let dragging = null;
    let dragFinish = null;
    let animating = false;
    let animationFrame = null;
    let animationVersion = 0;
    const autoplayEnabled = !reducedMotion;
    let dwellElapsed = 0;
    let lastTick = performance.now();
    let rafId = null;
    let lastFocus = null;
    let audioPool = [];
    let audioCursor = 0;
    let hoverX = 0;
    let hoverY = 0;
    let currentHoverX = 0;
    let currentHoverY = 0;
    let hoveredCardIndex = null;
    let renderedDetailIndex = null;
    let detailTransition = null;

    function clearAnimationFrame() {
        if (rafId !== null) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
    }

    function cancelCardAnimation() {
        animationVersion += 1;
        if (animationFrame !== null) {
            cancelAnimationFrame(animationFrame);
            animationFrame = null;
        }
        animating = false;
    }

    function isSectionInView() {
        if (!pageActive || !sectionActive || document.hidden || (lightbox && !lightbox.hidden)) return false;
        const rect = root.getBoundingClientRect();
        const width = window.innerWidth || document.documentElement.clientWidth;
        const height = window.innerHeight || document.documentElement.clientHeight;
        return rect.width > 0 && rect.height > 0 && rect.bottom > 0 && rect.top < height && rect.right > 0 && rect.left < width;
    }

    function activeIndex() {
        return order[0];
    }

    function progressWidth() {
        return Math.min(100, dwellElapsed / dwellDuration * 100) + '%';
    }

    function setLinkContent(link, label) {
        if (!link) return;
        link.textContent = '';
        const text = document.createElement('span');
        text.setAttribute('data-hp-link-label', '');
        text.textContent = label || '';
        const icon = document.createElement('i');
        icon.className = 'fa-solid fa-arrow-right';
        icon.setAttribute('aria-hidden', 'true');
        link.appendChild(text);
        link.appendChild(document.createTextNode(' '));
        link.appendChild(icon);
    }

    function updateLink(link, url, label) {
        if (!link) return;
        link.hidden = url === '';
        if (url === '') {
            link.removeAttribute('href');
            return;
        }
        link.setAttribute('href', url);
        setLinkContent(link, label);
    }

    function setCardWave(cardIndex) {
        const next = typeof cardIndex === 'number' && isFinite(cardIndex) ? cardIndex : null;
        if (hoveredCardIndex === next) return;
        hoveredCardIndex = next;
        indexItems.forEach(function (item, index) {
            item.classList.toggle('is-hovered', index === next);
        });
    }

    function transitionDetail(card) {
        if (reducedMotion || !detail || !detailTitle) return;
        if (detailTransition) detailTransition.cancel();
        const sourceRect = card.getBoundingClientRect();
        const targetRect = detailTitle.getBoundingClientRect();
        if (sourceRect.width <= 0 || sourceRect.height <= 0 || targetRect.width <= 0 || targetRect.height <= 0) return;
        if (!document.body) return;

        const overlay = document.createElement('div');
        overlay.className = 'hp-detail-particles';
        overlay.setAttribute('aria-hidden', 'true');
        const animations = [];
        let finished = false;
        let timer = null;
        const finish = function () {
            if (finished) return;
            finished = true;
            if (timer !== null) window.clearTimeout(timer);
            animations.forEach(function (animation) {
                if (animation && typeof animation.cancel === 'function') {
                    try { animation.cancel(); } catch (error) {}
                }
            });
            if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
            detail.classList.remove('is-transitioning');
            if (detailTransition && detailTransition.overlay === overlay) detailTransition = null;
        };

        detail.classList.add('is-transitioning');
        document.body.appendChild(overlay);
        detailTransition = { overlay: overlay, cancel: finish };
        const targetX = targetRect.left + targetRect.width / 2;
        const targetY = targetRect.top + Math.min(targetRect.height / 2, 28);
        for (let index = 0; index < 20; index += 1) {
            const particle = document.createElement('span');
            particle.className = 'hp-detail-particle';
            const startX = sourceRect.left + Math.random() * sourceRect.width;
            const startY = sourceRect.top + Math.random() * sourceRect.height;
            particle.style.left = startX + 'px';
            particle.style.top = startY + 'px';
            overlay.appendChild(particle);
            if (typeof particle.animate !== 'function') {
                finish();
                return;
            }
            const dx = targetX - startX;
            const dy = targetY - startY;
            const scatterX = (Math.random() - .5) * Math.min(180, sourceRect.width * .55);
            const scatterY = (Math.random() - .5) * Math.min(150, sourceRect.height * .45);
            try {
                const animation = particle.animate([
                    { transform: 'translate(0, 0) scale(1)', opacity: 0 },
                    { transform: 'translate(' + (dx * .2 + scatterX) + 'px, ' + (dy * .2 + scatterY) + 'px) scale(1)', opacity: 1, offset: .3 },
                    { transform: 'translate(' + (dx * .68 - scatterX * .25) + 'px, ' + (dy * .68 - scatterY * .25) + 'px) scale(.65)', opacity: 1, offset: .68 },
                    { transform: 'translate(' + dx + 'px, ' + dy + 'px) scale(.12)', opacity: 0 }
                ], {
                    duration: 680 + Math.random() * 260,
                    easing: 'cubic-bezier(.22, .8, .3, 1)',
                    fill: 'forwards'
                });
                if (!animation || typeof animation.cancel !== 'function') {
                    finish();
                    return;
                }
                animations.push(animation);
                animation.onfinish = function () { particle.remove(); };
                animation.oncancel = function () { particle.remove(); };
            } catch (error) {
                finish();
                return;
            }
        }
        timer = window.setTimeout(finish, 1200);
    }

    function updateDetail() {
        const index = activeIndex();
        const card = cards[index];
        if (!card) return;
        const changed = renderedDetailIndex !== null && renderedDetailIndex !== index;
        const number = String(index + 1).padStart(2, '0') + ' / ' + String(cards.length).padStart(2, '0');
        if (detailNumber) detailNumber.textContent = number;
        if (detailEyebrow) detailEyebrow.textContent = card.getAttribute('data-eyebrow') || '';
        if (detailTitle) detailTitle.textContent = card.getAttribute('data-title') || '';
        if (detailDescription) detailDescription.textContent = card.getAttribute('data-description') || '';
        const url = card.getAttribute('data-url') || '';
        const cta = card.getAttribute('data-cta') || '';
        updateLink(detailLink, url, cta);
        updateLink(mobileExplore, url, cta);
        dots.forEach(function (dot, dotIndex) {
            const current = dotIndex === index;
            dot.classList.toggle('is-active', current);
            dot.setAttribute('aria-current', current ? 'true' : 'false');
            const fill = dot.querySelector('span');
            if (fill) fill.style.width = current ? progressWidth() : '0%';
        });
        indexItems.forEach(function (item, itemIndex) {
            const current = itemIndex === index;
            item.classList.toggle('is-active', current);
            const fill = item.querySelector('[data-hp-index-progress] > span');
            if (fill) fill.style.width = current ? progressWidth() : '0%';
        });
        renderedDetailIndex = index;
        if (changed) transitionDetail(card);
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
        updateDetail();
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
        const version = ++animationVersion;
        animating = true;
        card.classList.add('no-transition');
        const startTime = performance.now();
        const swing = direction * Math.max(110, deck.offsetWidth * 0.48);
        function frame(now) {
            if (version !== animationVersion) return;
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
            if (raw < 1) {
                animationFrame = requestAnimationFrame(frame);
            } else {
                animationFrame = null;
                card.classList.remove('no-transition');
                animating = false;
                onDone();
            }
        }
        animationFrame = requestAnimationFrame(frame);
    }

    function poseFor(card) {
        const slotIndex = Math.max(0, Math.min(slots.length - 1, Number(card.dataset.slot) || 0));
        return Object.assign({ slot: slotIndex }, slots[slotIndex]);
    }

    function playCardSound() {
        // Sound is optional and is never started while the section is off screen.
        if (!audioSource || !isSectionInView() || typeof window.Audio !== 'function') return;
        if (audioPool.length === 0) {
            audioPool = [0, 1, 2].map(function () {
                const audio = new window.Audio(audioSource);
                audio.preload = 'auto';
                audio.volume = 0.7;
                return audio;
            });
        }
        const audio = audioPool[audioCursor % audioPool.length];
        audioCursor += 1;
        try {
            audio.currentTime = 0;
            const promise = audio.play();
            if (promise && typeof promise.catch === 'function') promise.catch(function () {});
        } catch (error) {
            // Navigation remains available when browser audio policy rejects playback.
        }
    }

    function finishMove() {
        animating = false;
        dwellElapsed = 0;
        layoutDeck(false);
    }

    function move(direction) {
        if (!isSectionInView() || animating || order.length < 2) return false;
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
        updateDetail();
        playCardSound();
        animateCard(movedCard, oldPose, end, direction, 720, function () {
            applySlot(movedCard, newSlot, true);
            finishMove();
        });
        return true;
    }

    function bringToFront(target) {
        if (!isSectionInView() || animating || target === activeIndex()) return false;
        const oldSlot = order.indexOf(target);
        if (oldSlot < 0) return false;
        const card = cards[target];
        const oldPose = poseFor(card);
        order.splice(oldSlot, 1);
        order.unshift(target);
        animating = true;
        dwellElapsed = 0;
        order.forEach(function (cardIndex, slotIndex) {
            if (cardIndex !== target) applySlot(cards[cardIndex], slotIndex, false);
        });
        updateDetail();
        playCardSound();
        animateCard(card, oldPose, Object.assign({ slot: 0 }, slots[0]), -1, 680, function () {
            applySlot(card, 0, true);
            finishMove();
        });
        return true;
    }

    function setCardHover(value, cardIndex) {
        if (!value && typeof cardIndex === 'number' && hoveredCardIndex !== null && hoveredCardIndex !== cardIndex) return;
        if (value) setCardWave(cardIndex);
        else if (typeof cardIndex !== 'number' || hoveredCardIndex === cardIndex) setCardWave(null);
        if (hovering === value) return;
        hovering = value;
        if (!value) {
            hoverX = 0;
            hoverY = 0;
            lastTick = performance.now();
        }
    }

    function canAutoPlay() {
        return isSectionInView() && autoplayEnabled && !hovering && !dragging && !animating && order.length > 1;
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
            const indexFill = indexItems[activeIndex()] && indexItems[activeIndex()].querySelector('[data-hp-index-progress] > span');
            if (fill) fill.style.width = progressWidth();
            if (indexFill) indexFill.style.width = progressWidth();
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

    function openLightbox(index) {
        if (!lightbox) return;
        const card = cards[index];
        if (!card) return;
        lastFocus = document.activeElement;
        const image = card.querySelector('.hp-card-poster');
        const lightboxImage = lightbox.querySelector('[data-hp-lightbox-image]');
        if (lightboxImage && image) {
            lightboxImage.src = image.currentSrc || image.src;
            lightboxImage.alt = image.alt;
        }
        const setText = function (selector, value) {
            const element = lightbox.querySelector(selector);
            if (element) element.textContent = value || '';
        };
        setText('[data-hp-lightbox-eyebrow]', card.getAttribute('data-eyebrow'));
        setText('[data-hp-lightbox-title]', card.getAttribute('data-title'));
        setText('[data-hp-lightbox-description]', card.getAttribute('data-description'));
        const link = lightbox.querySelector('[data-hp-lightbox-link]');
        const url = card.getAttribute('data-url') || '';
        updateLink(link, url, card.getAttribute('data-cta') || '');
        lightbox.hidden = false;
        document.body.classList.add('hp-modal-open');
        const close = lightbox.querySelector('[data-hp-lightbox-close]');
        if (close) close.focus();
        dwellElapsed = 0;
    }

    function closeLightbox() {
        if (!lightbox || lightbox.hidden) return;
        lightbox.hidden = true;
        document.body.classList.remove('hp-modal-open');
        if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
        lastTick = performance.now();
    }

    cards.forEach(function (card, index) {
        const expand = card.querySelector('[data-hp-expand]');
        if (expand) expand.addEventListener('click', function (event) {
            event.stopPropagation();
            if (!isSectionInView()) return;
            openLightbox(index);
        });
        card.addEventListener('pointerenter', function (event) {
            if (event.pointerType && event.pointerType !== 'mouse') return;
            setCardHover(true, index);
        });
        card.addEventListener('pointerleave', function (event) {
            if (event.pointerType && event.pointerType !== 'mouse') return;
            setCardHover(false, index);
        });
        let pointerId = null;
        let startX = 0;
        let startY = 0;
        let dx = 0;
        let dy = 0;
        let startedAt = 0;
        let originSlot = 0;
        card.addEventListener('pointerdown', function (event) {
            if (event.target.closest('[data-hp-expand]') || animating || dragging || !isSectionInView()) return;
            if (event.button !== undefined && event.button !== 0) return;
            pointerId = event.pointerId;
            startX = event.clientX;
            startY = event.clientY;
            dx = 0;
            dy = 0;
            startedAt = performance.now();
            originSlot = Number(card.dataset.slot) || 0;
            dragging = card;
            dragFinish = finishDrag;
            dwellElapsed = 0;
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
            dragFinish = null;
            try { card.releasePointerCapture(pointerId); } catch (error) {}
            card.classList.remove('is-dragging');
            dragging = null;
            pointerId = null;
            const cancelled = event.type === 'pointercancel' || !isSectionInView();
            if (cancelled) {
                layoutDeck(true);
                dwellElapsed = 0;
                lastTick = performance.now();
                return;
            }
            const elapsed = Math.max(1, performance.now() - startedAt);
            const distance = Math.hypot(dx, dy);
            const velocity = distance / elapsed;
            if (originSlot !== 0) {
                if (!bringToFront(index)) layoutDeck(true);
                return;
            }
            const shouldMove = Math.abs(dx) > 82 || distance > 120 || (distance > 34 && velocity > 0.42);
            if (shouldMove && move(dx >= 0 ? -1 : 1)) return;
            layoutDeck(true);
            lastTick = performance.now();
        }
        card.addEventListener('pointerup', finishDrag);
        card.addEventListener('pointercancel', finishDrag);
    });

    // Pointer capture is preferred, but these window handlers also finish a
    // drag when a browser releases the pointer outside the card.
    window.addEventListener('pointerup', function (event) {
        if (dragFinish) dragFinish(event);
    });
    window.addEventListener('pointercancel', function (event) {
        if (dragFinish) dragFinish(event);
    });

    dots.forEach(function (dot) {
        dot.addEventListener('click', function () {
            if (!isSectionInView()) return;
            bringToFront(Number(dot.getAttribute('data-index')) || 0);
        });
    });
    indexItems.forEach(function (item) {
        item.addEventListener('click', function () {
            if (!isSectionInView()) return;
            bringToFront(Number(item.getAttribute('data-hp-index')) || 0);
        });
    });
    if (previous) previous.addEventListener('click', function () { move(-1); });
    if (next) next.addEventListener('click', function () { move(1); });

    root.addEventListener('pointermove', function (event) {
        if (event.pointerType && event.pointerType !== 'mouse') return;
        const targetCard = event.target && typeof event.target.closest === 'function' ? event.target.closest('[data-hp-card]') : null;
        const targetIndex = targetCard ? Number(targetCard.getAttribute('data-index')) : null;
        setCardHover(Boolean(targetCard), targetIndex);
    });
    root.addEventListener('pointerleave', function (event) {
        if (event.pointerType && event.pointerType !== 'mouse') return;
        setCardHover(false);
    });
    arena.addEventListener('pointermove', function (event) {
        if (!isSectionInView()) return;
        const rect = arena.getBoundingClientRect();
        hoverX = Math.max(-1, Math.min(1, ((event.clientX - rect.left) / rect.width - 0.5) * 2));
        hoverY = Math.max(-1, Math.min(1, ((event.clientY - rect.top) / rect.height - 0.5) * 2));
    });
    arena.addEventListener('pointerleave', function (event) {
        if (event.pointerType && event.pointerType !== 'mouse') return;
        setCardHover(false);
        hoverX = 0;
        hoverY = 0;
    });
    // Focus resets the dwell timer outside card hover without stalling autoplay.
    root.addEventListener('focusin', function () {
        if (!hovering) dwellElapsed = 0;
    });
    root.addEventListener('focusout', function (event) {
        if (event.relatedTarget && root.contains(event.relatedTarget)) return;
        lastTick = performance.now();
    });
    root.addEventListener('keydown', function (event) {
        if (lightbox && !lightbox.hidden) return;
        if (event.key === 'ArrowRight') { event.preventDefault(); move(1); }
        if (event.key === 'ArrowLeft') { event.preventDefault(); move(-1); }
    });
    document.addEventListener('keydown', function (event) {
        if (!lightbox || lightbox.hidden) return;
        if (event.key === 'Escape') { event.preventDefault(); closeLightbox(); }
        if (event.key === 'Tab') {
            const focusable = lightbox.querySelectorAll('button, a[href]');
            if (focusable.length === 0) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });
    lightbox && lightbox.querySelectorAll('[data-hp-lightbox-close]').forEach(function (button) {
        button.addEventListener('click', closeLightbox);
    });
    function resetDeckInteraction() {
        cancelCardAnimation();
        if (detailTransition) detailTransition.cancel();
        dragFinish = null;
        dragging = null;
        cards.forEach(function (card) { card.classList.remove('is-dragging'); });
        hovering = false;
        setCardWave(null);
        hoverX = 0;
        hoverY = 0;
        currentHoverX = 0;
        currentHoverY = 0;
        layoutDeck(true);
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            stopLoop();
            resetDeckInteraction();
        } else if (pageActive) {
            lastTick = performance.now();
            startLoop();
        }
    });
    window.addEventListener('pagehide', function () {
        pageActive = false;
        root.setAttribute('data-page-active', 'false');
        stopLoop();
        closeLightbox();
        resetDeckInteraction();
    });
    window.addEventListener('pageshow', function () {
        pageActive = true;
        root.setAttribute('data-page-active', 'true');
        resetDeckInteraction();
        lastTick = performance.now();
        startLoop();
    });
    window.addEventListener('resize', function () { resetDeckInteraction(); }, { passive: true });

    layoutDeck(true);
    startLoop();
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                sectionActive = entry.isIntersecting && entry.intersectionRatio >= 0.15;
                root.setAttribute('data-section-active', sectionActive ? 'true' : 'false');
                root.classList.toggle('is-active', sectionActive);
                if (sectionActive && pageActive) {
                    lastTick = performance.now();
                    startLoop();
                } else {
                    stopLoop();
                    if (!sectionActive) resetDeckInteraction();
                }
            });
        }, { threshold: [0, 0.15, 0.35, 0.6] });
        observer.observe(root);
    } else {
        sectionActive = pageActive;
        root.setAttribute('data-section-active', sectionActive ? 'true' : 'false');
        if (pageActive) startLoop();
    }
})();
