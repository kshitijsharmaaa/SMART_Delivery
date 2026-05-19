<?php
/**
 * Partial: Customer Substitution Response Panel
 *
 * Include in orders/show.php where $substitution is rendered.
 * Replaces the old basic approval block.
 *
 * Required in scope:
 *   $order         — order row
 *   $substitution  — SubstitutionRequest::latestForOrder() result (or null)
 */

if (!$substitution) { return; }

$isPending  = $substitution['status'] === 'pending';
$isApproved = $substitution['status'] === 'approved';
$isRejected = in_array($substitution['status'], ['rejected', 'cancelled'], true);
$items      = $substitution['items'] ?? [];
$response   = $substitution['response'] ?? null;
$isCustomer = (current_user()['role'] ?? '') === 'customer';
?>

<?php if ($isPending && $isCustomer): ?>
<!-- ── Pending substitution: customer action required ── -->
<div style="border:2px solid #f59e0b;border-radius:12px;overflow:hidden;margin-bottom:1.2rem;">

    <!-- Header -->
    <div style="background:linear-gradient(135deg,#fef3c7,#fffbeb);padding:1rem 1.4rem;display:flex;align-items:center;gap:0.8rem;">
        <span style="font-size:2rem;line-height:1;">⚠️</span>
        <div>
            <strong style="font-size:1rem;color:#92400e;">Action Required: Item Substitution</strong>
            <p style="margin:0.2rem 0 0;font-size:0.86rem;color:#78350f;">
                <strong><?= e($substitution['original_item']) ?></strong> is unavailable.
                Please choose a substitute or cancel the item.
            </p>
        </div>
        <span class="badge" style="margin-left:auto;background:#fef3c7;color:#92400e;border:1px solid #fcd34d;border-radius:20px;padding:0.2rem 0.8rem;font-size:0.78rem;white-space:nowrap;">
            ⏳ Awaiting your response
        </span>
    </div>

    <?php if (!empty($substitution['reason'])): ?>
    <div style="padding:0.6rem 1.4rem;background:rgba(251,191,36,0.06);border-bottom:1px solid rgba(251,191,36,0.2);font-size:0.85rem;color:#78350f;">
        <strong>Admin note:</strong> <?= e($substitution['reason']) ?>
    </div>
    <?php endif; ?>

    <!-- Substitute options -->
    <div style="padding:1.2rem 1.4rem;">
        <p style="font-size:0.88rem;font-weight:600;color:var(--fg);margin:0 0 0.8rem;">
            Available substitutes — select one to accept:
        </p>

        <?php if (empty($items)): ?>
            <p style="color:var(--muted);font-size:0.85rem;">No substitute options provided. You may cancel the item below.</p>
        <?php else: ?>
        <div id="sub-options-<?= (int)$order['id'] ?>"
             style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:0.8rem;margin-bottom:1.2rem;">
            <?php foreach ($items as $item): ?>
            <label for="sub-item-<?= (int)$item['id'] ?>"
                   class="sub-option-card"
                   style="border:2px solid rgba(99,102,241,0.2);border-radius:10px;padding:0.8rem;cursor:pointer;display:flex;flex-direction:column;gap:0.4rem;transition:border-color 0.15s,background 0.15s;">
                <input type="radio"
                       id="sub-item-<?= (int)$item['id'] ?>"
                       name="chosen_item_id_display"
                       value="<?= (int)$item['id'] ?>"
                       style="display:none;"
                       onchange="selectSubOption(this, <?= (int)$order['id'] ?>)">

                <?php if (!empty($item['product_image_url'])): ?>
                <img src="<?= e($item['product_image_url']) ?>"
                     alt="<?= e($item['product_name']) ?>"
                     style="width:100%;height:90px;object-fit:cover;border-radius:7px;">
                <?php else: ?>
                <div style="width:100%;height:90px;background:rgba(99,102,241,0.05);border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:2.5rem;">📦</div>
                <?php endif; ?>

                <span style="font-size:0.85rem;font-weight:600;line-height:1.25;"><?= e($item['product_name']) ?></span>

                <span style="font-size:0.9rem;font-weight:700;color:#6366f1;">
                    ₹<?= number_format((float)$item['product_price'], 2) ?>
                </span>

                <?php if (!empty($item['product_category'])): ?>
                <span style="font-size:0.75rem;color:var(--muted);"><?= e($item['product_category']) ?></span>
                <?php endif; ?>

                <span class="sub-select-label" style="font-size:0.75rem;color:rgba(99,102,241,0.6);margin-top:auto;">Tap to select</span>
            </label>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Accept form (enabled once a card is selected) -->
        <?php if (!empty($items)): ?>
        <form method="POST" action="<?= e(route_url('substitution-respond')) ?>" id="accept-form-<?= (int)$order['id'] ?>">
            <input type="hidden" name="_token"       value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="request_id"   value="<?= (int)$substitution['id'] ?>">
            <input type="hidden" name="decision"      value="accepted">
            <input type="hidden" name="chosen_item_id" id="chosen-item-input-<?= (int)$order['id'] ?>" value="0">

            <button type="submit"
                    id="accept-btn-<?= (int)$order['id'] ?>"
                    class="button"
                    disabled
                    style="opacity:0.45;cursor:not-allowed;margin-right:0.6rem;background:linear-gradient(135deg,#10b981,#34d399);">
                ✅ Accept Selected Substitute
            </button>
        </form>
        <?php endif; ?>

        <!-- Reject / cancel form -->
        <form method="POST" action="<?= e(route_url('substitution-respond')) ?>"
              onsubmit="return confirm('Are you sure you want to reject all substitutes? Your order will be cancelled and a refund will be processed.');"
              style="display:inline;">
            <input type="hidden" name="_token"       value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="request_id"   value="<?= (int)$substitution['id'] ?>">
            <input type="hidden" name="decision"      value="rejected">
            <input type="hidden" name="chosen_item_id" value="0">

            <button type="submit" class="button button-secondary"
                    style="background:rgba(239,68,68,0.08);color:#ef4444;border-color:rgba(239,68,68,0.35);">
                ❌ Reject & Cancel Order
            </button>
        </form>
    </div>
</div>

<script>
(function(){
    function selectSubOption(radio, orderId) {
        var chosenInput = document.getElementById('chosen-item-input-' + orderId);
        var acceptBtn   = document.getElementById('accept-btn-' + orderId);
        if (chosenInput) { chosenInput.value = radio.value; }
        if (acceptBtn) {
            acceptBtn.disabled = false;
            acceptBtn.style.opacity = '1';
            acceptBtn.style.cursor  = 'pointer';
        }
        // Highlight the selected card
        var cards = document.querySelectorAll('#sub-options-' + orderId + ' .sub-option-card');
        cards.forEach(function(c) {
            c.style.borderColor = 'rgba(99,102,241,0.2)';
            c.style.background  = '';
        });
        var label = radio.closest('.sub-option-card');
        if (label) {
            label.style.borderColor = '#6366f1';
            label.style.background  = 'rgba(99,102,241,0.06)';
        }
    }
    window.selectSubOption = selectSubOption;
}());
</script>

<?php elseif ($isApproved && $response): ?>
<!-- ── Accepted: show what was chosen ── -->
<div style="border:1.5px solid #10b981;border-radius:12px;padding:1rem 1.4rem;margin-bottom:1.2rem;display:flex;align-items:flex-start;gap:1rem;">
    <span style="font-size:1.8rem;line-height:1;">✅</span>
    <div>
        <strong style="color:#10b981;">Substitution Accepted</strong>
        <p style="margin:0.3rem 0 0;font-size:0.88rem;">
            Original: <em><?= e($substitution['original_item']) ?></em> →
            Replaced with: <strong><?= e($response['chosen_product_name'] ?? 'N/A') ?></strong>
            <?php if (!empty($response['chosen_product_price'])): ?>
                (₹<?= number_format((float)$response['chosen_product_price'], 2) ?>)
            <?php endif; ?>
        </p>
    </div>
</div>

<?php elseif ($isRejected): ?>
<!-- ── Rejected: cancelled message ── -->
<div style="border:1.5px solid #ef4444;border-radius:12px;padding:1rem 1.4rem;margin-bottom:1.2rem;display:flex;align-items:flex-start;gap:1rem;">
    <span style="font-size:1.8rem;line-height:1;">❌</span>
    <div>
        <strong style="color:#ef4444;">Substitution Rejected — Order Cancelled</strong>
        <p style="margin:0.3rem 0 0;font-size:0.88rem;color:var(--muted);">
            You declined all substitutes for <em><?= e($substitution['original_item']) ?></em>.
            A refund has been initiated if payment was already processed.
        </p>
    </div>
</div>

<?php elseif (!$isCustomer && $isPending): ?>
<!-- ── Admin/driver: pending badge ── -->
<div style="padding:0.7rem 1rem;background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.3);border-radius:8px;font-size:0.85rem;margin-bottom:1rem;">
    ⏳ Substitution request pending customer response for <strong><?= e($substitution['original_item']) ?></strong>.
</div>
<?php endif; ?>
