<section class="page-header">
    <div>
        <p class="eyebrow">Checkout</p>
        <h1>Delivery details for your cart</h1>
        <p class="muted">Review your items, handle any unavailable products, then place your order.</p>
    </div>
    <a class="button button-secondary" href="<?= e(route_url('cart')) ?>">Back to Cart</a>
</section>

<!-- ── Cart Summary ────────────────────────────────────────────────────── -->
<section class="info-card">
    <div class="section-head">
        <div>
            <h2>Cart Summary</h2>
            <p class="muted"><?= (int) $cartQuantity ?> unit(s) &nbsp;|&nbsp; Rs. <?= number_format((float) $cartTotal, 2) ?></p>
        </div>
    </div>

    <div class="summary-list">
        <?php foreach ($cartLines as $line): ?>
            <?php
                $isUnavail = ($line['product']['availability'] ?? 'available') === 'out_of_stock'
                          || (int)($line['product']['stock'] ?? 0) < 1;
            ?>
            <div class="summary-row">
                <span>
                    <?= e($line['product']['name']) ?>
                    <span class="avail-badge <?= $isUnavail ? 'avail-oos' : 'avail-ok' ?>">
                        <?= $isUnavail ? 'Out of Stock' : 'Available' ?>
                    </span>
                </span>
                <span><?= (int) $line['quantity'] ?> × Rs. <?= number_format((float) $line['product']['price'], 2) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- ── Unavailable Items — Smart Suggestions ─────────────────────────── -->
<?php if (!empty($unavailableLines)): ?>
<section class="info-card top-spaced" style="border-color:rgba(251,146,60,0.35);background:rgba(251,146,60,0.04);">

    <div style="display:flex;align-items:center;gap:0.8rem;margin-bottom:1rem;">
        <span style="font-size:1.8rem;line-height:1;">⚠️</span>
        <div>
            <h3 style="margin:0;color:#fb923c;font-family:var(--font-display);font-size:1.4rem;letter-spacing:0.02em;">
                <?= count($unavailableLines) ?> Item<?= count($unavailableLines) > 1 ? 's' : '' ?> Unavailable
            </h3>
            <p style="margin:0;font-size:0.85rem;color:var(--text-dim);">
                Choose what to do with each item — replace with a similar option, skip it, or cancel the order.
            </p>
        </div>
    </div>

    <?php foreach ($unavailableLines as $line):
        $product      = $line['product'];
        $pid          = (int) $product['id'];
        $origPrice    = (float) $product['price'];
        $similar      = $suggestions[$pid] ?? [];
        $priceMargin  = max($origPrice * 0.25, 30);
        $priceMin     = max(0, $origPrice - $priceMargin);
        $priceMax     = $origPrice + $priceMargin;
        $inRange      = array_filter($similar, fn($s) => (float)$s['price'] >= $priceMin && (float)$s['price'] <= $priceMax);
    ?>
    <div class="unavail-item-card" style="margin-bottom:1rem;">

        <!-- Item header -->
        <div style="display:flex;align-items:center;gap:0.8rem;flex-wrap:wrap;margin-bottom:1rem;padding-bottom:0.8rem;border-bottom:1px solid var(--line);">
            <div style="flex:1;min-width:180px;">
                <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                    <strong style="font-size:1rem;"><?= e($product['name']) ?></strong>
                    <span class="oos-pill">Out of Stock</span>
                </div>
                <div style="font-size:0.82rem;color:var(--muted);margin-top:0.2rem;">
                    <?= e($product['category_name'] ?? '') ?> &nbsp;·&nbsp;
                    Original price: <strong style="color:var(--text);">₹<?= number_format($origPrice, 2) ?></strong>
                </div>
            </div>
            <div style="font-size:0.78rem;color:var(--muted);background:var(--bg-card2);border-radius:6px;padding:0.3rem 0.7rem;white-space:nowrap;">
                Showing options in <strong style="color:var(--accent);">₹<?= number_format($priceMin,0) ?> – ₹<?= number_format($priceMax,0) ?></strong>
            </div>
        </div>

        <!-- Hidden decision field -->
        <input type="hidden" name="item_decision[<?= $pid ?>]" id="decision-hidden-<?= $pid ?>" value="">

        <!-- Decision buttons -->
        <div class="decision-tabs" style="margin-bottom:0;">
            <?php if ($similar): ?>
            <button type="button" class="decision-btn" data-pid="<?= $pid ?>" data-choice="replace"
                    style="display:flex;align-items:center;gap:0.4rem;">
                🔄 <span>Replace Item</span>
                <?php if ($inRange): ?>
                <span style="font-size:0.72rem;background:rgba(74,222,128,0.15);color:var(--green);border-radius:4px;padding:0.1rem 0.4rem;margin-left:0.2rem;">
                    <?= count($inRange) ?> in price range
                </span>
                <?php endif; ?>
            </button>
            <?php endif; ?>
            <button type="button" class="decision-btn" data-pid="<?= $pid ?>" data-choice="remove">
                🗑 Skip Item
            </button>
            <button type="button" class="decision-btn" data-pid="<?= $pid ?>" data-choice="cancel_order"
                    style="border-color:rgba(248,113,113,0.35);color:var(--red);">
                ✕ Cancel Order
            </button>
        </div>

        <!-- Replace panel -->
        <?php if ($similar): ?>
        <div class="decision-panel" id="panel-replace-<?= $pid ?>">
            <p style="font-size:0.83rem;color:var(--text-dim);margin:0.8rem 0 0.6rem;">
                Select a replacement. Items in your price range (±25%) are highlighted.
            </p>
            <div class="suggestions-grid" style="grid-template-columns:repeat(auto-fill,minmax(170px,1fr));">
                <?php foreach ($similar as $s):
                    $sPrice     = (float)$s['price'];
                    $priceDiff  = $sPrice - $origPrice;
                    $isInRange  = ($sPrice >= $priceMin && $sPrice <= $priceMax);
                    $diffLabel  = $priceDiff > 0 ? '+₹'.number_format(abs($priceDiff),2) : ($priceDiff < 0 ? '−₹'.number_format(abs($priceDiff),2) : 'Same price');
                    $diffColor  = $priceDiff > 0 ? 'var(--red)' : ($priceDiff < 0 ? 'var(--green)' : 'var(--muted)');
                ?>
                <label class="suggestion-card <?= $isInRange ? 'in-range' : '' ?>" data-pid="<?= $pid ?>"
                       style="<?= $isInRange ? 'border-color:rgba(240,180,41,0.35);' : 'opacity:0.7;' ?>">
                    <input type="radio"
                           name="replacement_product[<?= $pid ?>]"
                           value="<?= (int) $s['id'] ?>">
                    <div class="pick-check">✓</div>
                    <?php if ($isInRange): ?>
                    <div style="font-size:0.68rem;font-weight:700;color:var(--accent);text-transform:uppercase;letter-spacing:0.06em;margin-bottom:0.3rem;">
                        ★ Best Match
                    </div>
                    <?php endif; ?>
                    <div class="s-name" style="font-size:0.88rem;"><?= e($s['name']) ?></div>
                    <div style="margin-top:0.4rem;display:flex;align-items:baseline;gap:0.4rem;flex-wrap:wrap;">
                        <span style="font-weight:700;color:var(--text);font-size:0.92rem;">₹<?= number_format($sPrice, 2) ?></span>
                        <span style="font-size:0.75rem;color:<?= $diffColor ?>;font-weight:600;"><?= $diffLabel ?></span>
                    </div>
                    <div class="s-cat" style="margin-top:0.2rem;"><?= e($s['category_name'] ?? '') ?></div>
                    <?php if ((int)$s['stock'] <= 5): ?>
                    <div style="font-size:0.7rem;color:var(--red);margin-top:0.2rem;">Only <?= (int)$s['stock'] ?> left</div>
                    <?php endif; ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Skip panel -->
        <div class="decision-panel" id="panel-remove-<?= $pid ?>">
            <div style="background:var(--bg-card2);border-radius:10px;padding:0.9rem 1rem;margin-top:0.8rem;">
                <p style="font-size:0.87rem;color:var(--text-dim);margin:0 0 0.7rem;">
                    <strong style="color:var(--text);"><?= e($product['name']) ?></strong> will be removed from your order.
                    Your order total will be adjusted accordingly.
                </p>
                <div class="refund-row" style="margin:0;padding:0;border:none;">
                    <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer;font-size:0.87rem;">
                        <input type="radio" name="refund_preference[<?= $pid ?>]" value="refund">
                        Request a refund for this item
                    </label>
                    <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer;font-size:0.87rem;margin-top:0.4rem;">
                        <input type="radio" name="refund_preference[<?= $pid ?>]" value="skip" checked>
                        No refund needed — just skip it
                    </label>
                </div>
            </div>
        </div>

        <!-- Cancel order panel -->
        <div class="decision-panel" id="panel-cancel_order-<?= $pid ?>">
            <div style="background:rgba(248,113,113,0.07);border:1px solid rgba(248,113,113,0.2);border-radius:10px;padding:0.9rem 1rem;margin-top:0.8rem;">
                <p style="font-size:0.87rem;color:var(--text-dim);margin:0 0 0.5rem;">
                    Your entire order will be <strong style="color:var(--red);">cancelled</strong> and your cart will be kept intact.
                    You can come back and order again when the item is restocked.
                </p>
                <p style="font-size:0.82rem;color:var(--muted);margin:0;">
                    Click <strong>Place Order</strong> to confirm cancellation.
                </p>
            </div>
        </div>

    </div><!-- /.unavail-item-card -->
    <?php endforeach; ?>

</section>
<?php endif; ?>

<!-- ── Delivery Details Form ──────────────────────────────────────────── -->
<section class="info-card top-spaced">
    <h2 style="margin-bottom:0.4rem;">Delivery Details</h2>
    <p class="muted" style="margin-bottom:1.2rem;font-size:0.9rem;">
        Your saved details are used automatically. Edit below if needed for this order.
    </p>

    <form method="POST" action="<?= e(route_url('cart-checkout')) ?>" class="form-grid two-columns" id="checkout-form">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

        <!-- Hidden receiver fields — pre-filled from customer profile -->
        <input type="hidden" name="receiver_name"  value="<?= e($receiverName)    ?>">
        <input type="hidden" name="receiver_phone" value="<?= e($receiverPhone)   ?>">

        <!-- ── Deliver To card ───────────────────────── -->
        <div class="full-width" style="background:var(--bg-soft,#f9f5f0);border:1.5px solid var(--line);border-radius:12px;padding:1rem 1.2rem;margin-bottom:0.2rem;">
            <p style="margin:0 0 0.5rem;font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);">Deliver To</p>
            <div style="display:flex;align-items:flex-start;gap:0.9rem;">
                <span style="font-size:1.8rem;line-height:1;margin-top:0.1rem;">📦</span>
                <div style="flex:1;">
                    <p style="margin:0 0 0.15rem;font-weight:700;font-size:1rem;"><?= e($receiverName) ?></p>
                    <p style="margin:0 0 0.15rem;font-size:0.88rem;color:var(--muted);">📞 <?= e($receiverPhone ?: 'No phone on file') ?></p>
                    <p style="margin:0;font-size:0.88rem;color:var(--muted);">📍 <?= e($deliveryAddress ?: 'No address saved') ?></p>
                </div>
            </div>
            <div style="display:flex;gap:0.5rem;margin-top:0.8rem;flex-wrap:wrap;">
                <a class="button button-secondary" href="<?= e(route_url('profile')) ?>"
                   style="font-size:0.82rem;padding:0.35rem 0.9rem;">✏️ Edit Address</a>
            </div>
        </div>

        <!-- ── Delivery Address (editable per-order override) ── -->
        <label class="full-width">
            <span>Delivery Address <span style="color:var(--red,#ef4444);">*</span></span>
            <textarea name="delivery_address" rows="3" required
                      placeholder="Flat no., Building, Street, Area, City — PIN"
            ><?= e(old('delivery_address', $deliveryAddress)) ?></textarea>
            <small style="color:var(--muted);font-size:0.78rem;">
                You can adjust the address for this order only.
            </small>
        </label>

        <!-- ── Special Instructions ─────────────────── -->
        <label class="full-width">
            <span>Special Instructions</span>
            <input type="text" name="special_instructions"
                   value="<?= e(old('special_instructions')) ?>"
                   placeholder="E.g. Leave at door, call before delivery, keep cold items separate">
        </label>

        <!-- ── Handling Badges ──────────────────────── -->
        <fieldset class="full-width check-grid">
            <legend>Handling Indicators</legend>
            <?php $oldBadges = (array) old('handling_badges', []); foreach (config('handling_badges') as $badge): ?>
                <label class="check-pill">
                    <input type="checkbox" name="handling_badges[]" value="<?= e($badge) ?>" <?= checked_value($badge, $oldBadges) ?>>
                    <span><?= e($badge) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <!-- ── Apply Coupon ──────────────────────────────────────────────── -->
        <div class="full-width" id="coupon-section" style="margin-bottom:0.5rem;">
            <p style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin:0 0 0.6rem;">🎟️ Apply Coupon</p>

            <!-- Applied coupon display -->
            <div id="coupon-applied-bar" style="display:<?= !empty($appliedCoupon) ? 'flex' : 'none' ?>;align-items:center;justify-content:space-between;
                 background:#f0fdf4;border:1.5px solid #86efac;border-radius:10px;
                 padding:0.6rem 1rem;margin-bottom:0.6rem;">
                <div>
                    <span style="font-weight:700;color:#15803d;font-family:monospace;letter-spacing:.08em;" id="applied-code">
                        <?= e($appliedCoupon['code'] ?? '') ?>
                    </span>
                    <span style="font-size:0.82rem;color:var(--green);margin-left:0.5rem;" id="applied-label">
                        <?= e($appliedCoupon['label'] ?? '') ?>
                    </span>
                    <span style="font-size:0.82rem;color:var(--green);display:block;" id="applied-discount">
                        <?php if (!empty($appliedCoupon)): ?>
                            <?= $appliedCoupon['is_free_del'] ? 'Free delivery applied!' : '−₹' . number_format((float)($discount ?? 0), 2) . ' discount' ?>
                        <?php endif; ?>
                    </span>
                </div>
                <button type="button" id="remove-coupon-btn"
                        style="background:none;border:1px solid #86efac;border-radius:6px;color:#15803d;
                               padding:0.25rem 0.7rem;cursor:pointer;font-size:0.8rem;font-weight:600;">
                    ✕ Remove
                </button>
            </div>

            <!-- Coupon input -->
            <div id="coupon-input-bar" style="display:<?= !empty($appliedCoupon) ? 'none' : 'flex' ?>;gap:0.5rem;">
                <input type="text" id="coupon-code-input"
                       placeholder="Enter coupon code (e.g. HAPPYBDAY10)"
                       style="flex:1;text-transform:uppercase;font-family:monospace;letter-spacing:.08em;"
                       oninput="this.value=this.value.toUpperCase()">
                <button type="button" id="apply-coupon-btn"
                        style="padding:0.45rem 1.1rem;background:var(--accent);color:#fff;border:none;
                               border-radius:8px;cursor:pointer;font-weight:700;font-size:0.88rem;
                               white-space:nowrap;">
                    Apply
                </button>
            </div>

            <!-- Error/success feedback -->
            <p id="coupon-feedback" style="margin:0.4rem 0 0;font-size:0.84rem;min-height:1.2em;"></p>

            <!-- Available coupons suggestions -->
            <?php if (!empty($availableCoupons)): ?>
            <div style="margin-top:0.8rem;">
                <p style="font-size:0.76rem;font-weight:700;color:var(--muted);margin:0 0 0.4rem;text-transform:uppercase;letter-spacing:.05em;">
                    Available Offers
                </p>
                <div style="display:flex;flex-wrap:wrap;gap:0.4rem;">
                    <?php foreach ($availableCoupons as $ac): ?>
                    <button type="button"
                            class="coupon-chip"
                            data-code="<?= e($ac['code']) ?>"
                            style="border:1.5px dashed var(--accent);background:rgba(217,114,46,.06);
                                   border-radius:8px;padding:0.3rem 0.7rem;cursor:pointer;
                                   font-size:0.78rem;font-weight:600;color:var(--accent-dark);
                                   display:flex;align-items:center;gap:0.35rem;">
                        <span style="font-family:monospace;letter-spacing:.05em;"><?= e($ac['code']) ?></span>
                        <span style="font-size:0.73rem;color:var(--muted);">
                            — <?= e(\App\Models\Coupon::summaryLabel($ac)) ?>
                            <?= $ac['min_order_amount'] > 0 ? ' on ₹' . (int)$ac['min_order_amount'] . '+' : '' ?>
                        </span>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="full-width">
            <!-- ── Price Summary ─────────────────────────── -->
            <div id="price-summary" style="background:var(--surface);border:1px solid var(--line);border-radius:10px;padding:1rem 1.2rem;margin-bottom:1rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;padding:0.35rem 0;font-size:0.95rem;">
                    <span class="muted">Subtotal</span>
                    <span id="ps-subtotal">₹<?= number_format((float)$cartTotal, 2) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:0.35rem 0;font-size:0.95rem;border-top:1px dashed var(--line);">
                    <span class="muted">Delivery Fee</span>
                    <span id="ps-delivery">
                        <?php if ($isFreeDelivery ?? false): ?>
                            <span style="color:#16a34a;font-weight:700;">FREE 🎉</span>
                        <?php else: ?>
                            ₹<?= number_format((float)($deliveryFee ?? 40), 2) ?>
                        <?php endif; ?>
                    </span>
                </div>
                <div id="ps-discount-row" style="display:<?= ($discount ?? 0) > 0 ? 'flex' : 'none' ?>;justify-content:space-between;align-items:center;padding:0.35rem 0;font-size:0.95rem;border-top:1px dashed var(--line);">
                    <span style="color:#16a34a;">🎟️ Coupon Discount</span>
                    <span id="ps-discount" style="color:#16a34a;font-weight:700;">−₹<?= number_format((float)($discount ?? 0), 2) ?></span>
                </div>
                <?php if (!($isFreeDelivery ?? false) && isset($amountToFree) && $amountToFree > 0 && ($discount ?? 0) === 0.0): ?>
                <div id="ps-free-nudge" style="font-size:0.8rem;color:#d97706;margin-top:0.3rem;">
                    💡 Add ₹<?= number_format($amountToFree, 2) ?> more to get FREE delivery
                </div>
                <?php endif; ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:0.5rem 0 0;font-size:1.05rem;font-weight:700;border-top:2px solid var(--line);margin-top:0.35rem;">
                    <span>Grand Total</span>
                    <span id="ps-grand" style="color:var(--accent-dark);">₹<?= number_format((float)($grandTotal ?? $cartTotal), 2) ?></span>
                </div>
            </div>

            <!-- FIX: delivery destination coordinates for live map tracking -->
            <input type="hidden" id="delivery-lat-field" name="delivery_lat" value="">
            <input type="hidden" id="delivery-lng-field" name="delivery_lng" value="">

            <button class="button" type="submit" id="place-order-btn">Place Order</button>
        </div>
    </form>
</section>

<script>
(function () {
    var CSRF   = <?= json_encode(csrf_token()) ?>;
    var subtotal   = <?= json_encode((float)$cartTotal) ?>;
    var baseDelFee = <?= json_encode((float)($deliveryFee ?? 40)) ?>;

    function fmt(n) { return '₹' + parseFloat(n).toFixed(2); }

    function updateSummary(data) {
        if (data.discount > 0) {
            document.getElementById('ps-discount-row').style.display = 'flex';
            document.getElementById('ps-discount').textContent = '−' + fmt(data.discount);
        } else {
            document.getElementById('ps-discount-row').style.display = 'none';
        }
        var delEl = document.getElementById('ps-delivery');
        if (data.isFreeDel || data.isFreeDelivery) {
            delEl.innerHTML = '<span style="color:#16a34a;font-weight:700;">FREE 🎉</span>';
        } else {
            delEl.textContent = fmt(data.deliveryFee);
        }
        document.getElementById('ps-grand').textContent = fmt(data.grandTotal);
        var nudge = document.getElementById('ps-free-nudge');
        if (nudge) nudge.style.display = 'none';
    }

    function showApplied(data) {
        document.getElementById('applied-code').textContent      = data.code;
        document.getElementById('applied-label').textContent     = data.label;
        document.getElementById('applied-discount').textContent  =
            data.isFreeDel ? 'Free delivery applied!' : '−' + fmt(data.discount) + ' discount';
        document.getElementById('coupon-applied-bar').style.display = 'flex';
        document.getElementById('coupon-input-bar').style.display   = 'none';
        document.getElementById('coupon-feedback').textContent = '';
    }

    function showInput() {
        document.getElementById('coupon-applied-bar').style.display = 'none';
        document.getElementById('coupon-input-bar').style.display   = 'flex';
        document.getElementById('coupon-code-input').value = '';
    }

    // ── Apply ─────────────────────────────────────────────────────
    async function applyCoupon(code) {
        if (!code) return;
        var btn = document.getElementById('apply-coupon-btn');
        btn.disabled = true; btn.textContent = '…';
        var fb = document.getElementById('coupon-feedback');
        fb.textContent = '';

        var fd = new FormData();
        fd.append('_token', CSRF);
        fd.append('code', code);

        try {
            var res  = await fetch('index.php?page=coupon-validate', { method:'POST', body: fd });
            var data = await res.json();

            if (data.ok) {
                fb.style.color = '#15803d';
                fb.textContent = '✔ Coupon applied — ' + data.label;
                showApplied(data);
                updateSummary(data);
            } else {
                fb.style.color = '#dc2626';
                fb.textContent = data.error;
            }
        } catch (e) {
            fb.style.color = '#dc2626';
            fb.textContent = '❌ Network error. Please try again.';
        }

        btn.disabled = false; btn.textContent = 'Apply';
    }

    document.getElementById('apply-coupon-btn').addEventListener('click', function () {
        applyCoupon(document.getElementById('coupon-code-input').value.trim().toUpperCase());
    });

    document.getElementById('coupon-code-input').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); applyCoupon(this.value.trim().toUpperCase()); }
    });

    // Chip clicks (available offers)
    document.querySelectorAll('.coupon-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            applyCoupon(chip.dataset.code);
        });
    });

    // ── Remove ────────────────────────────────────────────────────
    document.getElementById('remove-coupon-btn').addEventListener('click', async function () {
        var fd = new FormData();
        fd.append('_token', CSRF);
        try {
            var res  = await fetch('index.php?page=coupon-remove', { method:'POST', body: fd });
            var data = await res.json();
            if (data.ok) {
                showInput();
                updateSummary({ discount: 0, isFreeDel: false, isFreeDelivery: data.isFreeDelivery, deliveryFee: data.deliveryFee, grandTotal: data.grandTotal });
            }
        } catch (e) { /* ignore */ }
    });
})();

    // ── FIX: Capture customer geolocation for live delivery tracking ─────
    // Silently attempts to get GPS. If denied/unavailable the order still
    // proceeds — the tracking map will just show the warehouse origin only.
    (function captureGeo() {
        if (!navigator.geolocation) return;
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                document.getElementById('delivery-lat-field').value = pos.coords.latitude.toFixed(7);
                document.getElementById('delivery-lng-field').value = pos.coords.longitude.toFixed(7);
            },
            function () { /* permission denied or unavailable — no-op */ },
            { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }
        );
    })();
    // ─────────────────────────────────────────────────────────────────────

</script>

<script>
(function () {
    var unavailPids = <?= json_encode(array_map(fn($l) => (int)$l['product']['id'], $unavailableLines ?? [])) ?>;

    function selectDecision(pid, choice) {
        var hidden = document.getElementById('decision-hidden-' + pid);
        if (hidden) hidden.value = choice;

        var formHidden = document.getElementById('form-decision-' + pid);
        if (!formHidden) {
            formHidden = document.createElement('input');
            formHidden.type = 'hidden';
            formHidden.id   = 'form-decision-' + pid;
            formHidden.name = 'item_decision[' + pid + ']';
            document.getElementById('checkout-form').appendChild(formHidden);
        }
        formHidden.value = choice;

        // Hide all panels for this pid, show selected
        ['replace', 'remove', 'cancel_order'].forEach(function(c) {
            var panel = document.getElementById('panel-' + c + '-' + pid);
            if (panel) panel.classList.toggle('active', c === choice);
        });

        // Style buttons — cancel gets red selected style
        document.querySelectorAll('.decision-btn[data-pid="' + pid + '"]').forEach(function(btn) {
            var isSelected = btn.dataset.choice === choice;
            btn.classList.toggle('selected', isSelected);
            if (btn.dataset.choice === 'cancel_order' && isSelected) {
                btn.style.background = 'var(--red)';
                btn.style.borderColor = 'var(--red)';
                btn.style.color = '#fff';
            } else if (btn.dataset.choice === 'cancel_order') {
                btn.style.background = '';
                btn.style.borderColor = 'rgba(248,113,113,0.35)';
                btn.style.color = 'var(--red)';
            }
        });
    }

    // Wire decision buttons
    document.querySelectorAll('.decision-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            selectDecision(parseInt(btn.dataset.pid), btn.dataset.choice);
        });
    });

    // Wire suggestion card clicks for visual feedback
    document.querySelectorAll('.suggestion-card').forEach(function(card) {
        var radio = card.querySelector('input[type=radio]');
        card.addEventListener('click', function() {
            var pid = parseInt(card.dataset.pid);
            document.querySelectorAll('.suggestion-card[data-pid="' + pid + '"]').forEach(function(c) {
                c.classList.remove('picked');
            });
            card.classList.add('picked');
            if (radio) radio.checked = true;
        });
    });

    // Pre-select first decision button if only one option (remove only — no similar)
    unavailPids.forEach(function(pid) {
        var btns = document.querySelectorAll('.decision-btn[data-pid="' + pid + '"]');
        if (btns.length === 1) {
            selectDecision(pid, btns[0].dataset.choice);
        }
    });

    // Validate before submit: all unavail items must have a decision
    document.getElementById('checkout-form').addEventListener('submit', function(e) {
        for (var i = 0; i < unavailPids.length; i++) {
            var pid = unavailPids[i];
            var fd  = document.getElementById('form-decision-' + pid);
            if (!fd || !fd.value) {
                e.preventDefault();
                alert('Please choose what to do with each unavailable item (replace or remove) before placing your order.');
                return;
            }
            if (fd.value === 'replace') {
                var chosen = document.querySelector('input[name="replacement_product[' + pid + ']"]:checked');
                if (!chosen) {
                    e.preventDefault();
                    alert('Please select a replacement product for the unavailable item.');
                    return;
                }
            }
        }
    });
})();
</script>
