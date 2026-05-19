<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\Validator;
use App\Models\User;
use App\Services\OtpService;

class AuthController
{
    private OtpService $otpService;

    public function __construct(?OtpService $otpService = null)
    {
        $this->otpService = $otpService ?? new OtpService();
    }

    // ── Customer login page ───────────────────────────────────────────────────

    public function showLogin(): void
    {
        render('auth/login', ['title' => 'Login']);
    }

    // ── Email + Password login (customers only) ───────────────────────────────

    public function login(): void
    {
        if (!$this->verifyCsrf()) {
            Flash::set('error', 'Invalid request token. Please try again.');
            redirect(route_url('login'));
        }

        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');
        set_old_input($_POST);

        if (!Validator::email($email) || !Validator::required($password)) {
            Flash::set('error', 'Please enter a valid email and password.');
            redirect(route_url('login'));
        }

        // Drivers may not have an email at all, but if they do, block email login
        $candidateUser = User::findByEmail($email);
        if ($candidateUser && $candidateUser['role'] === 'driver') {
            Flash::set('error', 'Drivers must log in using phone number and OTP.');
            redirect(route_url('driver-login'));
        }

        if (!Auth::attempt($email, $password)) {
            Flash::set('error', 'Incorrect email or password.');
            redirect(route_url('login'));
        }

        Flash::set('success', 'Welcome back. You are now logged in.');
        redirect(route_url('dashboard'));
    }

    // ── OTP: Send ─────────────────────────────────────────────────────────────
    // Handles both customer (?role=customer) and driver (?role=driver).
    // Always responds with JSON — called via AJAX fetch().
    // CSRF accepted from either POST body _token OR X-CSRF-Token header.

    public function sendOtp(): void
    {
        if (!$this->verifyCsrf()) {
            $this->json(['success' => false, 'message' => 'Security token mismatch. Reload the page and try again.']);
        }

        $phone   = trim($_POST['phone'] ?? '');
        $forRole = trim($_POST['role']  ?? 'customer');

        // ── Validate phone format
        if (!Validator::phone($phone)) {
            $this->json(['success' => false, 'message' => 'Enter a valid 10–15 digit phone number.']);
        }

        // ── Look up account
        $user = User::findByPhone($phone);
        if (!$user) {
            // Give role-specific messaging so drivers know clearly what's wrong
            $msg = ($forRole === 'driver')
                ? 'No driver account found with this phone number. Contact your admin.'
                : 'No account found with this phone number.';
            $this->json(['success' => false, 'message' => $msg]);
        }

        // ── Role guards
        if ($forRole === 'driver' && $user['role'] !== 'driver') {
            $this->json(['success' => false, 'message' => 'This phone number is not registered as a driver account.']);
        }
        if ($forRole === 'customer' && $user['role'] === 'driver') {
            $this->json(['success' => false, 'message' => 'Driver accounts must use the Driver Login page.']);
        }
        if ($user['role'] === 'admin') {
            $this->json(['success' => false, 'message' => 'Admin accounts cannot use phone login.']);
        }

        // ── Generate OTP and attempt delivery
        try {
            $otp = User::generateOtp((int) $user['id']);
        } catch (\RuntimeException $e) {
            // Missing migration — give a clear, actionable message
            $this->json([
                'success' => false,
                'message' => 'Server configuration error: ' . $e->getMessage(),
            ]);
        }

        $sent = $this->otpService->send($phone, $otp);
        if (!$sent) {
            $this->json(['success' => false, 'message' => 'Failed to send OTP. Please try again in a moment.']);
        }

        // ── Tell JS whether a dev banner is available this render cycle
        // The dev banner cannot appear on the same page load as the AJAX call
        // (the page was already rendered). We pass the OTP back in the JSON
        // response ONLY in simulate mode so the JS can inject the banner inline.
        $devOtp = null;
        $provider = config('sms_provider') ?? 'simulate';
        if ($provider === 'simulate' || $provider === '' || $provider === null) {
            $devOtp = $otp;
        }

        $this->json([
            'success' => true,
            'message' => 'OTP sent to ' . $phone . '.',
            'dev_otp' => $devOtp,   // null in production; JS shows banner only when set
        ]);
    }

    // ── OTP: Verify — Customer ────────────────────────────────────────────────

    public function verifyOtp(): void
    {
        if (!$this->verifyCsrf()) {
            Flash::set('error', 'Invalid request token. Please try again.');
            redirect(route_url('login'));
        }

        $phone = trim($_POST['phone'] ?? '');
        $otp   = trim($_POST['otp']   ?? '');

        if (!$phone || !$otp) {
            Flash::set('error', 'Phone number and OTP are required.');
            redirect(route_url('login'));
        }

        try {
            $result = User::verifyOtpDetailed($phone, $otp);
        } catch (\RuntimeException $e) {
            Flash::set('error', 'Server configuration error: ' . $e->getMessage());
            redirect(route_url('login'));
        }

        if (!$result['ok']) {
            Flash::set('error', $this->otpErrorMessage($result['reason']));
            redirect(route_url('login'));
        }

        $user = $result['user'];

        if ($user['role'] === 'driver') {
            Flash::set('error', 'Driver accounts must use the Driver Login page.');
            redirect(route_url('driver-login'));
        }
        if ($user['role'] === 'admin') {
            Flash::set('error', 'Admin accounts cannot use phone login.');
            redirect(route_url('login'));
        }

        Auth::login($user);
        Flash::set('success', 'Welcome back, ' . $user['name'] . '!');
        redirect(route_url('dashboard'));
    }

    // ── Driver login page ─────────────────────────────────────────────────────

    public function showDriverLogin(): void
    {
        render('auth/driver_login', ['title' => 'Driver Login']);
    }

    // ── OTP: Verify — Driver ──────────────────────────────────────────────────

    public function verifyDriverOtp(): void
    {
        if (!$this->verifyCsrf()) {
            Flash::set('error', 'Invalid request token. Please try again.');
            redirect(route_url('driver-login'));
        }

        $phone = trim($_POST['phone'] ?? '');
        $otp   = trim($_POST['otp']   ?? '');

        if (!$phone || !$otp) {
            Flash::set('error', 'Phone number and OTP are required.');
            redirect(route_url('driver-login'));
        }

        try {
            $result = User::verifyOtpDetailed($phone, $otp);
        } catch (\RuntimeException $e) {
            Flash::set('error', 'Server configuration error: ' . $e->getMessage());
            redirect(route_url('driver-login'));
        }

        if (!$result['ok']) {
            Flash::set('error', $this->otpErrorMessage($result['reason'], 'driver'));
            redirect(route_url('driver-login'));
        }

        $user = $result['user'];

        if ($user['role'] !== 'driver') {
            Flash::set('error', 'This phone number is not registered as a driver.');
            redirect(route_url('driver-login'));
        }

        Auth::login($user);
        Flash::set('success', 'Welcome, ' . $user['name'] . '. You are now logged in.');
        redirect(route_url('driver-dashboard'));
    }

    // ── Register ──────────────────────────────────────────────────────────────

    public function showRegister(): void
    {
        render('auth/register', ['title' => 'Register']);
    }

    public function register(): void
    {
        if (!$this->verifyCsrf()) {
            Flash::set('error', 'Invalid request token. Please try again.');
            redirect(route_url('register'));
        }

        $name            = trim($_POST['name']             ?? '');
        $email           = trim($_POST['email']            ?? '');
        $phone           = trim($_POST['phone']            ?? '');
        $password        = trim($_POST['password']         ?? '');
        $confirmPassword = trim($_POST['confirm_password'] ?? '');

        set_old_input($_POST);

        $errors = [];

        if (!Validator::required($name))    { $errors[] = 'Full Name is required.'; }
        if (!Validator::required($email))   { $errors[] = 'Email is required.'; }
        elseif (!Validator::email($email))  { $errors[] = 'Email format is invalid.'; }
        if (!Validator::phone($phone))      { $errors[] = 'Phone number must be 10–15 digits.'; }
        if (!Validator::required($password)){ $errors[] = 'Password is required.'; }
        elseif (!Validator::strongPassword($password)) {
            $errors[] = 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.';
        }
        if (!Validator::required($confirmPassword)) { $errors[] = 'Confirm Password is required.'; }
        elseif ($password !== $confirmPassword)     { $errors[] = 'Passwords do not match.'; }

        if (Validator::required($email) && User::findByEmail($email)) {
            $errors[] = 'An account with this email already exists.';
        }
        if (Validator::phone($phone) && User::findByPhone($phone)) {
            $errors[] = 'An account with this phone number already exists.';
        }

        if ($errors !== []) {
            Flash::set('error', implode(' ', $errors));
            redirect(route_url('register'));
        }

        $adminEmail = config('admin_email');
        if ($adminEmail && strtolower($email) === strtolower($adminEmail)) {
            Flash::set('error', 'This email address cannot be used for registration.');
            redirect(route_url('register'));
        }

        User::create([
            'name'     => $name,
            'email'    => $email,
            'phone'    => $phone,
            'password' => $password,
            'role'     => 'customer',
            'dob'      => trim($_POST['dob'] ?? '') ?: null,
        ]);

        Auth::attempt($email, $password);
        Flash::set('success', 'Account created successfully. Welcome!');
        redirect(route_url('dashboard'));
    }

    // ── Logout ────────────────────────────────────────────────────────────────

    public function logout(): void
    {
        Auth::logout();
        Flash::set('success', 'You have been logged out.');
        redirect(route_url('home'));
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Accept CSRF token from POST body _token OR X-CSRF-Token request header.
     * This makes AJAX fetch() calls work without needing to re-embed the token
     * in the JS string — the JS reads it from a <meta> tag instead.
     */
    private function verifyCsrf(): bool
    {
        $token = $_POST['_token']
              ?? $_SERVER['HTTP_X_CSRF_TOKEN']
              ?? null;
        return verify_csrf_token($token);
    }

    /**
     * Turn a verifyOtpDetailed reason code into a user-facing message.
     */
    private function otpErrorMessage(string $reason, string $role = 'customer'): string
    {
        return match ($reason) {
            'not_found' => $role === 'driver'
                ? 'No driver account found with this phone number. Contact your admin.'
                : 'No account found with this phone number.',
            'no_otp'    => 'No OTP was requested for this number. Please click "Send OTP" first.',
            'expired'   => 'Your OTP has expired (valid for 5 minutes). Please request a new one.',
            'mismatch'  => 'Incorrect OTP. Please check the code and try again.',
            default     => 'OTP verification failed. Please request a new code.',
        };
    }

    /** Send a JSON response and halt. */
    private function json(array $data): never
    {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
