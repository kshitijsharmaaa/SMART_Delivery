<section class="page-header">
    <div>
        <p class="eyebrow">Admin › Marketing</p>
        <h1>Manage Coupons</h1>
        <p class="muted">Create, edit, activate and track all discount coupons.</p>
    </div>
    <a class="button" href="<?= e(route_url('admin-coupon-create')) ?>">+ New Coupon</a>
</section>

<?php if (empty($coupons)): ?>
<section class="info-card" style="text-align:center;padding:2.5rem;">
    <p style="font-size:1.5rem;">🎟️</p>
    <p class="muted">No coupons yet. Create your first one above.</p>
</section>
<?php else: ?>
<section class="info-card" style="padding:0;overflow:hidden;">
    <table style="width:100%;border-collapse:collapse;font-size:0.88rem;">
        <thead>
            <tr style="background:var(--bg-soft);text-align:left;">
                <th style="padding:0.7rem 1rem;font-weight:700;">Code</th>
                <th style="padding:0.7rem 1rem;font-weight:700;">Type</th>
                <th style="padding:0.7rem 1rem;font-weight:700;">Value</th>
                <th style="padding:0.7rem 1rem;font-weight:700;">Min Order</th>
                <th style="padding:0.7rem 1rem;font-weight:700;">Valid To</th>
                <th style="padding:0.7rem 1rem;font-weight:700;">Status</th>
                <th style="padding:0.7rem 1rem;font-weight:700;">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($coupons as $c): ?>
        <?php
            $isExpired = $c['valid_to'] < date('Y-m-d');
            $rowBg = $isExpired ? '#fef2f2' : ($c['active'] ? '' : '#f9fafb');
        ?>
        <tr style="border-top:1px solid var(--line);background:<?= $rowBg ?>;">
            <td style="padding:0.65rem 1rem;">
                <strong style="font-family:monospace;font-size:0.95rem;letter-spacing:.05em;">
                    <?= e($c['code']) ?>
                </strong>
                <?php if ($c['is_birthday']): ?>
                    <span style="font-size:0.7rem;background:rgba(192,132,252,0.12);color:var(--purple);border-radius:4px;padding:0.1rem 0.4rem;margin-left:0.3rem;">🎂 Birthday</span>
                <?php endif; ?>
                <?php if (!empty($c['description'])): ?>
                    <br><small style="color:var(--muted);"><?= e($c['description']) ?></small>
                <?php endif; ?>
            </td>
            <td style="padding:0.65rem 1rem;"><?= e(\App\Models\Coupon::typeLabel($c['type'])) ?></td>
            <td style="padding:0.65rem 1rem;font-weight:700;">
                <?= $c['type'] === 'percent' ? (int)$c['value'].'%' : ($c['type'] === 'free_delivery' ? 'FREE' : '₹'.(int)$c['value']) ?>
                <?php if ($c['max_discount']): ?>
                    <br><small class="muted">Max ₹<?= (int)$c['max_discount'] ?></small>
                <?php endif; ?>
            </td>
            <td style="padding:0.65rem 1rem;">₹<?= number_format((float)$c['min_order_amount'], 0) ?></td>
            <td style="padding:0.65rem 1rem;<?= $isExpired ? 'color:#ef4444;' : '' ?>">
                <?= date('d M Y', strtotime($c['valid_to'])) ?>
                <?= $isExpired ? '<br><small>⚠ Expired</small>' : '' ?>
            </td>
            <td style="padding:0.65rem 1rem;">
                <form method="POST" action="<?= e(route_url('admin-coupon-toggle')) ?>" style="display:inline;">
                    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" style="
                        border:none;cursor:pointer;font-size:0.78rem;font-weight:700;
                        padding:0.2rem 0.7rem;border-radius:999px;
                        background:<?= $c['active'] ? 'rgba(74,222,128,0.12)' : 'rgba(248,113,113,0.12)' ?>;
                        color:<?= $c['active'] ? '#15803d' : '#dc2626' ?>;
                    "><?= $c['active'] ? '✓ Active' : '✗ Inactive' ?></button>
                </form>
            </td>
            <td style="padding:0.65rem 1rem;">
                <div style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                    <a href="<?= e(route_url('admin-coupon-edit', ['id' => $c['id']])) ?>"
                       style="font-size:0.78rem;padding:0.2rem 0.7rem;border-radius:6px;background:var(--accent);color:#fff;text-decoration:none;font-weight:600;">Edit</a>
                    <a href="<?= e(route_url('admin-coupon-report', ['id' => $c['id']])) ?>"
                       style="font-size:0.78rem;padding:0.2rem 0.7rem;border-radius:6px;background:#e0e7ff;color:#3730a3;text-decoration:none;font-weight:600;">Report</a>
                    <form method="POST" action="<?= e(route_url('admin-coupon-delete')) ?>"
                          onsubmit="return confirm('Delete coupon <?= e($c['code']) ?>?');">
                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <button type="submit" style="font-size:0.78rem;padding:0.2rem 0.7rem;border-radius:6px;background:rgba(248,113,113,0.12);color:var(--red);border:none;cursor:pointer;font-weight:600;">Delete</button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endif; ?>
