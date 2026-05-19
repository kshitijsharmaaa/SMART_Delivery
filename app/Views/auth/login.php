<section class="auth-shell">
    <div class="auth-card">

        <a class="login-back" href="<?= e(route_url('home')) ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 12H5M12 19l-7-7 7-7"/>
            </svg>
            Back to home
        </a>

        <h1>Welcome back</h1>
        <p class="muted">Sign in to continue shopping.</p>

        <!-- Tab switcher -->
        <div class="login-tabs" role="tablist">
            <button class="login-tab active" type="button" data-tab="email" role="tab">
                📧 Login with Email
            </button>
            <button class="login-tab" type="button" data-tab="phone" role="tab">
                📱 Login with Phone
            </button>
        </div>

        <!-- ── Email + Password Panel ── -->
        <div class="login-panel active" id="panel-email">
            <form method="POST" action="<?= e(route_url('login')) ?>" class="form-grid">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

                <label>
                    <span>Email</span>
                    <input type="email" name="email"
                           value="<?= e(old('email')) ?>"
                           required autofocus
                           placeholder="you@example.com"
                           autocomplete="email">
                </label>

                <label>
                    <span>Password</span>
                    <input type="password" name="password"
                           required placeholder="••••••••"
                           autocomplete="current-password">
                </label>

                <button class="button" type="submit">Sign In</button>
            </form>
        </div>

        <!-- ── Phone + OTP Panel ── -->
        <div class="login-panel" id="panel-phone">

            <!-- Step 1: Enter phone -->
            <div class="otp-step active" id="cust-step-phone">
                <div class="form-grid">
                    <label for="cust-phone-input">
                        <span>Phone Number</span>
                        <input type="tel" id="cust-phone-input"
                               placeholder="10-digit mobile number"
                               maxlength="15" inputmode="numeric"
                               autocomplete="tel">
                    </label>
                    <button class="button" type="button" id="cust-btn-send">Send OTP</button>
                    <p id="cust-send-error" class="otp-inline-error" aria-live="polite"></p>
                </div>
            </div>

            <!-- Step 2: Enter OTP -->
            <div class="otp-step" id="cust-step-otp">
                <form method="POST"
                      action="<?= e(route_url('verify-otp')) ?>"
                      class="form-grid"
                      id="cust-otp-form">

                    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="phone" id="cust-hidden-phone">

                    <p class="muted otp-sent-notice">
                        OTP sent to <strong id="cust-phone-display"></strong>
                    </p>

                    <!-- Dev banner — injected by JS when simulate mode active -->
                    <div id="cust-dev-banner" class="dev-otp-hint" style="display:none;"></div>

                    <label for="cust-otp-input">
                        <span>Enter 6-digit OTP</span>
                        <input type="text" name="otp" id="cust-otp-input"
                               placeholder="••••••"
                               maxlength="6" inputmode="numeric"
                               pattern="\d{6}"
                               autocomplete="one-time-code"
                               required>
                    </label>

                    <div class="otp-action-row">
                        <button class="button" type="submit">Verify &amp; Sign In</button>
                        <button class="button button-ghost" type="button" id="cust-btn-resend">Resend OTP</button>
                        <button class="button button-secondary" type="button" id="cust-btn-change">← Change Phone</button>
                    </div>

                    <p id="cust-verify-error" class="otp-inline-error" aria-live="polite"></p>
                </form>
            </div>
        </div><!-- /#panel-phone -->

        <p class="form-footnote">
            Driver? <a href="<?= e(route_url('driver-login')) ?>">Driver Login →</a>
        </p>
        <p class="form-footnote">
            New here? <a href="<?= e(route_url('register')) ?>">Create an account</a>.
        </p>
    </div>
</section>

<script>
(function () {
    'use strict';

    // ── CSRF from meta (always fresh) ─────────────────────────────────────────
    function getCsrf() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute('content') : '';
    }

    // ── Tab switching ─────────────────────────────────────────────────────────
    document.querySelectorAll('.login-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            document.querySelectorAll('.login-tab').forEach(function(t) { t.classList.remove('active'); });
            document.querySelectorAll('.login-panel').forEach(function(p) { p.classList.remove('active'); });
            tab.classList.add('active');
            document.getElementById('panel-' + tab.dataset.tab).classList.add('active');
        });
    });

    // ── Helpers ───────────────────────────────────────────────────────────────
    function showError(el, msg) {
        el.textContent    = msg;
        el.style.display  = msg ? 'block' : 'none';
    }

    function showDevBanner(el, otp) {
        if (!otp) { el.style.display = 'none'; return; }
        el.innerHTML =
            '🛠 <strong>Dev Mode — OTP:</strong> ' +
            '<code style="font-size:1.1em;letter-spacing:0.1em">' + otp + '</code><br>' +
            '<span style="font-size:0.78rem;">No SMS API configured. OTP also in PHP error_log.</span>';
        el.style.display = 'block';
    }

    // ── Core send via fetch ───────────────────────────────────────────────────
    function sendCustomerOtp(phone, onSuccess) {
        var sendBtn   = document.getElementById('cust-btn-send');
        var resendBtn = document.getElementById('cust-btn-resend');
        var errEl     = document.getElementById('cust-send-error');

        showError(errEl, '');
        sendBtn.disabled   = true;
        resendBtn.disabled = true;
        sendBtn.textContent = 'Sending…';

        fetch('index.php?page=send-otp', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': getCsrf()
            },
            body: 'phone=' + encodeURIComponent(phone) + '&role=customer'
        })
        .then(function (r) {
            var ct = r.headers.get('Content-Type') || '';
            if (!ct.includes('application/json')) {
                throw new Error('Unexpected server response (HTTP ' + r.status + '). Check PHP logs.');
            }
            return r.json();
        })
        .then(function (data) {
            if (data.success) {
                onSuccess(data.dev_otp || null);
            } else {
                showError(errEl, data.message || 'Could not send OTP. Please try again.');
            }
        })
        .catch(function (err) {
            showError(errEl, err.message || 'Network error. Please try again.');
        })
        .finally(function () {
            sendBtn.disabled   = false;
            resendBtn.disabled = false;
            sendBtn.textContent = 'Send OTP';
        });
    }

    // ── Wire up customer OTP flow ─────────────────────────────────────────────
    var custPhoneInput  = document.getElementById('cust-phone-input');
    var custStepPhone   = document.getElementById('cust-step-phone');
    var custStepOtp     = document.getElementById('cust-step-otp');
    var custHiddenPhone = document.getElementById('cust-hidden-phone');
    var custPhoneDisp   = document.getElementById('cust-phone-display');
    var custDevBanner   = document.getElementById('cust-dev-banner');
    var custOtpInput    = document.getElementById('cust-otp-input');

    function goToCustOtpStep(phone, devOtp) {
        custHiddenPhone.value       = phone;
        custPhoneDisp.textContent   = phone;
        custStepPhone.classList.remove('active');
        custStepOtp.classList.add('active');
        custOtpInput.value = '';
        custOtpInput.focus();
        showDevBanner(custDevBanner, devOtp);
    }

    function goToCustPhoneStep() {
        custStepOtp.classList.remove('active');
        custStepPhone.classList.add('active');
        custDevBanner.style.display = 'none';
        showError(document.getElementById('cust-send-error'), '');
        custPhoneInput.focus();
    }

    document.getElementById('cust-btn-send').addEventListener('click', function () {
        var phone = custPhoneInput.value.trim();
        if (!/^\d{10,15}$/.test(phone)) {
            showError(document.getElementById('cust-send-error'),
                      'Please enter a valid 10–15 digit phone number.');
            return;
        }
        sendCustomerOtp(phone, function (devOtp) { goToCustOtpStep(phone, devOtp); });
    });

    document.getElementById('cust-btn-resend').addEventListener('click', function () {
        var phone = custHiddenPhone.value.trim();
        if (!phone) { goToCustPhoneStep(); return; }
        var btn = document.getElementById('cust-btn-resend');
        sendCustomerOtp(phone, function (devOtp) {
            showDevBanner(custDevBanner, devOtp);
            custOtpInput.value = '';
            custOtpInput.focus();
            btn.textContent = 'Sent ✓';
            setTimeout(function () { btn.textContent = 'Resend OTP'; }, 2000);
        });
    });

    document.getElementById('cust-btn-change').addEventListener('click', goToCustPhoneStep);

    custPhoneInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); document.getElementById('cust-btn-send').click(); }
    });

    document.getElementById('cust-otp-form').addEventListener('submit', function (e) {
        if (!/^\d{4,6}$/.test(custOtpInput.value.trim())) {
            e.preventDefault();
            showError(document.getElementById('cust-verify-error'),
                      'Please enter the 4–6 digit code sent to your phone.');
            custOtpInput.focus();
        }
    });

})();
</script>
