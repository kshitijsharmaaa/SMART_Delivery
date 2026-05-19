<?php

namespace App\Core;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host    = config('db.host')    ?? '127.0.0.1';
        $port    = config('db.port')    ?? '3306';
        $name    = config('db.name')    ?? '';
        $charset = config('db.charset') ?? 'utf8mb4';
        $user    = config('db.username') ?? 'root';
        $pass    = config('db.password') ?? '';

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";

        try {
            self::$connection = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            self::abort($e, $host, $port, $name, $user);
        }

        return self::$connection;
    }

    // ── Diagnostics ───────────────────────────────────────────────────────────

    /** @codeCoverageIgnore */
    private static function abort(
        PDOException $e,
        string $host,
        string $port,
        string $dbName,
        string $user
    ): never {
        http_response_code(500);

        $code = (string) $e->getCode();
        $msg  = $e->getMessage();

        // Map common PDO error codes to actionable hints
        $hint = match (true) {
            str_contains($msg, 'could not find driver')
                => "The <strong>PHP PDO MySQL extension</strong> is not installed or not enabled.<br>"
                 . "On Ubuntu/Debian: <code>sudo apt install php-mysql</code> then restart Apache/Nginx.<br>"
                 . "On Windows (XAMPP/WAMP): uncomment <code>extension=pdo_mysql</code> in php.ini.",

            str_contains($msg, 'Connection refused') || str_contains($msg, "Can't connect")
                => "MySQL is not running or is refusing connections on <strong>{$host}:{$port}</strong>.<br>"
                 . "Start MySQL: <code>sudo service mysql start</code>",

            str_contains($msg, 'Unknown database') || str_contains($msg, "database \"{$dbName}\"")
                => "The database <strong>{$dbName}</strong> does not exist.<br>"
                 . "Create it: <code>CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;</code><br>"
                 . "Then import: <code>SOURCE database/schema.sql;</code> and run all migrations.",

            str_contains($msg, 'Access denied')
                => "MySQL rejected the credentials for user <strong>{$user}</strong>.<br>"
                 . "Check <code>db.username</code> and <code>db.password</code> in <code>app/Config/config.php</code>.",

            str_contains($msg, 'No such file') || str_contains($msg, 'socket')
                => "Cannot reach MySQL socket. Try changing <code>db.host</code> from "
                 . "<code>localhost</code> to <code>127.0.0.1</code> in <code>app/Config/config.php</code>.",

            default
                => "PDO error [{$code}]: " . htmlspecialchars($msg, ENT_QUOTES),
        };

        $cfg = htmlspecialchars(
            "host={$host}  port={$port}  dbname={$dbName}  user={$user}",
            ENT_QUOTES
        );

        echo <<<HTML
        <!doctype html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Database Connection Error</title>
            <style>
                body { font-family: system-ui, sans-serif; background:#fafafa; color:#111; margin:0; padding:3rem; }
                .box { max-width:680px; margin:auto; background:#fff; border:1px solid #e5e7eb;
                       border-radius:12px; padding:2rem 2.5rem; }
                h1   { color:#dc2626; font-size:1.3rem; margin-top:0; }
                .cfg { font-size:0.82rem; background:#f3f4f6; padding:0.6rem 1rem;
                       border-radius:6px; font-family:monospace; margin:1rem 0; }
                .hint { line-height:1.7; }
                code { background:#f3f4f6; padding:0.1em 0.35em; border-radius:4px;
                       font-size:0.88em; }
                a    { color:#2563eb; }
            </style>
        </head>
        <body>
        <div class="box">
            <h1>⚠ Database Connection Failed</h1>
            <div class="cfg">{$cfg}</div>
            <p class="hint">{$hint}</p>
            <hr style="border:none;border-top:1px solid #e5e7eb;margin:1.5rem 0;">
            <p style="font-size:0.84rem;color:#6b7280;">
                Edit <code>app/Config/config.php</code> to update your database settings,
                then <a href="javascript:location.reload()">reload this page</a>.
            </p>
        </div>
        </body>
        </html>
        HTML;

        exit;
    }
}
