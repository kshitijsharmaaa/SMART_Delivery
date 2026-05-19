<section class="page-header">
    <div>
        <p class="eyebrow">Help & Support</p>
        <h1>My Support Tickets</h1>
        <p class="muted">Submit a query or complaint and track the status of your requests.</p>
    </div>
    <a class="button button-secondary" href="<?= e(route_url('dashboard')) ?>">← Dashboard</a>
</section>

<section class="grid-section two-up" style="align-items:start;">

    <!-- New ticket form -->
    <section class="info-card">
        <div class="section-head"><h2>Submit a Query or Complaint</h2></div>
        <form method="POST" action="<?= e(route_url('support-store')) ?>" class="form-grid" style="margin-top:0.5rem;">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

            <label>
                <span>Related Order (Optional)</span>
                <select name="order_id">
                    <option value="">Not related to an order</option>
                    <?php foreach ($orders as $o): ?>
                        <option value="<?= (int)$o['id'] ?>"><?= e($o['order_number']) ?> — <?= e($o['item_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                <span>Subject <span style="color:var(--red)">*</span></span>
                <input type="text" name="subject" value="<?= e(old('subject')) ?>" required placeholder="e.g. Wrong item delivered">
            </label>

            <label>
                <span>Message <span style="color:var(--red)">*</span></span>
                <textarea name="message" rows="5" required placeholder="Describe your issue in detail..."><?= e(old('message')) ?></textarea>
            </label>

            <div>
                <button class="button" type="submit">Submit Ticket</button>
            </div>
        </form>
    </section>

    <!-- Ticket list -->
    <div>
        <?php if (!$tickets): ?>
            <section class="info-card">
                <p class="muted">You have no support tickets yet.</p>
            </section>
        <?php endif; ?>

        <?php
        $statusColors = [
            'open'        => 'badge-red',
            'in_progress' => 'badge-gold',
            'resolved'    => 'badge-green',
            'closed'      => 'badge-slate',
        ];
        ?>

        <?php foreach ($tickets as $ticket): ?>
        <section class="info-card" style="margin-bottom:1rem;">
            <div class="section-head" style="margin-bottom:0.5rem;">
                <div>
                    <strong><?= e($ticket['subject']) ?></strong>
                    <?php if ($ticket['order_number']): ?>
                        <br><small class="muted">Order: <?= e($ticket['order_number']) ?></small>
                    <?php endif; ?>
                </div>
                <span class="badge <?= e($statusColors[$ticket['status']] ?? 'badge-slate') ?>">
                    <?= e(ucfirst(str_replace('_', ' ', $ticket['status']))) ?>
                </span>
            </div>

            <p style="margin:0 0 0.5rem;font-size:0.9rem;color:var(--muted);">
                Submitted <?= e(format_datetime($ticket['created_at'])) ?>
            </p>

            <p style="margin:0 0 0.8rem;font-size:0.92rem;white-space:pre-line;"><?= e($ticket['message']) ?></p>

            <?php if ($ticket['admin_reply']): ?>
                <div style="padding:0.8rem;background:rgba(47,125,72,0.07);border-radius:var(--radius-sm);border:1px solid rgba(47,125,72,0.18);">
                    <p style="margin:0 0 0.3rem;font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:var(--green);">
                        Admin Reply · <?= e(format_datetime($ticket['replied_at'])) ?>
                    </p>
                    <p style="margin:0;font-size:0.92rem;white-space:pre-line;"><?= e($ticket['admin_reply']) ?></p>
                </div>
            <?php else: ?>
                <p class="muted" style="font-size:0.85rem;margin:0;">Awaiting admin response…</p>
            <?php endif; ?>
        </section>
        <?php endforeach; ?>
    </div>

</section>
