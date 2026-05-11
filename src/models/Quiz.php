<?php
declare(strict_types=1);

/**
 * Quiz Model - Database operations for quiz questions, options, and attempts
 * @package CyberShield\Models
 */
class Quiz
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Get all questions for a module */
    public function getQuestions(int $moduleId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM quiz_questions WHERE module_id = ? ORDER BY sort_order ASC"
        );
        $stmt->execute([$moduleId]);
        return $stmt->fetchAll();
    }

    /** Get options for a question */
    public function getOptions(int $questionId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM quiz_options WHERE question_id = ? ORDER BY RAND()"
        );
        $stmt->execute([$questionId]);
        return $stmt->fetchAll();
    }

    /** Get correct option for a question */
    public function getCorrectOption(int $questionId): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM quiz_options WHERE question_id = ? AND is_correct = 1"
        );
        $stmt->execute([$questionId]);
        return $stmt->fetch();
    }

    /** Check if an option is correct */
    public function isCorrectOption(int $optionId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT is_correct FROM quiz_options WHERE id = ?"
        );
        $stmt->execute([$optionId]);
        $result = $stmt->fetch();
        return $result && (int) $result['is_correct'] === 1;
    }

    /** Record a quiz attempt */
    public function recordAttempt(int $userId, int $moduleId, int $score, int $total, bool $passed): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO quiz_attempts (user_id, module_id, score, total_questions, passed) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$userId, $moduleId, $score, $total, $passed ? 1 : 0]);
        return (int) $this->db->lastInsertId();
    }

    /** Get user's attempts for a module */
    public function getUserAttempts(int $userId, int $moduleId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM quiz_attempts WHERE user_id = ? AND module_id = ? ORDER BY attempted_at DESC"
        );
        $stmt->execute([$userId, $moduleId]);
        return $stmt->fetchAll();
    }

    /** Get today's attempt count */
    public function getTodayAttemptCount(int $userId, int $moduleId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM quiz_attempts WHERE user_id = ? AND module_id = ? AND DATE(attempted_at) = CURDATE()"
        );
        $stmt->execute([$userId, $moduleId]);
        return (int) $stmt->fetchColumn();
    }

    /** Get average pass rate */
    public function getAveragePassRate(): float
    {
        $result = $this->db->query(
            "SELECT AVG(passed) * 100 as rate FROM quiz_attempts"
        )->fetch();
        return round((float) ($result['rate'] ?? 0), 1);
    }

    /** Get question with explanation */
    public function getQuestionById(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM quiz_questions WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}
