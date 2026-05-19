<section class="auth-shell">
    <div class="auth-card">

        <a class="login-back" href="<?= e(route_url('home')) ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 12H5M12 19l-7-7 7-7"/>
            </svg>
            Back to home
        </a>

        <div class="driver-badge">🚗 Driver Portal</div>

        <h1>Driver Login</h1>
        <p class="muted">Enter your registered phone number to receive a one-time code.</p>

        <div class="security-note">
            🔒 <span>Drivers authenticate via <strong>phone + OTP only</strong>.
            Password login is disabled for driver accounts.</span>
        </div>

        <!-- ── Step 1: Phone entry ── -->
        <div class="otp-step active" id="step-phone">
            <div class="form-grid">
                <label for="driver-phone-input">
                    <span>Registered Phone Number</span>
                    <input type="tel" id="driver-phone-input"
                           placeholder="10-digit mobile number"
                           maxlength="15" inputmode="numeric" autocomplete="tel">
                </label>

                <button class="button" type="button" id="btn-send-otp">
                    Send OTP
                </button>

                <!-- Error shown inline below the button -->
                <p id="send-error" class="otp-inline-error" aria-live="polite"></p>
            </div>
        </div>

        <!-- ── Step 2: OTP entry ── -->
        <div class="otp-step" id="step-otp">
            <form method="POST"
                  action="<?= e(route_url('driver-verify-otp')) ?>"
                  class="form-grid"
                  id="driver-otp-form">

                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="phone"  id="hidden-phone">

                <p class="muted otp-sent-notice">
                    OTP sent to <strong id="otp-phone-display"></strong>
                </p>

                <!-- Dev banner — injected here by JS when simulate mode is active -->
                <div id="dev-otp-banner" class="dev-otp-hint" style="display:none;"></div>

                <label for="otp-code-input">
                    <span>Enter 6-digit OTP</span>
                    <input type="text" name="otp" id="otp-code-input"
                           placeholder="••••••"
                           maxlength="6" inputmode="numeric"
                           pattern="\d{6}" autocomplete="one-time-code"
                           required>
                </label>

                <div class="otp-action-row">
                    <button class="button" type="submit" id="btn-verify-otp">
                        Verify &amp; Login
                    </button>
                    <button class="button button-ghost" type="button" id="btn-resend-otp">
                        Resend OTP
                    </button>
                    <button class="button button-secondary" type="button" id="btn-change-phone">
                        ← Change Number
                    </button>
                </div>

                <p id="verify-error" class="otp-inline-error" aria-live="polite"></p>
            </form>
        </div>

        <p class="form-footnote">
            Not a driver?
            <a href="<?= e(route_url('login')) ?>">Customer Login</a>
        </p>
    </div>
</section>

<script>
(function () {
    'use strict';

    // ── DOM refs ──────────────────────────────────────────────────────────────
    var stepPhone    = document.getElementById('step-phone');
    var stepOtp      = document.getElementById('step-otp');
    var phoneInput   = document.getElementById('driver-phone-input');
    var hiddenPhone  = document.getElementById('hidden-phone');
    var phoneDisplay = document.getElementById('otp-phone-display');
    var otpInput     = document.getElementById('otp-code-input');
    var devBanner    = document.getElementById('dev-otp-banner');
    var sendErr      = document.getElementById('send-error');
    var verifyErr    = document.getElementById('verify-error');

    var btnSend      = document.getElementById('btn-send-otp');
    var btnResend    = document.getElementById('btn-resend-otp');
    var btnChange    = document.getElementById('btn-change-phone');

    // ── Read CSRF token from meta tag (never stale between AJAX calls) ────────
    function getCsrf() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    // ── Show/hide error messages ──────────────────────────────────────────────
    function showError(el, msg) {
        el.textContent = msg;
        el.style.display = msg ? 'block' : 'none';
    }
    function clearErrors() {
        showError(sendErr, '');
        showError(verifyErr, '');
    }

    // ── Transition between steps ──────────────────────────────────────────────
    function goToOtpStep(phone) {
        hiddenPhone.value         = phone;
        phoneDisplay.textContent  = phone;
        stepPhone.classList.remove('active');
        stepOtp.classList.add('active');
        otpInput.value = '';
        otpInput.focus();
    }

    function goToPhoneStep() {
        stepOtp.classList.remove('active');
        stepPhone.classList.add('active');
        devBanner.style.display = 'none';
        devBanner.innerHTML     = '';
        clearErrors();
        phoneInput.focus();
    }

    // ── Show dev OTP banner (simulate mode only) ──────────────────────────────
    function showDevBanner(otp) {
        if (!otp) { devBanner.style.display = 'none'; return; }
        devBanner.innerHTML =
            '🛠 <strong>Dev Mode — OTP:</strong> <code style="font-size:1.1em;letter-spacing:0.1em">' +
            otp + '</code><br>' +
            '<span style="font-size:0.78rem;">No SMS API configured. OTP also written to PHP error_log.</span>';
        devBanner.style.display = 'block';
    }

    // ── Core: send OTP via fetch ──────────────────────────────────────────────
    function sendOtp(phone, onSuccess) {
        clearErrors();
        btnSend.disabled    = true;
        btnResend.disabled  = true;
        btnSend.textContent = 'Sending…';

        fetch('index.php?page=send-otp', {
            method: 'POST',
            headers: {
                'Content-Type':  'application/x-www-form-urlencoded',
                'X-CSRF-Token':  getCsrf()   // ← read from meta, never stale
            },
            body: 'phone=' + encodeURIComponent(phone) + '&role=driver'
        })
        .then(function (r) {
            // If response is not JSON (e.g. PHP fatal, redirect) surface it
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
                showError(sendErr, data.message || 'Could not send OTP. Please try again.');
            }
        })
        .catch(function (err) {
            showError(sendErr, err.message || 'Network error. Please check your connection and try again.');
        })
        .finally(function () {
            btnSend.disabled    = false;
            btnResend.disabled  = false;
            btnSend.textContent = 'Send OTP';
        });
    }

    // ── Validate phone client-side ────────────────────────────────────────────
    function validatePhone(phone) {
        if (!/^\d{10,15}$/.test(phone)) {
            showError(sendErr, 'Please enter a valid 10–15 digit phone number (digits only).');
            phoneInput.focus();
            return false;
        }
        return true;
    }

    // ── Event: Send OTP button ────────────────────────────────────────────────
    btnSend.addEventListener('click', function () {
        var phone = phoneInput.value.trim();
        if (!validatePhone(phone)) return;
        sendOtp(phone, function (devOtp) {
            goToOtpStep(phone);
            showDevBanner(devOtp);
        });
    });

    // ── Event: Resend OTP button ──────────────────────────────────────────────
    btnResend.addEventListener('click', function () {
        var phone = hiddenPhone.value.trim();
        if (!phone) { goToPhoneStep(); return; }
        sendOtp(phone, function (devOtp) {
            showDevBanner(devOtp);
            otpInput.value = '';
            otpInput.focus();
            // Brief visual confirmation
            btnResend.textContent = 'Sent ✓';
            setTimeout(function () { btnResend.textContent = 'Resend OTP'; }, 2000);
        });
    });

    // ── Event: Change number ──────────────────────────────────────────────────
    btnChange.addEventListener('click', goToPhoneStep);

    // ── Event: Enter on phone input ───────────────────────────────────────────
    phoneInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); btnSend.click(); }
    });

    // ── Event: OTP form submit — client-side validation ───────────────────────
    document.getElementById('driver-otp-form').addEventListener('submit', function (e) {
        var otp = otpInput.value.trim();
        if (!/^\d{4,6}$/.test(otp)) {
            e.preventDefault();
            showError(verifyErr, 'Please enter the 4–6 digit code from your SMS.');
            otpInput.focus();
        }
    });

    // ── Auto-focus phone input on load ────────────────────────────────────────
    phoneInput.focus();

})();
</script>
