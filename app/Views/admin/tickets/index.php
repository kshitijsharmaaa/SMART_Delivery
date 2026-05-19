<section class="page-header">
    <div>
        <p class="eyebrow">Admin › Support</p>
        <h1>Support Tickets</h1>
        <p class="muted">Review and respond to customer queries and complaints.</p>
    </div>
    <a class="button button-secondary" href="<?= e(route_url('admin-dashboard')) ?>">← Admin Dashboard</a>
</section>

<?php if (!$tickets): ?>
    <section class="info-card">
        <p class="muted">No support tickets yet. All clear! 🎉</p>
    </section>
<?php endif; ?>

<?php foreach ($tickets as $ticket): ?>
<?php
    $statusColors = [
        'open'        => 'badge-red',
        'in_progress' => 'badge-gold',
        'resolved'    => 'badge-green',
        'closed'      => 'badge-slate',
    ];
    $statusColor = $statusColors[$ticket['status']] ?? 'badge-slate';
?>
<section class="info-card" style="margin-bottom:1.2rem;">
    <div class="section-head">
        <div>
            <h2 style="margin:0 0 0.2rem;"><?= e($ticket['subject']) ?></h2>
            <p class="muted" style="margin:0;">
                From: <strong><?= e($ticket['customer_name']) ?></strong>
                (<?= e($ticket['customer_email']) ?>)
                <?php if ($ticket['order_number']): ?>
                    · Order: <strong><?= e($ticket['order_number']) ?></strong>
                <?php endif; ?>
                · <small><?= e(format_datetime($ticket['created_at'])) ?></small>
            </p>
        </div>
        <span class="badge <?= e($statusColor) ?>"><?= e(ucfirst(str_replace('_', ' ', $ticket['status']))) ?></span>
    </div>

    <div style="margin:1rem 0;padding:1rem;background:var(--bg-soft);border-radius:var(--radius-sm);border:1px solid var(--line);">
        <p style="margin:0;white-space:pre-line;"><?= e($ticket['message']) ?></p>
    </div>

    <?php if ($ticket['admin_reply']): ?>
        <div style="margin-bottom:1rem;padding:1rem;background:rgba(47,125,72,0.07);border-radius:var(--radius-sm);border:1px solid rgba(47,125,72,0.2);">
            <p class="muted" style="margin:0 0 0.4rem;font-size:0.82rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;">Admin Reply · <?= e(format_datetime($ticket['replied_at'])) ?></p>
            <p style="margin:0;white-space:pre-line;"><?= e($ticket['admin_reply']) ?></p>
        </div>
    <?php endif; ?>

    <?php if (!in_array($ticket['status'], ['resolved', 'closed'], true)): ?>
    <form method="POST" action="<?= e(route_url('admin-ticket-reply')) ?>" class="form-grid two-columns" style="margin-top:0.5rem;">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="ticket_id" value="<?= (int)$ticket['id'] ?>">

        <label class="full-width">
            <span>Your Reply</span>
            <textarea name="admin_reply" rows="3" required placeholder="Type your response to the customer..."></textarea>
        </label>

        <label>
            <span>Update Status</span>
            <select name="status">
                <option value="in_progress" <?= $ticket['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                <option value="resolved">Resolved</option>
                <option value="closed">Closed</option>
            </select>
        </label>

        <div style="display:flex;align-items:flex-end;">
            <button class="button" type="submit">Send Reply</button>
        </div>
    </form>
    <?php else: ?>
        <p class="muted" style="font-size:0.85rem;margin-top:0.5rem;">This ticket is <?= e($ticket['status']) ?>.</p>
    <?php endif; ?>
</section>
<?php endforeach; ?>
