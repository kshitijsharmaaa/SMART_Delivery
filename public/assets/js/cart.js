/**
 * SmartCart — Blinkit/Zepto-style AJAX cart
 * Zero page reload · quantity stepper · live cart count
 *
 * Usage: add data-cart-btn to any Add-to-Cart wrapper, or call
 *        SmartCart.init() after dynamic content injection.
 */
(function () {
  'use strict';

  /* ── Config ────────────────────────────────────────── */
  const BASE_URL   = 'index.php';
  const SET_PAGE   = 'cart-ajax-set';
  const COUNT_PAGE = 'cart-ajax-count';

  /* ── CSRF token (written into <meta name="csrf-token"> by header.php) ── */
  function getCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
  }

  /* ── Fetch a JSON cart endpoint ────────────────────── */
  async function apiFetch(page, body) {
    const fd = new FormData();
    fd.append('_token', getCsrf());
    for (const [k, v] of Object.entries(body)) fd.append(k, v);

    const res = await fetch(`${BASE_URL}?page=${page}`, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: fd,
    });
    return res.json();
  }

  /* ── Local in-memory cart state: { productId -> qty } ── */
  const state = {};

  /* ── Update cart badge(s) in the nav ──────────────── */
  function updateBadge(totalCount) {
    document.querySelectorAll('[data-cart-badge]').forEach(el => {
      el.textContent = totalCount > 0 ? totalCount : '';
      el.style.display = totalCount > 0 ? '' : 'none';
    });

    // Also update the nav link text if it contains "Cart"
    document.querySelectorAll('a[href*="page=cart"]').forEach(a => {
      const badge = a.querySelector('.cart-count-pill');
      if (!badge) return;
      badge.textContent = totalCount;
      badge.style.display = totalCount > 0 ? 'inline' : 'none';
    });
  }

  /* ── Render a stepper or Add-to-Cart button inside `wrapper` ── */
  function renderControl(wrapper, qty, stock) {
    const pid       = wrapper.dataset.productId;
    const accentBg  = wrapper.dataset.accentColor || 'var(--accent,#d9722e)';
    const greenBg   = wrapper.dataset.greenColor  || '#22c55e';

    if (!pid) return;

    // Decide which colour to use based on wrapper context
    const btnBg = wrapper.dataset.btnColor || accentBg;

    if (qty <= 0) {
      /* ── Show Add to Cart button ─────────────────── */
      wrapper.innerHTML = `
        <button
          class="sc-add-btn"
          data-pid="${pid}"
          style="
            width:100%; padding:0.38rem 0.5rem;
            border:none; border-radius:8px;
            background:${btnBg}; color:#fff;
            font-size:0.82rem; font-weight:700;
            cursor:pointer; transition:opacity .15s, transform .1s;
            display:flex; align-items:center; justify-content:center; gap:0.35rem;
          "
        >
          <span style="font-size:1rem; line-height:1;">+</span> Add to Cart
        </button>`;
    } else {
      /* ── Show [ - ] [ qty ] [ + ] stepper ────────── */
      wrapper.innerHTML = `
        <div style="
          display:flex; align-items:center; justify-content:space-between;
          border-radius:8px; overflow:hidden;
          border:2px solid ${btnBg}; background:#fff;
          width:100%; box-sizing:border-box;
        ">
          <button
            class="sc-dec-btn"
            data-pid="${pid}"
            aria-label="Decrease quantity"
            style="
              flex:0 0 34px; height:34px; border:none;
              background:${btnBg}; color:#fff;
              font-size:1.1rem; font-weight:700;
              cursor:pointer; transition:background .15s;
              display:flex; align-items:center; justify-content:center;
            "
          >−</button>

          <span
            class="sc-qty-display"
            data-pid="${pid}"
            style="
              flex:1; text-align:center;
              font-weight:700; font-size:0.9rem;
              color:${btnBg}; line-height:34px;
              pointer-events:none; user-select:none;
            "
          >${qty}</span>

          <button
            class="sc-inc-btn"
            data-pid="${pid}"
            aria-label="Increase quantity"
            ${qty >= stock ? 'disabled' : ''}
            style="
              flex:0 0 34px; height:34px; border:none;
              background:${btnBg}; color:#fff;
              font-size:1.1rem; font-weight:700;
              cursor:${qty >= stock ? 'not-allowed' : 'pointer'};
              opacity:${qty >= stock ? '.45' : '1'};
              transition:background .15s;
              display:flex; align-items:center; justify-content:center;
            "
          >+</button>
        </div>`;
    }
  }

  /* ── Disable all controls inside a wrapper while request is in-flight ── */
  function setLoading(wrapper, on) {
    wrapper.querySelectorAll('button').forEach(b => {
      b.disabled = on;
      b.style.opacity = on ? '0.55' : '';
    });
  }

  /* ── Ripple / flash animation ──────────────────────── */
  function flash(wrapper) {
    wrapper.style.transition = 'transform .12s';
    wrapper.style.transform  = 'scale(1.06)';
    setTimeout(() => { wrapper.style.transform = ''; }, 130);
  }

  /* ── Core: set quantity for a product via API ────── */
  async function setQty(pid, newQty) {
    // Find all wrappers for this product and set loading state
    const wrappers = document.querySelectorAll(`[data-product-id="${pid}"]`);
    wrappers.forEach(w => setLoading(w, true));

    let data;
    try {
      data = await apiFetch(SET_PAGE, { product_id: pid, quantity: newQty });
    } catch (e) {
      console.error('SmartCart network error', e);
      wrappers.forEach(w => setLoading(w, false));
      return;
    }

    if (!data.ok) {
      if (data.reason === 'auth') {
        // Redirect to login preserving page
        window.location.href = 'index.php?page=login';
        return;
      }
      if (data.reason === 'out_of_stock') {
        showToast('Sorry, this item is out of stock.', 'error');
      }
      wrappers.forEach(w => setLoading(w, false));
      return;
    }

    const finalQty = data.qty;
    const stock    = data.stock;
    state[pid]     = finalQty;

    // Update every wrapper showing this product
    wrappers.forEach(w => {
      renderControl(w, finalQty, stock);
      if (finalQty > 0) flash(w);
    });

    // Update badge
    updateBadge(data.cartCount);

    // Toast on add (not on dec/remove to avoid annoyance)
    if (newQty > (state[pid] ?? 0) || finalQty === 1) {
      showToast('Added to cart 🛒', 'success');
    }
  }

  /* ── Toast notification ────────────────────────────── */
  function showToast(msg, type = 'success') {
    let container = document.getElementById('sc-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'sc-toast-container';
      container.style.cssText = `
        position:fixed; bottom:1.2rem; right:1.2rem;
        z-index:9999; display:flex; flex-direction:column; gap:0.5rem;
        pointer-events:none;
      `;
      document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.style.cssText = `
      background:${type === 'success' ? '#22c55e' : '#ef4444'};
      color:#fff; padding:0.55rem 1.1rem;
      border-radius:10px; font-size:0.88rem; font-weight:600;
      box-shadow:0 4px 20px rgba(0,0,0,.18);
      transform:translateY(10px); opacity:0;
      transition:all .22s cubic-bezier(.34,1.56,.64,1);
      pointer-events:none;
    `;
    toast.textContent = msg;
    container.appendChild(toast);

    // Animate in
    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        toast.style.transform = 'translateY(0)';
        toast.style.opacity   = '1';
      });
    });

    // Fade out and remove
    setTimeout(() => {
      toast.style.opacity   = '0';
      toast.style.transform = 'translateY(-8px)';
      setTimeout(() => toast.remove(), 250);
    }, 2000);
  }

  /* ── Delegate click events on the document ───────── */
  document.addEventListener('click', async function (e) {
    const addBtn = e.target.closest('.sc-add-btn');
    const incBtn = e.target.closest('.sc-inc-btn');
    const decBtn = e.target.closest('.sc-dec-btn');

    if (!addBtn && !incBtn && !decBtn) return;

    e.preventDefault();
    e.stopPropagation();

    const btn = addBtn || incBtn || decBtn;
    const pid = btn.dataset.pid;
    if (!pid) return;

    const current = state[pid] ?? 0;

    if (addBtn || incBtn) {
      await setQty(pid, current + 1);
    } else if (decBtn) {
      await setQty(pid, Math.max(0, current - 1));
    }
  });

  /* ── Intercept traditional cart-add forms (fallback) ─ */
  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (!form.matches('form[data-cart-form]') && !form.action?.includes('cart-add')) return;

    const pidInput = form.querySelector('[name="product_id"]');
    const wrapper  = form.closest('[data-product-id]');

    // Only intercept if there's a SmartCart wrapper
    if (!wrapper || !pidInput) return;

    e.preventDefault();
    const pid     = pidInput.value;
    const current = state[pid] ?? 0;
    setQty(pid, current + 1);
  });

  /* ── Inject cart badge pill into nav Cart link ──── */
  function injectNavBadge() {
    document.querySelectorAll('a[href*="page=cart"]').forEach(a => {
      if (a.querySelector('.cart-count-pill')) return; // already injected
      const pill = document.createElement('span');
      pill.className   = 'cart-count-pill';
      pill.style.cssText = `
        display:none; background:var(--accent,#d9722e); color:#fff;
        border-radius:999px; padding:0 0.45rem; font-size:0.75rem;
        font-weight:700; margin-left:0.2rem; vertical-align:middle;
      `;
      a.appendChild(pill);
    });
  }

  /* ── Sync state from server on page load ─────────── */
  async function syncState() {
    try {
      const res = await fetch(`${BASE_URL}?page=${COUNT_PAGE}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (!res.ok) return;
      const data = await res.json();

      // Populate local state
      for (const [pid, qty] of Object.entries(data.items ?? {})) {
        state[String(pid)] = qty;
      }

      // Render all stepper wrappers that are now in-cart
      document.querySelectorAll('[data-product-id]').forEach(wrapper => {
        const pid   = wrapper.dataset.productId;
        const qty   = state[pid] ?? 0;
        const stock = parseInt(wrapper.dataset.stock ?? '99', 10);
        renderControl(wrapper, qty, stock);
      });

      updateBadge(data.cartCount ?? 0);
    } catch (_) { /* non-fatal */ }
  }

  /* ── Public API ──────────────────────────────────── */
  window.SmartCart = {
    /** Re-scan the DOM for new product wrappers (call after AJAX page injection) */
    init() {
      document.querySelectorAll('[data-product-id]').forEach(wrapper => {
        const pid   = wrapper.dataset.productId;
        const qty   = state[pid] ?? 0;
        const stock = parseInt(wrapper.dataset.stock ?? '99', 10);
        renderControl(wrapper, qty, stock);
      });
    },
    setQty,
    showToast,
    getState: () => ({ ...state }),
  };

  /* ── Boot ────────────────────────────────────────── */
  document.addEventListener('DOMContentLoaded', () => {
    injectNavBadge();
    syncState();
  });
})();
