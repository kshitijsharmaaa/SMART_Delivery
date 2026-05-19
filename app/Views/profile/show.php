<section class="page-header">
    <div>
        <p class="eyebrow">Account</p>
        <h1>My Profile</h1>
        <p class="muted">Keep your delivery details up to date for faster checkout.</p>
    </div>
    <a class="button button-secondary" href="<?= e(route_url('dashboard')) ?>">← Dashboard</a>
</section>

<section class="info-card" style="max-width:560px;">
    <form method="POST" action="<?= e(route_url('profile-update')) ?>" class="form-grid two-columns">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

        <!-- Name (read-only display) -->
        <label class="full-width">
            <span>Full Name</span>
            <input type="text" value="<?= e($currentUser['name'] ?? '') ?>" disabled
                   style="background:var(--bg-soft);color:var(--muted);cursor:not-allowed;">
            <small style="color:var(--muted);font-size:0.78rem;">Contact support to change your name.</small>
        </label>

        <!-- Phone -->
        <label class="full-width">
            <span>Phone Number</span>
            <input type="tel" name="phone"
                   value="<?= e(old('phone', $currentUser['phone'] ?? '')) ?>"
                   placeholder="+91 XXXXX XXXXX" required>
        </label>

        <!-- Date of Birth -->
        <label>
            <span>Date of Birth</span>
            <input type="date" name="dob"
                   value="<?= e(old('dob', $currentUser['dob'] ?? '')) ?>"
                   max="<?= date('Y-m-d', strtotime('-10 years')) ?>">
            <small style="color:var(--muted);font-size:0.78rem;">Used for birthday discounts.</small>
        </label>

        <!-- Delivery Address (the key field for checkout) -->
        <label class="full-width">
            <span>
                Delivery Address <span style="color:var(--red,#ef4444);">*</span>
            </span>
            <textarea name="delivery_address" rows="3" required
                      placeholder="Flat no., Building, Street, Area, City — PIN"
            ><?= e(old('delivery_address', $currentUser['delivery_address'] ?? '')) ?></textarea>
            <small style="color:var(--muted);font-size:0.78rem;">
                This address is auto-used at checkout. You can change it per order.
            </small>
        </label>

        <div class="full-width button-row">
            <button class="button" type="submit">Save Changes</button>
            <a class="button button-secondary" href="<?= e(route_url('dashboard')) ?>">Cancel</a>
        </div>
    </form>
</section>
