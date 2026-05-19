<?php

namespace App\Services;

/**
 * OtpService — sends OTP codes via SMS API or falls back to log simulation.
 *
 * To enable real SMS, set in config.php:
 *   'sms_provider' => 'fast2sms',          // or 'twilio'
 *   'fast2sms_api_key' => 'YOUR_KEY',
 *   'twilio_sid'       => 'YOUR_SID',
 *   'twilio_token'     => 'YOUR_TOKEN',
 *   'twilio_from'      => '+1234567890',
 */
class OtpService
{
    /**
     * Send an OTP to the given phone number.
     * Returns true on success (or simulated success), false on hard failure.
     */
    public function send(string $phone, string $otp): bool
    {
        $provider = config('sms_provider') ?? 'simulate';

        return match ($provider) {
            'fast2sms' => $this->sendFast2Sms($phone, $otp),
            'twilio'   => $this->sendTwilio($phone, $otp),
            default    => $this->simulate($phone, $otp),
        };
    }

    // ── Fast2SMS ─────────────────────────────────────────────────────────────

    private function sendFast2Sms(string $phone, string $otp): bool
    {
        $apiKey = config('fast2sms_api_key') ?? '';
        if (!$apiKey) {
            return $this->simulate($phone, $otp);
        }

        $url = 'https://www.fast2sms.com/dev/bulkV2';
        $payload = http_build_query([
            'authorization' => $apiKey,
            'route'         => 'otp',
            'variables_values' => $otp,
            'flash'         => '0',
            'numbers'       => $phone,
        ]);

        $ctx = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => 10,
            ],
        ]);

        $result = @file_get_contents($url, false, $ctx);
        if ($result === false) {
            error_log("[OTP] Fast2SMS request failed for {$phone}");
            return false;
        }

        $json = json_decode($result, true);
        if (isset($json['return']) && $json['return'] === true) {
            return true;
        }

        error_log("[OTP] Fast2SMS error: " . ($json['message'] ?? $result));
        return false;
    }

    // ── Twilio ────────────────────────────────────────────────────────────────

    private function sendTwilio(string $phone, string $otp): bool
    {
        $sid   = config('twilio_sid')   ?? '';
        $token = config('twilio_token') ?? '';
        $from  = config('twilio_from')  ?? '';

        if (!$sid || !$token || !$from) {
            return $this->simulate($phone, $otp);
        }

        $url  = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";
        $body = "Your SMART Delivery OTP is: {$otp}. Valid for 5 minutes. Do not share.";

        $payload = http_build_query([
            'From' => $from,
            'To'   => '+91' . ltrim($phone, '0'),
            'Body' => $body,
        ]);

        $ctx = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Authorization: Basic " . base64_encode("{$sid}:{$token}") . "\r\n"
                           . "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => 10,
            ],
        ]);

        $result = @file_get_contents($url, false, $ctx);
        if ($result === false) {
            error_log("[OTP] Twilio request failed for {$phone}");
            return false;
        }

        $json = json_decode($result, true);
        if (isset($json['sid'])) {
            return true;
        }

        error_log("[OTP] Twilio error: " . ($json['message'] ?? $result));
        return false;
    }

    // ── Simulation (no API configured) ───────────────────────────────────────

    private function simulate(string $phone, string $otp): bool
    {
        // Write to PHP error_log — visible in server logs / php-fpm log.
        error_log("[OTP SIMULATION] Phone: {$phone} → OTP: {$otp} (valid 5 min)");

        // NOTE: we no longer use $_SESSION['__dev_otp'] here.
        // The OTP is returned in the JSON response from sendOtp() so the JS
        // can render it inline without a page reload, and without risking
        // it appearing on the wrong page if the session persists.

        return true;
    }
}
