<?php
declare(strict_types=1);

/**
 * Progress Model - Track user progress through modules
 * @package CyberShield\Models
 */
class Progress
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Get progress for a user/module */
    public function get(int $userId, int $moduleId): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM progress WHERE user_id = ? AND module_id = ?"
        );
        $stmt->execute([$userId, $moduleId]);
        return $stmt->fetch();
    }

    /** Get all progress for a user */
    public function getUserProgress(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, m.title, m.slug, m.category, m.difficulty, m.lab_type, m.points_reward, m.sort_order
             FROM progress p 
             JOIN modules m ON p.module_id = m.id 
             WHERE p.user_id = ? AND m.is_active = 1
             ORDER BY m.sort_order ASC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Create progress entries for all active modules (on registration) */
    public function initializeForUser(int $userId): void
    {
        $modules = $this->db->query("SELECT id FROM modules WHERE is_active = 1")->fetchAll();
        $stmt = $this->db->prepare(
            "INSERT IGNORE INTO progress (user_id, module_id) VALUES (?, ?)"
        );
        foreach ($modules as $module) {
            $stmt->execute([$userId, $module['id']]);
        }
    }

    /** Mark theory as read */
    public function markTheoryRead(int $userId, int $moduleId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE progress SET theory_read = 1 WHERE user_id = ? AND module_id = ?"
        );
        $stmt->execute([$userId, $moduleId]);
        $this->checkCompletion($userId, $moduleId);
    }

    /** Mark quiz as passed */
    public function markQuizPassed(int $userId, int $moduleId, int $score): void
    {
        $stmt = $this->db->prepare(
            "UPDATE progress SET quiz_passed = 1, best_quiz_score = GREATEST(best_quiz_score, ?) WHERE user_id = ? AND module_id = ?"
        );
        $stmt->execute([$score, $userId, $moduleId]);
        $this->checkCompletion($userId, $moduleId);
    }

    /** Update best quiz score (even if not passed) */
    public function updateBestScore(int $userId, int $moduleId, int $score): void
    {
        $stmt = $this->db->prepare(
            "UPDATE progress SET best_quiz_score = GREATEST(best_quiz_score, ?) WHERE user_id = ? AND module_id = ?"
        );
        $stmt->execute([$score, $userId, $moduleId]);
    }

    /** Mark lab as completed */
    public function markLabCompleted(int $userId, int $moduleId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE progress SET lab_completed = 1 WHERE user_id = ? AND module_id = ?"
        );
        $stmt->execute([$userId, $moduleId]);
        $this->checkCompletion($userId, $moduleId);
    }

    /** Check and mark module completion */
    private function checkCompletion(int $userId, int $moduleId): void
    {
        $progress = $this->get($userId, $moduleId);
        if (!$progress) return;

        // Get module to check if lab is required
        $stmt = $this->db->prepare("SELECT lab_type FROM modules WHERE id = ?");
        $stmt->execute([$moduleId]);
        $module = $stmt->fetch();

        $theoryDone = (bool) $progress['theory_read'];
        $quizDone = (bool) $progress['quiz_passed'];
        $labDone = (bool) $progress['lab_completed'] || empty($module['lab_type']) || $module['lab_type'] === 'none';

        if ($theoryDone && $quizDone && $labDone && empty($progress['completed_at'])) {
            $stmt = $this->db->prepare(
                "UPDATE progress SET completed_at = NOW() WHERE user_id = ? AND module_id = ?"
            );
            $stmt->execute([$userId, $moduleId]);
        }
    }

    /** Count completed modules for a user */
    public function countCompleted(int $userId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM progress WHERE user_id = ? AND completed_at IS NOT NULL"
        );
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    /** Get completion percentage */
    public function getCompletionPercentage(int $userId): float
    {
        $total = (new Module())->countActive();
        if ($total === 0) return 0;
        $completed = $this->countCompleted($userId);
        return round(($completed / $total) * 100, 1);
    }

    /** Get user's badges */
    public function getUserBadges(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, ub.earned_at FROM user_badges ub 
             JOIN badges b ON ub.badge_id = b.id 
             WHERE ub.user_id = ? ORDER BY ub.earned_at DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Get all badges with earned status */
    public function getAllBadgesWithStatus(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, ub.earned_at FROM badges b 
             LEFT JOIN user_badges ub ON b.id = ub.badge_id AND ub.user_id = ?
             ORDER BY b.id ASC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Award badge to user */
    public function awardBadge(int $userId, int $badgeId): void
    {
        $stmt = $this->db->prepare(
            "INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (?, ?)"
        );
        $stmt->execute([$userId, $badgeId]);
    }

    /** Check and award badges based on progress */
    public function checkBadges(int $userId): void
    {
        $completed = $this->countCompleted($userId);
        $badges = $this->db->query("SELECT * FROM badges")->fetchAll();
        
        foreach ($badges as $badge) {
            $earned = match ($badge['criteria_type']) {
                'modules_completed' => $completed >= (int) $badge['criteria_value'],
                'points_earned' => (new User())->getPoints($userId) >= (int) $badge['criteria_value'],
                'first_module' => $completed >= 1,
                'all_modules' => $completed >= (new Module())->countActive(),
                default => false,
            };
            if ($earned) {
                $this->awardBadge($userId, (int) $badge['id']);
            }
        }
    }
}
