<?php
declare(strict_types=1);

/**
 * Module Controller - Module listing, theory display, completion
 * @package CyberShield\Controllers
 */
class ModuleController
{
    private Module $moduleModel;
    private Progress $progressModel;

    public function __construct()
    {
        $this->moduleModel = new Module();
        $this->progressModel = new Progress();
    }

    /** List all modules */
    public function list(): void
    {
        Auth::check();
        $userId = Auth::userId();
        $modules = $this->moduleModel->getAllActive();
        $userProgress = $this->progressModel->getUserProgress($userId);
        
        $progressMap = [];
        foreach ($userProgress as $p) {
            $progressMap[$p['module_id']] = $p;
        }

        $pageTitle = 'Learning Modules';
        require APP_ROOT . '/src/views/module/list.php';
    }

    /** Show theory for a module */
    public function theory(string $slug): void
    {
        Auth::check();
        $userId = Auth::userId();
        $module = $this->moduleModel->findBySlug($slug);

        if (!$module) {
            Auth::setFlash('error', 'Module not found.');
            header('Location: ' . APP_URL . '/modules');
            exit;
        }

        $sections = $this->moduleModel->getTheorySections((int) $module['id']);
        $progress = $this->progressModel->get($userId, (int) $module['id']);
        $csrfToken = Auth::csrfToken();

        $pageTitle = $module['title'];
        require APP_ROOT . '/src/views/module/theory.php';
    }

    /** Mark theory as read (AJAX) */
    public function markTheoryRead(string $slug): void
    {
        Auth::check();
        header('Content-Type: application/json');

        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? null)) {
            echo json_encode(['success' => false, 'message' => 'Invalid token']);
            exit;
        }

        $module = $this->moduleModel->findBySlug($slug);
        if (!$module) {
            echo json_encode(['success' => false, 'message' => 'Module not found']);
            exit;
        }

        $userId = Auth::userId();
        $this->progressModel->markTheoryRead($userId, (int) $module['id']);
        $this->progressModel->checkBadges($userId);

        echo json_encode(['success' => true, 'message' => 'Theory marked as read']);
        exit;
    }
}
