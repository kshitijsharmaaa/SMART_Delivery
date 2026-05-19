<section class="page-header">
    <div>
        <p class="eyebrow">Admin › Coupons › Report</p>
        <h1>Usage Report: <span style="font-family:monospace;"><?= e($coupon['code']) ?></span></h1>
        <p class="muted">
            <?= e(\App\Models\Coupon::typeLabel($coupon['type'])) ?> ·
            <?= e(\App\Models\Coupon::summaryLabel($coupon)) ?> ·
            <?= $totalUses ?> total use<?= $totalUses !== 1 ? 's' : '' ?>
            <?= $coupon['usage_limit'] ? ' of ' . $coupon['usage_limit'] . ' allowed' : '' ?>
        </p>
    </div>
    <a class="button button-secondary" href="<?= e(route_url('admin-coupons')) ?>">← Coupons</a>
</section>

<?php if (empty($usages)): ?>
<section class="info-card" style="text-align:center;padding:2rem;">
    <p class="muted">No usage recorded yet for this coupon.</p>
</section>
<?php else: ?>
<section class="info-card" style="padding:0;overflow:hidden;">
    <table style="width:100%;border-collapse:collapse;font-size:0.87rem;">
        <thead>
            <tr style="background:var(--bg-soft);">
                <th style="padding:0.7rem 1rem;text-align:left;font-weight:700;">#</th>
                <th style="padding:0.7rem 1rem;text-align:left;font-weight:700;">Customer</th>
                <th style="padding:0.7rem 1rem;text-align:left;font-weight:700;">Order</th>
                <th style="padding:0.7rem 1rem;text-align:left;font-weight:700;">Order Total</th>
                <th style="padding:0.7rem 1rem;text-align:left;font-weight:700;">Used At</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($usages as $i => $u): ?>
        <tr style="border-top:1px solid var(--line);">
            <td style="padding:0.6rem 1rem;"><?= $i + 1 ?></td>
            <td style="padding:0.6rem 1rem;">
                <strong><?= e($u['customer_name']) ?></strong><br>
                <small style="color:var(--muted);"><?= e($u['customer_phone'] ?? '') ?></small>
            </td>
            <td style="padding:0.6rem 1rem;">
                <?= $u['order_number'] ? '<code>' . e($u['order_number']) . '</code>' : '<span class="muted">—</span>' ?>
            </td>
            <td style="padding:0.6rem 1rem;">
                <?= $u['order_total'] ? '₹' . number_format((float)$u['order_total'], 2) : '—' ?>
            </td>
            <td style="padding:0.6rem 1rem;"><?= e(date('d M Y, h:i A', strtotime($u['used_at']))) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endif; ?>
