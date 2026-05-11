<?php
declare(strict_types=1);

/**
 * Dashboard Controller - User dashboard with stats and progress
 * @package CyberShield\Controllers
 */
class DashboardController
{
    /** Show user dashboard */
    public function index(): void
    {
        Auth::check();
        $userId = Auth::userId();

        $userModel = new User();
        $moduleModel = new Module();
        $progressModel = new Progress();

        $user = $userModel->findById($userId);
        $modules = $moduleModel->getAllActive();
        $userProgress = $progressModel->getUserProgress($userId);
        $completedCount = $progressModel->countCompleted($userId);
        $totalModules = $moduleModel->countActive();
        $completionPct = $totalModules > 0 ? round(($completedCount / $totalModules) * 100, 1) : 0;
        $badges = $progressModel->getAllBadgesWithStatus($userId);
        $earnedBadges = $progressModel->getUserBadges($userId);
        $leaderboard = $userModel->getLeaderboard(5);

        // Build progress map by module ID
        $progressMap = [];
        foreach ($userProgress as $p) {
            $progressMap[$p['module_id']] = $p;
        }

        $pageTitle = 'Dashboard';
        require APP_ROOT . '/src/views/dashboard/index.php';
    }
}
