<section class="page-header">
    <div>
        <p class="eyebrow">Your Cart</p>
        <h1>Review selected products</h1>
        <p class="muted">Update quantities, remove items, and continue to checkout when ready.</p>
    </div>
    <div class="hero-actions">
        <a class="button button-secondary" href="<?= e(route_url('catalog')) ?>">Continue Shopping</a>
        <?php if ($cartLines): ?><a class="button" href="<?= e(route_url('cart-checkout')) ?>">Proceed to Checkout</a><?php endif; ?>
    </div>
</section>

<?php if (!$cartLines): ?>
    <section class="info-card empty-state">
        <h2>Your cart is empty</h2>
        <p>Add products from the catalog to create a multi-item delivery order.</p>
        <a class="button" href="<?= e(route_url('catalog')) ?>">Browse Catalog</a>
    </section>
<?php else: ?>
    <div class="cart-layout">
        <section class="info-card">
            <form method="POST" action="<?= e(route_url('cart-update')) ?>">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <div class="stack-list">
                    <?php foreach ($cartLines as $line): ?>
                        <?php
                            $itemOos = ($line['product']['availability'] ?? 'available') === 'out_of_stock'
                                    || (int)($line['product']['stock'] ?? 0) < 1;
                        ?>
                        <div class="cart-item<?= $itemOos ? ' cart-item-oos' : '' ?>">
                            <div class="cart-item-media">
                                <?php if (!empty($line['product']['image_url'])): ?>
                                    <img src="<?= e($line['product']['image_url']) ?>"
                                         alt="<?= e($line['product']['name']) ?>"
                                         loading="lazy"
                                         style="width:100%;height:100%;object-fit:cover;border-radius:inherit;">
                                <?php else: ?>
                                <div class="product-image placeholder">
                                    <span class="placeholder-icon"><?= e($line['product']['category_icon'] ?? '🛒') ?></span>
                                    <span class="placeholder-letter"><?= e(mb_substr($line['product']['name'], 0, 1)) ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="cart-item-copy">
                                <span class="mini-badge"><?= e($line['product']['category_name']) ?></span>
                                <h3><?= e($line['product']['name']) ?></h3>
                                <p><?= e($line['product']['description']) ?></p>
                                <strong>Rs. <?= number_format((float) $line['product']['price'], 2) ?></strong>
                                <?php if ($itemOos): ?>
                                    <span class="cart-oos-warning">⚠ Out of Stock — handle at checkout</span>
                                <?php endif; ?>
                            </div>
                            <div class="cart-item-actions">
                                <?php if (!$itemOos): ?>
                                <label class="inline-qty"><span>Qty</span><input class="quantity-input" type="number" min="0" max="<?= (int) $line['product']['stock'] ?>" name="quantities[<?= (int) $line['product']['id'] ?>]" value="<?= (int) $line['quantity'] ?>"></label>
                                <?php else: ?>
                                <label class="inline-qty"><span>Qty</span><input class="quantity-input" type="number" min="0" max="0" name="quantities[<?= (int) $line['product']['id'] ?>]" value="<?= (int) $line['quantity'] ?>" disabled></label>
                                <?php endif; ?>
                                <strong>Rs. <?= number_format((float) $line['line_total'], 2) ?></strong>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="top-spaced"><button class="button" type="submit">Update Cart</button></div>
            </form>
        </section>

        <aside class="info-card cart-summary">
            <h2>Cart Summary</h2>
            <div class="detail-list">
                <p><strong>Unique Products:</strong> <?= (int) $cartUniqueCount ?></p>
                <p><strong>Total Units:</strong> <?= (int) $cartItemCount ?></p>
                <p><strong>Subtotal:</strong> ₹<?= number_format((float) $cartTotal, 2) ?></p>
                <?php if (isset($isFreeDelivery)): ?>
                <div style="margin:0.6rem 0;padding:0.6rem 0.8rem;border-radius:8px;background:<?= $isFreeDelivery ? '#f0fdf4' : '#fefce8' ?>;border:1px solid <?= $isFreeDelivery ? '#bbf7d0' : '#fde68a' ?>;">
                    <?php if ($isFreeDelivery): ?>
                        <span style="color:#16a34a;font-weight:700;font-size:0.88rem;">🎉 FREE Delivery!</span>
                    <?php else: ?>
                        <span style="color:#92400e;font-size:0.82rem;">
                            💡 Add ₹<?= number_format($amountToFree ?? 0, 2) ?> for <strong>FREE delivery</strong><br>
                            Delivery Fee: ₹<?= number_format($deliveryFee ?? 40, 2) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- ── Apply Coupon ───────────────────────────────── -->
                <div id="cart-coupon-section" style="margin:0.8rem 0;">
                    <p style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);margin:0 0 0.5rem;">🎟️ Apply Coupon</p>

                    <!-- Applied state -->
                    <div id="cart-coupon-applied" style="display:<?= !empty($_SESSION['applied_coupon']) ? 'flex' : 'none' ?>;
                         align-items:center;justify-content:space-between;
                         background:#f0fdf4;border:1.5px solid #86efac;
                         border-radius:9px;padding:0.5rem 0.75rem;margin-bottom:0.4rem;">
                        <div>
                            <span id="cart-applied-code" style="font-weight:700;color:#15803d;font-family:monospace;font-size:0.88rem;letter-spacing:.06em;">
                                <?= e($_SESSION['applied_coupon']['code'] ?? '') ?>
                            </span>
                            <span id="cart-applied-label" style="font-size:0.78rem;color:var(--green);display:block;">
                                <?= e($_SESSION['applied_coupon']['label'] ?? '') ?>
                            </span>
                        </div>
                        <button type="button" id="cart-remove-coupon"
                                style="background:none;border:1px solid #86efac;border-radius:6px;
                                       color:#15803d;padding:0.2rem 0.55rem;cursor:pointer;font-size:0.75rem;font-weight:700;">
                            ✕
                        </button>
                    </div>

                    <!-- Input state -->
                    <div id="cart-coupon-input" style="display:<?= !empty($_SESSION['applied_coupon']) ? 'none' : 'flex' ?>;gap:0.4rem;">
                        <input type="text" id="cart-coupon-code"
                               placeholder="Coupon code"
                               style="flex:1;font-size:0.82rem;padding:0.4rem 0.6rem;
                                      text-transform:uppercase;font-family:monospace;
                                      border:1.5px solid var(--line);border-radius:8px;outline:none;"
                               oninput="this.value=this.value.toUpperCase()">
                        <button type="button" id="cart-apply-btn"
                                style="padding:0.4rem 0.85rem;background:var(--accent);color:#fff;
                                       border:none;border-radius:8px;cursor:pointer;
                                       font-weight:700;font-size:0.82rem;white-space:nowrap;">
                            Apply
                        </button>
                    </div>

                    <!-- Available coupon chips -->
                    <?php
                        $cartAvailCoupons = [];
                        if (function_exists('is_logged_in') && is_logged_in()) {
                            try {
                                $cartAvailCoupons = array_values(\App\Models\Coupon::availableForUser(
                                    (int)(\App\Core\Auth::id()), (float)$cartTotal
                                ));
                            } catch (\Throwable $e) { $cartAvailCoupons = []; }
                        }
                    ?>
                    <?php if (!empty($cartAvailCoupons)): ?>
                    <div style="margin-top:0.5rem;display:flex;flex-wrap:wrap;gap:0.3rem;">
                        <?php foreach (array_slice($cartAvailCoupons, 0, 4) as $ac): ?>
                        <button type="button" class="cart-coupon-chip"
                                data-code="<?= e($ac['code']) ?>"
                                style="border:1.5px dashed var(--accent);background:rgba(217,114,46,.07);
                                       border-radius:7px;padding:0.2rem 0.55rem;cursor:pointer;
                                       font-size:0.72rem;font-weight:600;color:var(--accent-dark);">
                            <?= e($ac['code']) ?>
                            <span style="font-weight:400;color:var(--muted);">
                                <?= e(\App\Models\Coupon::summaryLabel($ac)) ?>
                            </span>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <p id="cart-coupon-feedback" style="margin:0.35rem 0 0;font-size:0.8rem;min-height:1em;"></p>
                </div>

                <!-- Discount line (shown after coupon applied) -->
                <div id="cart-discount-row" style="display:<?= !empty($_SESSION['applied_coupon']) && ($_SESSION['applied_coupon']['discount'] ?? 0) > 0 ? 'flex' : 'none' ?>;
                     justify-content:space-between;font-size:0.92rem;color:#15803d;margin-bottom:0.3rem;">
                    <span>🎟️ Discount</span>
                    <span id="cart-discount-amt" style="font-weight:700;">
                        −₹<?= number_format((float)($_SESSION['applied_coupon']['discount'] ?? 0), 2) ?>
                    </span>
                </div>

                <?php if (isset($isFreeDelivery)): ?>
                <p style="font-weight:700;font-size:1rem;border-top:2px solid var(--line);padding-top:0.5rem;margin-top:0.3rem;display:flex;justify-content:space-between;">
                    <span>Grand Total</span>
                    <span id="cart-grand-total" style="color:var(--accent-dark);">
                        ₹<?= number_format((float)($grandTotal ?? $cartTotal), 2) ?>
                    </span>
                </p>
                <?php endif; ?>
            </div>

            <a class="button top-spaced" href="<?= e(route_url('cart-checkout')) ?>"
               id="cart-checkout-btn">Continue to Delivery Details</a>

            <div class="stack-list top-spaced">
                <?php foreach ($cartLines as $line): ?>
                    <div class="stack-item">
                        <form method="POST" action="<?= e(route_url('cart-remove')) ?>">
                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="product_id" value="<?= (int) $line['product']['id'] ?>">
                            <button class="button button-secondary button-small" type="submit">Remove <?= e($line['product']['name']) ?></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </aside>

<script>
(function () {
    var CSRF     = <?= json_encode(csrf_token()) ?>;
    var subtotal = <?= json_encode((float)$cartTotal) ?>;
    var baseFee  = <?= json_encode((float)($deliveryFee ?? 40)) ?>;

    function fmt(n) { return '₹' + parseFloat(n).toFixed(2); }

    function setFeedback(msg, ok) {
        var el = document.getElementById('cart-coupon-feedback');
        el.textContent  = msg;
        el.style.color  = ok ? '#15803d' : '#dc2626';
    }

    function showApplied(data) {
        document.getElementById('cart-applied-code').textContent  = data.code;
        document.getElementById('cart-applied-label').textContent = data.label +
            (data.isFreeDel ? ' — Free delivery!' : ' — −' + fmt(data.discount));
        document.getElementById('cart-coupon-applied').style.display = 'flex';
        document.getElementById('cart-coupon-input').style.display   = 'none';
        setFeedback('', true);

        // Show discount row
        if (data.discount > 0) {
            document.getElementById('cart-discount-row').style.display = 'flex';
            document.getElementById('cart-discount-amt').textContent = '−' + fmt(data.discount);
        }

        // Update grand total
        var gt = document.getElementById('cart-grand-total');
        if (gt) gt.textContent = fmt(data.grandTotal);
    }

    function showInput() {
        document.getElementById('cart-coupon-applied').style.display = 'none';
        document.getElementById('cart-coupon-input').style.display   = 'flex';
        document.getElementById('cart-discount-row').style.display   = 'none';
        document.getElementById('cart-coupon-code').value = '';
        // Restore original grand total
        var gt = document.getElementById('cart-grand-total');
        if (gt) gt.textContent = fmt(subtotal + baseFee);
        setFeedback('', true);
    }

    async function applyCode(code) {
        if (!code) { setFeedback('Please enter a coupon code.', false); return; }
        var btn = document.getElementById('cart-apply-btn');
        btn.disabled = true; btn.textContent = '…';

        var fd = new FormData();
        fd.append('_token', CSRF);
        fd.append('code', code);

        try {
            var res  = await fetch('index.php?page=coupon-validate', { method: 'POST', body: fd });
            var data = await res.json();
            if (data.ok) {
                setFeedback('✔ ' + data.label + ' applied!', true);
                showApplied(data);
            } else {
                setFeedback(data.error, false);
            }
        } catch (e) {
            setFeedback('❌ Network error. Try again.', false);
        }

        btn.disabled = false; btn.textContent = 'Apply';
    }

    // Apply button
    document.getElementById('cart-apply-btn').addEventListener('click', function () {
        applyCode(document.getElementById('cart-coupon-code').value.trim().toUpperCase());
    });

    // Enter key
    document.getElementById('cart-coupon-code').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); applyCode(this.value.trim().toUpperCase()); }
    });

    // Chip clicks
    document.querySelectorAll('.cart-coupon-chip').forEach(function (chip) {
        chip.addEventListener('click', function () { applyCode(chip.dataset.code); });
    });

    // Remove coupon
    document.getElementById('cart-remove-coupon').addEventListener('click', async function () {
        var fd = new FormData();
        fd.append('_token', CSRF);
        try {
            var res  = await fetch('index.php?page=coupon-remove', { method: 'POST', body: fd });
            var data = await res.json();
            if (data.ok) { showInput(); }
        } catch (e) { /* ignore */ }
    });
})();
</script>
    </div>
<?php endif; ?>