<?php

namespace App\Models;

use App\Core\Database;

class User
{
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'INSERT INTO users (name, email, phone, password_hash, role, dob)
             VALUES (:name, :email, :phone, :password_hash, :role, :dob)'
        );

        $email = $data['email'] ?? null;
        if ($email !== null && trim($email) === '') {
            $email = null;
        }

        $dob = (!empty($data['dob']) && $data['role'] !== 'driver' && $data['role'] !== 'admin')
            ? $data['dob']
            : null;

        $statement->execute([
            'name'          => $data['name'],
            'email'         => $email,
            'phone'         => $data['phone'] ?? null,
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role'          => $data['role'] ?? 'customer',
            'dob'           => $dob,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public static function findById(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM users WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public static function findByPhone(string $phone): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM users WHERE phone = :phone LIMIT 1'
        );
        $statement->execute(['phone' => $phone]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    /**
     * Verify that the OTP columns exist in the users table.
     * Throws a RuntimeException with a clear message if the migration has not been run.
     */
    private static function assertOtpColumnsExist(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'otp_code'");
        if ($stmt->rowCount() === 0) {
            throw new \RuntimeException(
                "OTP columns are missing from the users table. "
                . "Please run database/otp_migration.sql on your MySQL database. "
                . "Example: SOURCE database/otp_migration.sql;"
            );
        }
        $checked = true;
    }

    /**
     * Generate and store a 6-digit OTP for the given user.
     * Expires in 5 minutes. Returns the OTP code.
     */
    public static function generateOtp(int $userId): string
    {
        self::assertOtpColumnsExist();

        $otp     = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = date('Y-m-d H:i:s', time() + 300);

        $rows = Database::connection()->prepare(
            'UPDATE users SET otp_code = :otp, otp_expires_at = :expires WHERE id = :id'
        )->execute(['otp' => $otp, 'expires' => $expires, 'id' => $userId]);

        return $otp;
    }

    /**
     * Verify OTP for a given phone number.
     *
     * Returns an array with:
     *   ['ok' => true,  'user' => [...]]          on success
     *   ['ok' => false, 'reason' => 'not_found']  no account for that phone
     *   ['ok' => false, 'reason' => 'no_otp']     no OTP was generated
     *   ['ok' => false, 'reason' => 'expired']    OTP window passed
     *   ['ok' => false, 'reason' => 'mismatch']   wrong code entered
     */
    public static function verifyOtpDetailed(string $phone, string $otp): array
    {
        self::assertOtpColumnsExist();

        $user = self::findByPhone($phone);
        if (!$user) {
            return ['ok' => false, 'reason' => 'not_found'];
        }

        if (empty($user['otp_code'])) {
            return ['ok' => false, 'reason' => 'no_otp'];
        }

        if (empty($user['otp_expires_at']) || strtotime($user['otp_expires_at']) < time()) {
            return ['ok' => false, 'reason' => 'expired'];
        }

        if ($user['otp_code'] !== trim($otp)) {
            return ['ok' => false, 'reason' => 'mismatch'];
        }

        // Success — mark verified, clear OTP fields
        Database::connection()->prepare(
            'UPDATE users SET phone_verified = 1, otp_code = NULL, otp_expires_at = NULL WHERE id = :id'
        )->execute(['id' => $user['id']]);

        $user['phone_verified'] = 1;
        $user['otp_code']       = null;
        $user['otp_expires_at'] = null;

        return ['ok' => true, 'user' => $user];
    }

    /**
     * Legacy wrapper — kept so nothing else breaks.
     * Returns the user array on success, null on any failure.
     */
    public static function verifyOtp(string $phone, string $otp): ?array
    {
        $result = self::verifyOtpDetailed($phone, $otp);
        return $result['ok'] ? $result['user'] : null;
    }

    public static function countByRole(string $role): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM users WHERE role = :role'
        );
        $statement->execute(['role' => $role]);
        return (int) $statement->fetchColumn();
    }

    public static function allByRole(string $role): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, name, email, phone, phone_verified, created_at FROM users WHERE role = :role ORDER BY name'
        );
        $statement->execute(['role' => $role]);
        return $statement->fetchAll();
    }

    public static function firstByRole(string $role): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM users WHERE role = :role ORDER BY id LIMIT 1'
        );
        $statement->execute(['role' => $role]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    /**
     * Check if today is this user's birthday (day + month match).
     */
    public static function isBirthday(array $user): bool
    {
        if (empty($user['dob'])) {
            return false;
        }
        $today = date('m-d');
        $dob   = date('m-d', strtotime($user['dob']));
        return $today === $dob;
    }

    /**
     * Mark the birthday discount as used for this user.
     */
    public static function markBirthdayDiscountUsed(int $userId): void
    {
        Database::connection()->prepare(
            'UPDATE users SET birthday_discount_used = 1 WHERE id = :id'
        )->execute(['id' => $userId]);
    }

    /**
     * Reset birthday discount used flag (call on year change cron or after DOB month passes).
     */
    public static function resetBirthdayDiscounts(): void
    {
        Database::connection()->exec(
            'UPDATE users SET birthday_discount_used = 0 WHERE birthday_discount_used = 1'
        );
    }

    /**
     * Customers with birthday today — for admin dashboard widget.
     */
    public static function todayBirthdays(): array
    {
        try {
            $stmt = Database::connection()->prepare(
                "SELECT id, name, email, phone, dob
                 FROM users
                 WHERE role = 'customer'
                   AND dob IS NOT NULL
                   AND DATE_FORMAT(dob, '%m-%d') = DATE_FORMAT(CURDATE(), '%m-%d')
                 ORDER BY name"
            );
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\PDOException) {
            return [];
        }
    }

    /**
     * Save or update the customer's delivery address.
     */
    public static function updateDeliveryAddress(int $userId, string $address): void
    {
        Database::connection()->prepare(
            'UPDATE users SET delivery_address = :addr WHERE id = :id'
        )->execute(['addr' => trim($address), 'id' => $userId]);
    }

    /**
     * Update basic profile fields: name, phone, delivery_address.
     * Only updates fields that are present in $data (partial update safe).
     */
    public static function updateProfile(int $userId, array $data): void
    {
        $sets   = [];
        $params = ['id' => $userId];

        if (array_key_exists('name', $data) && trim($data['name']) !== '') {
            $sets[]         = 'name = :name';
            $params['name'] = trim($data['name']);
        }
        if (array_key_exists('phone', $data) && trim($data['phone']) !== '') {
            $sets[]          = 'phone = :phone';
            $params['phone'] = trim($data['phone']);
        }
        if (array_key_exists('delivery_address', $data)) {
            $sets[]                      = 'delivery_address = :delivery_address';
            $params['delivery_address']  = trim($data['delivery_address']);
        }
        if (array_key_exists('dob', $data)) {
            $sets[]        = 'dob = :dob';
            $params['dob'] = $data['dob'] ?: null;
        }

        if (empty($sets)) {
            return;
        }

        Database::connection()->prepare(
            'UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = :id'
        )->execute($params);
    }
}
