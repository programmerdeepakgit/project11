<?php
namespace App\Core;

class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $token = null): bool
    {
        $submitted = $token ?? ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        if ($submitted === '' || $sessionToken === '') {
            return false;
        }
        return hash_equals($sessionToken, $submitted);
    }

    public static function requireValid(): void
    {
        if (!self::verify()) {
            http_response_code(403);
            die('Invalid or expired security token (CSRF). Please refresh and try again.');
        }
    }
}
