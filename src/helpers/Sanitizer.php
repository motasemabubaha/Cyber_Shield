<?php
declare(strict_types=1);

/**
 * Input Sanitizer - XSS Prevention & Data Validation
 * 
 * Provides methods to sanitize and validate user input
 * before processing or display.
 * 
 * @package CyberShield\Helpers
 */
class Sanitizer
{
    /**
     * Sanitize a string for safe HTML output.
     * 
     * @param string|null $input Raw input string
     * @return string Sanitized string
     */
    public static function html(?string $input): string
    {
        if ($input === null) {
            return '';
        }
        return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Sanitize and validate an email address.
     * 
     * @param string|null $email Raw email input
     * @return string|false Sanitized email or false if invalid
     */
    public static function email(?string $email): string|false
    {
        if ($email === null) {
            return false;
        }
        $sanitized = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
        return filter_var($sanitized, FILTER_VALIDATE_EMAIL) ?: false;
    }

    /**
     * Sanitize an integer value.
     * 
     * @param mixed $value Raw value
     * @return int Sanitized integer
     */
    public static function int(mixed $value): int
    {
        return intval($value);
    }

    /**
     * Sanitize a string by trimming whitespace.
     * 
     * @param string|null $input Raw input
     * @return string Trimmed and sanitized string
     */
    public static function string(?string $input): string
    {
        if ($input === null) {
            return '';
        }
        return trim(strip_tags($input));
    }

    /**
     * Validate username format (3-30 chars, alphanumeric + underscore).
     * 
     * @param string $username The username to validate
     * @return bool True if valid
     */
    public static function isValidUsername(string $username): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username);
    }

    /**
     * Validate password strength (min 8 chars, at least 1 number and 1 letter).
     * 
     * @param string $password The password to validate
     * @return bool True if valid
     */
    public static function isValidPassword(string $password): bool
    {
        if (strlen($password) < 8) {
            return false;
        }
        if (!preg_match('/[A-Za-z]/', $password)) {
            return false;
        }
        if (!preg_match('/[0-9]/', $password)) {
            return false;
        }
        return true;
    }

    /**
     * Validate a slug format.
     * 
     * @param string $slug The slug to validate
     * @return bool True if valid slug format
     */
    public static function isValidSlug(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug);
    }

    /**
     * Sanitize a URL for safe use.
     * 
     * @param string|null $url Raw URL
     * @return string|false Sanitized URL or false if invalid
     */
    public static function url(?string $url): string|false
    {
        if ($url === null) {
            return false;
        }
        return filter_var(trim($url), FILTER_SANITIZE_URL) ?: false;
    }

    /**
     * Get a sanitized value from $_POST.
     * 
     * @param string $key     The POST key
     * @param mixed  $default Default value if key not found
     * @return mixed Sanitized value
     */
    public static function post(string $key, mixed $default = ''): mixed
    {
        if (!isset($_POST[$key])) {
            return $default;
        }
        if (is_string($_POST[$key])) {
            return trim($_POST[$key]);
        }
        return $_POST[$key];
    }

    /**
     * Get a sanitized value from $_GET.
     * 
     * @param string $key     The GET key
     * @param mixed  $default Default value if key not found
     * @return mixed Sanitized value
     */
    public static function get(string $key, mixed $default = ''): mixed
    {
        if (!isset($_GET[$key])) {
            return $default;
        }
        if (is_string($_GET[$key])) {
            return trim($_GET[$key]);
        }
        return $_GET[$key];
    }
}
