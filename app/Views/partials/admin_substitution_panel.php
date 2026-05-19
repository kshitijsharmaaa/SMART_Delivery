<?php
/**
 * Partial: Admin Substitution Request Panel
 *
 * Include inside the admin order card loop:
 *   <?php include __DIR__ . '/../partials/admin_substitution_panel.php'; ?>
 *
 * Required vars in scope:
 *   $order  — order row from listForAdmin()
 */

use App\Models\SubstitutionRequest;

$existingSubstitution = SubstitutionRequest::latestForOrder((int) $order['id']);
$hasPending           = $existingSubstitution && $existingSubstitution['status'] === 'pending';
?>

<details class="substitution-panel" style="margin-top:1.2rem;border:1.5px solid rgba(99,102,241,0.25);border-radius:10px;overflow:hidden;">
    <summary style="cursor:pointer;padding:0.75rem 1rem;background:rgba(99,102,241,0.05);display:flex;align-items:center;justify-content:space-between;font-size:0.9rem;font-weight:600;color:#6366f1;list-style:none;">
        <span>📦 Generate Substitution Request</span>
        <?php if ($hasPending): ?>
            <span class="badge badge-warning" style="background:#fef3c7;color:#92400e;border:1px solid #fcd34d;font-size:0.72rem;padding:0.15rem 0.6rem;border-radius:20px;">Pending Customer Response</span>
        <?php elseif ($existingSubstitution): ?>
            <span class="badge" style="background:<?= $existingSubstitution['status'] === 'approved' ? '#d1fae5;color:#065f46' : '#fee2e2;color:#991b1b' ?>;border-radius:20px;font-size:0.72rem;padding:0.15rem 0.6rem;">
                <?= ucfirst(e($existingSubstitution['status'])) ?>
            </span>
        <?php endif; ?>
    </summary>

    <div style="padding:1rem 1.2rem;">

        <?php if ($existingSubstitution): ?>
        <!-- Previous request status banner -->
        <div style="margin-bottom:1rem;padding:0.7rem 1rem;background:rgba(99,102,241,0.06);border-radius:8px;font-size:0.86rem;">
            <strong>Last request:</strong>
            Original: <em><?= e($existingSubstitution['original_item']) ?></em> &nbsp;·&nbsp;
            Status: <strong style="color:<?= $existingSubstitution['status'] === 'approved' ? '#10b981' : ($existingSubstitution['status'] === 'pending' ? '#f59e0b' : '#ef4444') ?>;">
                <?= ucfirst(e($existingSubstitution['status'])) ?>
            </strong>
            <?php if ($existingSubstitution['responded_at']): ?>
                &nbsp;·&nbsp; <small>Responded <?= e(format_datetime($existingSubstitution['responded_at'])) ?></small>
            <?php endif; ?>
            <?php if ($existingSubstitution['response'] && $existingSubstitution['response']['decision'] === 'accepted'): ?>
                &nbsp;·&nbsp; Customer chose: <strong><?= e($existingSubstitution['response']['chosen_product_name']) ?></strong>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!$hasPending): ?>
        <!-- Substitution request form -->
        <form method="POST" action="<?= e(route_url('admin-substitution-create')) ?>"
              id="sub-form-<?= (int)$order['id'] ?>"
              data-order-id="<?= (int)$order['id'] ?>"
              data-item-name="<?= e($order['item_name']) ?>"
              data-item-price="<?= e($order['grand_total'] ?? 0) ?>">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">

            <div class="form-grid" style="grid-template-columns:1fr 1fr;gap:0.8rem;">
                <label style="grid-column:span 1;">
                    <span style="font-size:0.82rem;font-weight:600;">Unavailable Item</span>
                    <input type="text" name="original_item"
                           value="<?= e($order['item_name']) ?>"
                           placeholder="Original item name" required
                           style="width:100%;margin-top:0.25rem;">
                </label>

                <label style="grid-column:span 1;">
                    <span style="font-size:0.82rem;font-weight:600;">Reason for Substitution</span>
                    <input type="text" name="reason"
                           placeholder="e.g. Out of stock, damaged stock"
                           style="width:100%;margin-top:0.25rem;">
                </label>
            </div>

            <!-- Smart substitute suggestions -->
            <div style="margin-top:1rem;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.6rem;">
                    <span style="font-size:0.82rem;font-weight:600;">Substitute Products</span>
                    <button type="button"
                            class="button button-secondary"
                            style="font-size:0.78rem;padding:0.3rem 0.8rem;"
                            onclick="loadSubstituteSuggestions(<?= (int)$order['id'] ?>)">
                        ✨ Auto-suggest
                    </button>
                </div>

                <!-- Suggestions grid (populated via JS) -->
                <div id="suggestions-<?= (int)$order['id'] ?>"
                     style="display:none;margin-bottom:0.8rem;padding:0.8rem;background:rgba(99,102,241,0.04);border:1.5px dashed rgba(99,102,241,0.3);border-radius:8px;">
                    <p style="font-size:0.8rem;color:var(--muted);margin:0 0 0.5rem;">Select products to add as substitutes:</p>
                    <div id="suggestions-grid-<?= (int)$order['id'] ?>"
                         style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:0.6rem;">
                    </div>
                </div>

                <!-- Selected substitute items list -->
                <div id="selected-items-<?= (int)$order['id'] ?>" style="display:flex;flex-direction:column;gap:0.5rem;"></div>

                <button type="button"
                        onclick="addManualItem(<?= (int)$order['id'] ?>)"
                        style="margin-top:0.5rem;font-size:0.8rem;color:#6366f1;background:none;border:none;cursor:pointer;padding:0.2rem 0;text-decoration:underline;">
                    + Add manually
                </button>
            </div>

            <div style="margin-top:1rem;">
                <button type="submit" class="button" style="background:linear-gradient(135deg,#6366f1,#818cf8);">
                    📤 Send Substitution Request to Customer
                </button>
            </div>
        </form>
        <?php else: ?>
        <div style="padding:0.6rem 0;color:var(--muted);font-size:0.87rem;">
            ⏳ Waiting for customer to respond. You can send a new request after they respond, or when the current request times out.
        </div>
        <?php endif; ?>
    </div>
</details>

<?php /* Inline JS is shared once per page — see admin_substitution_js.php partial */ ?>
