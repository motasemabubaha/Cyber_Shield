<?php
declare(strict_types=1);

/**
 * Auth Helper - Session & Authentication Management
 * 
 * Provides CSRF token generation/validation, session checks,
 * and role-based access control.
 * 
 * @package CyberShield\Helpers
 */
class Auth
{
    /**
     * Check if user is authenticated. Redirects to login if not.
     * 
     * @return void
     */
    public static function check(): void
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . APP_URL . '/login');
            exit;
        }
    }

    /**
     * Check if current user is an admin. Redirects to dashboard if not.
     * 
     * @return void
     */
    public static function isAdmin(): void
    {
        self::check();
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header('Location: ' . APP_URL . '/dashboard');
            exit;
        }
    }

    /**
     * Get the current authenticated user's ID.
     * 
     * @return int|null User ID or null if not authenticated
     */
    public static function userId(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    /**
     * Get the current authenticated user's username.
     * 
     * @return string|null Username or null if not authenticated
     */
    public static function username(): ?string
    {
        return $_SESSION['username'] ?? null;
    }

    /**
     * Get the current user's role.
     * 
     * @return string|null Role or null if not authenticated
     */
    public static function role(): ?string
    {
        return $_SESSION['role'] ?? null;
    }

    /**
     * Check if user is logged in (without redirect).
     * 
     * @return bool True if user is authenticated
     */
    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['user_id']);
    }

    /**
     * Generate a new CSRF token and store in session.
     * 
     * @return string The generated CSRF token
     */
    public static function generateCsrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        return $token;
    }

    /**
     * Get the current CSRF token, generating one if needed.
     * 
     * @return string The CSRF token
     */
    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            return self::generateCsrfToken();
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate a submitted CSRF token against the session token.
     * 
     * @param string|null $token The token to validate
     * @return bool True if token is valid
     */
    public static function validateCsrfToken(?string $token): bool
    {
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Output a hidden CSRF input field for forms.
     * 
     * @return string HTML hidden input element
     */
    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::csrfToken() . '">';
    }

    /**
     * Destroy the current session and redirect to login.
     * 
     * @return void
     */
    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        header('Location: ' . APP_URL . '/login');
        exit;
    }

    /**
     * Set a flash message in session.
     * 
     * @param string $type    Message type (success, error, warning, info)
     * @param string $message The message content
     * @return void
     */
    public static function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    /**
     * Get and clear the flash message.
     * 
     * @return array|null Flash message array or null
     */
    public static function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
