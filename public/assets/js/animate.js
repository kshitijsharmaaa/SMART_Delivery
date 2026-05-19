/* ═══════════════════════════════════════════════════════════════
   Smart Goods — Animation Engine
   ═══════════════════════════════════════════════════════════════ */

(function () {
    'use strict';

    /* ── 1. Page transition overlay ─────────────────────────────── */
    const overlay = document.createElement('div');
    overlay.id = 'page-transition';
    document.body.appendChild(overlay);

    // Fade out on page load
    window.addEventListener('pageshow', () => {
        overlay.classList.remove('active');
    });

    // Fade in before navigating away (skip new-tab / download links)
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (!link) return;
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript') ||
            link.target === '_blank' || e.ctrlKey || e.metaKey || e.shiftKey) return;
        // Skip form-action links (buttons styled as links)
        if (link.closest('form')) return;
        e.preventDefault();
        overlay.classList.add('active');
        setTimeout(() => { window.location.href = href; }, 220);
    });

    /* ── 2. Scroll-reveal with IntersectionObserver ──────────────── */
    const revealSelectors = '.reveal, .reveal-left, .reveal-scale';

    function initReveal() {
        const els = document.querySelectorAll(revealSelectors);
        if (!els.length) return;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        els.forEach(el => observer.observe(el));
    }

    /* ── 3. Auto-add reveal classes to common elements ───────────── */
    function autoReveal() {
        // Stats / metric cards — staggered scale
        document.querySelectorAll('.stats-grid .metric-card, .stats-grid a.metric-card').forEach((el, i) => {
            el.classList.add('reveal-scale');
            el.setAttribute('data-delay', String((i % 8) + 1));
        });

        // Product cards — staggered fade up
        document.querySelectorAll('.product-grid .product-card').forEach((el, i) => {
            el.classList.add('reveal-scale');
            el.setAttribute('data-delay', String((i % 8) + 1));
        });

        // Category cards — staggered fade up
        document.querySelectorAll('.category-grid .category-card').forEach((el, i) => {
            el.classList.add('reveal-scale');
            el.setAttribute('data-delay', String((i % 6) + 1));
        });

        // Info cards in grids
        document.querySelectorAll('.grid-section .info-card, .two-up .info-card, .three-up .info-card').forEach((el, i) => {
            el.classList.add('reveal');
            el.setAttribute('data-delay', String((i % 6) + 1));
        });

        // Stack items (order lists, notification lists)
        document.querySelectorAll('.stack-item').forEach((el, i) => {
            el.classList.add('reveal');
            el.setAttribute('data-delay', String(Math.min(i + 1, 6)));
        });

        // Page headers
        document.querySelectorAll('.page-header, .section-head').forEach(el => {
            el.classList.add('reveal');
        });
    }

    /* ── 4. Animated number counter ─────────────────────────────── */
    function animateCounters() {
        const els = document.querySelectorAll('.metric-card strong');
        if (!els.length) return;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const raw = el.textContent.trim();

                // Extract numeric part and suffix (e.g. "₹1,234", "42", "100/100")
                const numMatch = raw.match(/[\d,]+(\.\d+)?/);
                if (!numMatch) return;

                const numStr = numMatch[0].replace(/,/g, '');
                const num = parseFloat(numStr);
                if (isNaN(num) || num === 0) return;

                const prefix = raw.slice(0, raw.indexOf(numMatch[0]));
                const suffix = raw.slice(raw.indexOf(numMatch[0]) + numMatch[0].length);
                const duration = 900;
                const steps = 40;
                const interval = duration / steps;
                let step = 0;

                const timer = setInterval(() => {
                    step++;
                    const progress = step / steps;
                    // Ease out cubic
                    const eased = 1 - Math.pow(1 - progress, 3);
                    const current = Math.round(eased * num);
                    el.textContent = prefix + current.toLocaleString('en-IN') + suffix;
                    if (step >= steps) {
                        clearInterval(timer);
                        el.textContent = raw; // restore original exact text
                    }
                }, interval);

                observer.unobserve(el);
            });
        }, { threshold: 0.5 });

        els.forEach(el => observer.observe(el));
    }

    /* ── 5. Cart badge pop animation ────────────────────────────── */
    function initCartBadgePop() {
        // Watch for cart badge text changes
        const badge = document.querySelector('[data-cart-badge]');
        if (!badge) return;
        let lastVal = badge.textContent;
        const mo = new MutationObserver(() => {
            if (badge.textContent !== lastVal) {
                lastVal = badge.textContent;
                badge.classList.remove('cart-badge-pop');
                // Force reflow
                void badge.offsetWidth;
                badge.classList.add('cart-badge-pop');
            }
        });
        mo.observe(badge, { childList: true, subtree: true, characterData: true });
    }

    /* ── 6. Button ripple effect ─────────────────────────────────── */
    function initRipple() {
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.button');
            if (!btn) return;
            const rect = btn.getBoundingClientRect();
            const ripple = document.createElement('span');
            const size = Math.max(rect.width, rect.height) * 2;
            ripple.style.cssText = `
                position:absolute; border-radius:50%; pointer-events:none;
                width:${size}px; height:${size}px;
                left:${e.clientX - rect.left - size/2}px;
                top:${e.clientY - rect.top - size/2}px;
                background:rgba(255,255,255,0.18);
                transform:scale(0); opacity:1;
                animation:rippleAnim 0.55s ease-out forwards;
            `;
            btn.style.position = 'relative';
            btn.style.overflow = 'hidden';
            btn.appendChild(ripple);
            ripple.addEventListener('animationend', () => ripple.remove());
        });

        // Inject ripple keyframe once
        if (!document.getElementById('ripple-style')) {
            const s = document.createElement('style');
            s.id = 'ripple-style';
            s.textContent = '@keyframes rippleAnim { to { transform:scale(1); opacity:0; } }';
            document.head.appendChild(s);
        }
    }

    /* ── 7. Flash message auto-dismiss ──────────────────────────── */
    function initFlashDismiss() {
        document.querySelectorAll('.flash').forEach(flash => {
            setTimeout(() => {
                flash.style.transition = 'opacity 0.5s ease, transform 0.5s ease, max-height 0.4s ease, padding 0.4s ease, margin 0.4s ease';
                flash.style.opacity = '0';
                flash.style.transform = 'translateY(-8px)';
                flash.style.maxHeight = '0';
                flash.style.padding = '0';
                flash.style.marginBottom = '0';
                setTimeout(() => flash.remove(), 500);
            }, 4000);
        });
    }

    /* ── 8. Smooth table row hover ───────────────────────────────── */
    function initTableHover() {
        document.querySelectorAll('.responsive-table tbody tr').forEach(row => {
            row.style.transition = 'background 0.15s ease';
        });
    }

    /* ── 9. Input label float effect ────────────────────────────── */
    function initInputAnimations() {
        document.querySelectorAll('input, select, textarea').forEach(input => {
            input.addEventListener('focus', () => {
                const label = input.closest('label');
                if (label) {
                    label.querySelector('span')?.style && (label.querySelector('span').style.color = 'var(--accent)');
                }
            });
            input.addEventListener('blur', () => {
                const label = input.closest('label');
                if (label) {
                    label.querySelector('span')?.style && (label.querySelector('span').style.color = '');
                }
            });
        });
    }

    /* ── Init all ────────────────────────────────────────────────── */
    document.addEventListener('DOMContentLoaded', () => {
        autoReveal();
        initReveal();
        animateCounters();
        initCartBadgePop();
        initRipple();
        initFlashDismiss();
        initTableHover();
        initInputAnimations();
    });

})();
