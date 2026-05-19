<section class="page-header">
    <div>
        <p class="eyebrow">Admin › Staff</p>
        <h1>Delivery Drivers</h1>
        <p class="muted">Manage driver accounts. Drivers log in via <strong>phone + OTP only</strong>.</p>
    </div>
    <a class="button" href="<?= e(route_url('admin-driver-create')) ?>">+ Add Driver</a>
</section>

<section class="info-card" style="padding:0;overflow:hidden;">
    <div class="responsive-table">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Phone Verified</th>
                    <th>Email</th>
                    <th>Joined</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$drivers): ?>
                <tr><td colspan="6" class="muted" style="text-align:center;padding:2rem;">
                    No driver accounts yet. <a href="<?= e(route_url('admin-driver-create')) ?>">Add the first driver.</a>
                </td></tr>
            <?php endif; ?>
            <?php foreach ($drivers as $d): ?>
                <tr>
                    <td><?= (int) $d['id'] ?></td>
                    <td><strong><?= e($d['name']) ?></strong></td>
                    <td>
                        <?php if ($d['phone']): ?>
                            <code style="font-size:0.88rem;"><?= e($d['phone']) ?></code>
                        <?php else: ?>
                            <span style="color:var(--red);font-size:0.82rem;">⚠ No phone — cannot log in</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($d['phone_verified'] ?? false): ?>
                            <span style="color:var(--green);font-weight:600;font-size:0.82rem;">✓ Verified</span>
                        <?php else: ?>
                            <span style="color:var(--muted);font-size:0.82rem;">Unverified</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($d['email'] ?? '—') ?></td>
                    <td><?= e(format_datetime($d['created_at'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
