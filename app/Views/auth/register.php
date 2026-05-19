<?php $user = current_user(); ?>
<section class="auth-shell">
    <div class="auth-card wide-card">
        <h1>Create Account</h1>
        <p class="muted">
            <?php if (!$user): ?>
                The first registered user automatically becomes the <strong>admin</strong>. All subsequent registrations create <strong>customer</strong> accounts.
                Drivers are created by the admin from the <em>Drivers</em> panel.
            <?php else: ?>
                Register a new customer account.
            <?php endif; ?>
        </p>

        <form method="POST" action="<?= e(route_url('register')) ?>" class="form-grid two-columns">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

            <label>
                <span>Full Name</span>
                <input type="text" name="name" value="<?= e(old('name')) ?>" required>
            </label>

            <label>
                <span>Phone <span style="color:var(--red)">*</span></span>
                <input type="tel" name="phone" value="<?= e(old('phone')) ?>" required
                       inputmode="numeric" maxlength="15" placeholder="10-digit mobile number">
                <small class="muted">Required for OTP login. Digits only, 10–15 numbers.</small>
            </label>

            <label>
                <span>Email</span>
                <input type="email" name="email" value="<?= e(old('email')) ?>" required>
            </label>

            <label>
                <span>Password</span>
                <input type="password" name="password" required>
                <small class="muted">
                    Min 8 chars with uppercase, lowercase, number &amp; special character.
                </small>
            </label>

            <label class="full-width">
                <span>Confirm Password</span>
                <input type="password" name="confirm_password" required>
            </label>

            <label>
                <span>Date of Birth <span style="color:var(--red)">*</span></span>
                <input type="date" name="dob" value="<?= e(old('dob')) ?>"
                       max="<?= date('Y-m-d', strtotime('-10 years')) ?>"
                       min="<?= date('Y-m-d', strtotime('-100 years')) ?>">
                <small class="muted">Used for birthday offers. Required for customers.</small>
            </label>

            <div class="full-width">
                <button class="button" type="submit">Create Account</button>
            </div>
        </form>

        <p style="margin-top:1.2rem;text-align:center;" class="muted">
            Already have an account? <a href="<?= e(route_url('login')) ?>">Log in</a>
            &nbsp;|&nbsp; <a href="<?= e(route_url('driver-login')) ?>">Driver Login</a>
        </p>
    </div>
</section>
