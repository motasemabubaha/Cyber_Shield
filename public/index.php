<?php
declare(strict_types=1);

/**
 * CyberShield Academy - Front Controller / Router
 * 
 * All requests are routed through this file via .htaccess.
 * Parses the URL and dispatches to the appropriate controller.
 * 
 * @package CyberShield
 */

// Load configuration
require_once dirname(__DIR__) . '/config/config.php';

// Load helpers
require_once APP_ROOT . '/src/helpers/Database.php';
require_once APP_ROOT . '/src/helpers/Auth.php';
require_once APP_ROOT . '/src/helpers/Sanitizer.php';
require_once APP_ROOT . '/src/helpers/FileHandler.php';

// Load models
require_once APP_ROOT . '/src/models/User.php';
require_once APP_ROOT . '/src/models/Module.php';
require_once APP_ROOT . '/src/models/Quiz.php';
require_once APP_ROOT . '/src/models/Lab.php';
require_once APP_ROOT . '/src/models/Progress.php';

// Load controllers
require_once APP_ROOT . '/src/controllers/AuthController.php';
require_once APP_ROOT . '/src/controllers/DashboardController.php';
require_once APP_ROOT . '/src/controllers/ModuleController.php';
require_once APP_ROOT . '/src/controllers/QuizController.php';
require_once APP_ROOT . '/src/controllers/LabController.php';
require_once APP_ROOT . '/src/controllers/AdminController.php';

// ─── Route Parsing ──────────────────────────────────────────────────
$route = trim($_GET['route'] ?? '', '/');
$method = $_SERVER['REQUEST_METHOD'];

// Parse route segments
$segments = $route ? explode('/', $route) : [];
$segmentCount = count($segments);

// ─── Route Dispatch ─────────────────────────────────────────────────
try {
    match (true) {
        // Home/Dashboard
        $route === '' || $route === 'dashboard'
            => (new DashboardController())->index(),

        // Auth routes
        $route === 'login' && $method === 'GET'
            => (new AuthController())->showLogin(),
        $route === 'login' && $method === 'POST'
            => (new AuthController())->processLogin(),
        $route === 'register' && $method === 'GET'
            => (new AuthController())->showRegister(),
        $route === 'register' && $method === 'POST'
            => (new AuthController())->processRegister(),
        $route === 'logout'
            => (new AuthController())->logout(),

        // Modules
        $route === 'modules'
            => (new ModuleController())->list(),

        // Module theory: /module/{slug}
        $segmentCount === 2 && $segments[0] === 'module' && $method === 'GET'
            => (new ModuleController())->theory($segments[1]),

        // Mark theory read: POST /module/{slug}/complete
        $segmentCount === 3 && $segments[0] === 'module' && $segments[2] === 'complete' && $method === 'POST'
            => (new ModuleController())->markTheoryRead($segments[1]),

        // Quiz: GET /module/{slug}/quiz
        $segmentCount === 3 && $segments[0] === 'module' && $segments[2] === 'quiz' && $method === 'GET'
            => (new QuizController())->start($segments[1]),

        // Quiz submit: POST /module/{slug}/quiz
        $segmentCount === 3 && $segments[0] === 'module' && $segments[2] === 'quiz' && $method === 'POST'
            => (new QuizController())->submit($segments[1]),

        // Lab: GET /module/{slug}/lab
        $segmentCount === 3 && $segments[0] === 'module' && $segments[2] === 'lab' && $method === 'GET'
            => (new LabController())->show($segments[1]),

        // Lab submit: POST /module/{slug}/lab
        $segmentCount === 3 && $segments[0] === 'module' && $segments[2] === 'lab' && $method === 'POST'
            => (new LabController())->submit($segments[1]),

        // Profile
        $route === 'profile'
            => require APP_ROOT . '/src/views/profile/index.php',

        // Admin routes
        $route === 'admin'
            => (new AdminController())->dashboard(),
        $route === 'admin/users' && $method === 'GET'
            => (new AdminController())->users(),
        $route === 'admin/users' && $method === 'POST'
            => (new AdminController())->users(),
        $route === 'admin/modules' && $method === 'GET'
            => (new AdminController())->modules(),
        $route === 'admin/modules' && $method === 'POST'
            => (new AdminController())->modules(),

        // 404
        default => throw new RuntimeException('Page not found', 404),
    };
} catch (RuntimeException $e) {
    if ($e->getCode() === 404) {
        http_response_code(404);
        $pageTitle = '404 Not Found';
        require APP_ROOT . '/src/views/layout/header.php';
        echo '<div class="error-page"><h1>404</h1><p>Page not found</p><a href="' . APP_URL . '/dashboard" class="btn btn-primary">Go to Dashboard</a></div>';
        require APP_ROOT . '/src/views/layout/footer.php';
    } else {
        error_log($e->getMessage());
        http_response_code(500);
        echo 'An error occurred. Please try again later.';
    }
} catch (Throwable $e) {
    error_log('Unhandled error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo 'An internal error occurred. Please try again later.';
}
