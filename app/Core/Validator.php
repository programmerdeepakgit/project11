<?php
namespace App\Core;

class Validator
{
    public static function isIndianMobile(string $mobile): bool
    {
        $clean = preg_replace('/[\s\-\+]/', '', $mobile);
        if (strlen($clean) === 12 && strpos($clean, '91') === 0) {
            $clean = substr($clean, 2);
        } elseif (strlen($clean) === 11 && strpos($clean, '0') === 0) {
            $clean = substr($clean, 1);
        }
        return (bool) preg_match('/^[6-9]\d{9}$/', $clean);
    }

    public static function normalizeMobile(string $mobile): string
    {
        $clean = preg_replace('/\D/', '', $mobile);
        if (strlen($clean) === 12 && strpos($clean, '91') === 0) {
            $clean = substr($clean, 2);
        } elseif (strlen($clean) === 11 && strpos($clean, '0') === 0) {
            $clean = substr($clean, 1);
        }
        return $clean;
    }

    public static function isValidEmail(?string $email): bool
    {
        if ($email === null || trim($email) === '') {
            return true; // optional unless required separately
        }
        return (bool) filter_var(trim($email), FILTER_VALIDATE_EMAIL);
    }

    public static function isValidUrl(?string $url): bool
    {
        if ($url === null || trim($url) === '') {
            return false;
        }
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }

    public static function isValidDate(string $date): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}
