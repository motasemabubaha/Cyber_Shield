<?php
declare(strict_types=1);

/**
 * Admin Controller - Admin panel with stats, user management, module management
 * @package CyberShield\Controllers
 */
class AdminController
{
    /** Admin dashboard */
    public function dashboard(): void
    {
        Auth::isAdmin();

        $userModel = new User();
        $moduleModel = new Module();
        $quizModel = new Quiz();
        $labModel = new Lab();

        $totalUsers = $userModel->countAll();
        $activeUsers = $userModel->countActive();
        $avgPassRate = $quizModel->getAveragePassRate();
        $mostAttempted = $moduleModel->getMostAttempted();
        $mostFailed = $moduleModel->getMostFailed();
        $recentSubmissions = $labModel->getRecent(10);

        $pageTitle = 'Admin Dashboard';
        require APP_ROOT . '/src/views/admin/dashboard.php';
    }

    /** User management */
    public function users(): void
    {
        Auth::isAdmin();

        $userModel = new User();
        $progressModel = new Progress();

        $page = max(1, Sanitizer::int($_GET['page'] ?? 1));
        $perPage = 20;
        $users = $userModel->getAllPaginated($page, $perPage);
        $totalUsers = $userModel->countAll();
        $totalPages = (int) ceil($totalUsers / $perPage);

        // Get completed module count for each user
        foreach ($users as &$u) {
            $u['modules_completed'] = $progressModel->countCompleted((int) $u['id']);
        }
        unset($u);

        // Handle AJAX actions
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
            header('Content-Type: application/json');
            if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? null)) {
                echo json_encode(['success' => false, 'message' => 'Invalid token']);
                exit;
            }

            $targetId = Sanitizer::int($_POST['user_id'] ?? 0);
            if ($targetId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid user']);
                exit;
            }

            match ($_POST['action']) {
                'lock' => $userModel->toggleLock($targetId, true),
                'unlock' => $userModel->toggleLock($targetId, false),
                'promote' => $userModel->updateRole($targetId, 'admin'),
                'demote' => $userModel->updateRole($targetId, 'student'),
                default => null,
            };

            echo json_encode(['success' => true]);
            exit;
        }

        $csrfToken = Auth::csrfToken();
        $pageTitle = 'Manage Users';
        require APP_ROOT . '/src/views/admin/users.php';
    }

    /** Module management */
    public function modules(): void
    {
        Auth::isAdmin();
        $moduleModel = new Module();

        // Handle AJAX actions
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
            header('Content-Type: application/json');
            if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? null)) {
                echo json_encode(['success' => false, 'message' => 'Invalid token']);
                exit;
            }

            $moduleId = Sanitizer::int($_POST['module_id'] ?? 0);
            if ($moduleId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid module']);
                exit;
            }

            if ($_POST['action'] === 'toggle') {
                $moduleModel->toggleActive($moduleId);
            } elseif ($_POST['action'] === 'update') {
                $title = Sanitizer::post('title');
                $description = Sanitizer::post('description');
                if (!empty($title)) {
                    $moduleModel->update($moduleId, $title, $description);
                }
            }

            echo json_encode(['success' => true]);
            exit;
        }

        $modules = $moduleModel->getWithStats();
        $csrfToken = Auth::csrfToken();
        $pageTitle = 'Manage Modules';
        require APP_ROOT . '/src/views/admin/modules.php';
    }
}
