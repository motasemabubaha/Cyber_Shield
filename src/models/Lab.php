<?php
declare(strict_types=1);

/**
 * Lab Model - Database operations for lab submissions
 * @package CyberShield\Models
 */
class Lab
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Record a lab submission */
    public function recordSubmission(int $userId, int $moduleId, string $labType, ?string $inputData, string $resultJson, int $score): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO lab_submissions (user_id, module_id, lab_type, input_data, result_json, score) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$userId, $moduleId, $labType, $inputData, $resultJson, $score]);
        return (int) $this->db->lastInsertId();
    }

    /** Get user's submissions for a module */
    public function getUserSubmissions(int $userId, int $moduleId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM lab_submissions WHERE user_id = ? AND module_id = ? ORDER BY submitted_at DESC"
        );
        $stmt->execute([$userId, $moduleId]);
        return $stmt->fetchAll();
    }

    /** Get recent submissions (admin) */
    public function getRecent(int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            "SELECT ls.*, u.username, m.title as module_title 
             FROM lab_submissions ls 
             JOIN users u ON ls.user_id = u.id 
             JOIN modules m ON ls.module_id = m.id 
             ORDER BY ls.submitted_at DESC 
             LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /** Count total submissions */
    public function countAll(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM lab_submissions")->fetchColumn();
    }
}
