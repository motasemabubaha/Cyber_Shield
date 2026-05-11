<?php
declare(strict_types=1);

/**
 * Auth Controller - Registration, Login, Logout
 * @package CyberShield\Controllers
 */
class AuthController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /** Show login form */
    public function showLogin(): void
    {
        if (Auth::isLoggedIn()) {
            header('Location: ' . APP_URL . '/dashboard');
            exit;
        }
        $csrfToken = Auth::csrfToken();
        require APP_ROOT . '/src/views/auth/login.php';
    }

    /** Process login */
    public function processLogin(): void
    {
        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? null)) {
            Auth::setFlash('error', 'Invalid security token. Please try again.');
            header('Location: ' . APP_URL . '/login');
            exit;
        }

        $login = Sanitizer::post('login');
        $password = Sanitizer::post('password');

        if (empty($login) || empty($password)) {
            Auth::setFlash('error', 'Please enter your email/username and password.');
            header('Location: ' . APP_URL . '/login');
            exit;
        }

        $user = $this->userModel->findByLogin($login);

        if (!$user) {
            Auth::setFlash('error', 'Invalid credentials.');
            header('Location: ' . APP_URL . '/login');
            exit;
        }

        // Check if account is locked
        if ($this->userModel->isLocked($user)) {
            $unlockTime = date('H:i', strtotime($user['locked_until']));
            Auth::setFlash('error', "Account locked due to too many failed attempts. Try again after {$unlockTime}.");
            header('Location: ' . APP_URL . '/login');
            exit;
        }

        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            $this->userModel->incrementLoginAttempts((int) $user['id']);
            $attempts = (int) $user['login_attempts'] + 1;

            if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                $this->userModel->lockAccount((int) $user['id']);
                Auth::setFlash('error', 'Account locked for ' . LOGIN_LOCK_MINUTES . ' minutes due to too many failed attempts.');
            } else {
                $remaining = MAX_LOGIN_ATTEMPTS - $attempts;
                Auth::setFlash('error', "Invalid credentials. {$remaining} attempts remaining.");
            }
            header('Location: ' . APP_URL . '/login');
            exit;
        }

        // Success - regenerate session and set variables
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        $this->userModel->resetLoginAttempts((int) $user['id']);

        Auth::setFlash('success', 'Welcome back, ' . Sanitizer::html($user['username']) . '!');
        header('Location: ' . APP_URL . '/dashboard');
        exit;
    }

    /** Show registration form */
    public function showRegister(): void
    {
        if (Auth::isLoggedIn()) {
            header('Location: ' . APP_URL . '/dashboard');
            exit;
        }
        $csrfToken = Auth::csrfToken();
        require APP_ROOT . '/src/views/auth/register.php';
    }

    /** Process registration */
    public function processRegister(): void
    {
        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? null)) {
            Auth::setFlash('error', 'Invalid security token.');
            header('Location: ' . APP_URL . '/register');
            exit;
        }

        $username = Sanitizer::post('username');
        $email = Sanitizer::post('email');
        $password = Sanitizer::post('password');
        $confirmPassword = Sanitizer::post('confirm_password');

        $errors = [];

        // Validate username
        if (!Sanitizer::isValidUsername($username)) {
            $errors[] = 'Username must be 3-30 characters (letters, numbers, underscores).';
        }

        // Validate email
        $cleanEmail = Sanitizer::email($email);
        if ($cleanEmail === false) {
            $errors[] = 'Please enter a valid email address.';
        }

        // Validate password
        if (!Sanitizer::isValidPassword($password)) {
            $errors[] = 'Password must be at least 8 characters with at least 1 letter and 1 number.';
        }

        // Confirm passwords match
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        // Check duplicates
        if (empty($errors)) {
            if ($this->userModel->findByUsername($username)) {
                $errors[] = 'Username already taken.';
            }
            if ($cleanEmail && $this->userModel->findByEmail($cleanEmail)) {
                $errors[] = 'Email already registered.';
            }
        }

        if (!empty($errors)) {
            $_SESSION['register_errors'] = $errors;
            $_SESSION['register_old'] = ['username' => $username, 'email' => $email];
            header('Location: ' . APP_URL . '/register');
            exit;
        }

        // Create user
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $userId = $this->userModel->create($username, (string) $cleanEmail, $hash);

        // Initialize progress for all modules
        $progress = new Progress();
        $progress->initializeForUser($userId);

        // Auto-login
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        $_SESSION['username'] = $username;
        $_SESSION['role'] = 'student';

        Auth::setFlash('success', 'Welcome to CyberShield Academy! Your journey begins now.');
        header('Location: ' . APP_URL . '/dashboard');
        exit;
    }

    /** Logout */
    public function logout(): void
    {
        Auth::logout();
    }
}
