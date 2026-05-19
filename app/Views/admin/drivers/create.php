<section class="page-header">
    <div>
        <p class="eyebrow">Admin › Drivers</p>
        <h1>Add Driver Account</h1>
        <p class="muted">Create a new delivery driver. Drivers log in <strong>exclusively via phone + OTP</strong> — no password login.</p>
    </div>
    <a class="button button-secondary" href="<?= e(route_url('admin-drivers')) ?>">← Back to Drivers</a>
</section>

<section class="info-card" style="max-width:640px;">
    <div style="display:flex;align-items:flex-start;gap:0.6rem;padding:0.8rem 1rem;background:rgba(96,165,250,0.08);border:1px solid #bfdbfe;border-radius:10px;margin-bottom:1.4rem;font-size:0.85rem;color:var(--blue);line-height:1.5;">
        🔒 <span>Drivers authenticate using <strong>phone number + OTP only</strong>. A phone number is <strong>required</strong>. The password field below is for internal record-keeping only — drivers will never use it to log in.</span>
    </div>

    <form method="POST" action="<?= e(route_url('admin-driver-store')) ?>" class="form-grid two-columns">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

        <label class="full-width">
            <span>Full Name <span style="color:var(--red)">*</span></span>
            <input type="text" name="name" value="<?= e(old('name')) ?>" required placeholder="e.g. Rahul Sharma">
        </label>

        <label>
            <span>Phone Number <span style="color:var(--red)">*</span></span>
            <input type="tel" name="phone" value="<?= e(old('phone')) ?>" required
                   placeholder="10-digit mobile number" inputmode="numeric" maxlength="15">
            <small class="muted">Used for OTP login. Must be unique.</small>
        </label>

        <label>
            <span>Email</span>
            <input type="email" name="email" value="<?= e(old('email')) ?>"
                   placeholder="optional@example.com">
            <small class="muted">Optional — for records only.</small>
        </label>

        <label class="full-width">
            <span>Password <span style="color:var(--red)">*</span></span>
            <input type="password" name="password" required>
            <small class="muted">Required internally. Not used for driver login (OTP only).</small>
        </label>

        <div class="full-width button-row">
            <button class="button" type="submit">Create Driver Account</button>
            <a class="button button-secondary" href="<?= e(route_url('admin-drivers')) ?>">Cancel</a>
        </div>
    </form>
</section>
