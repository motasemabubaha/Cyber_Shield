<?php
declare(strict_types=1);

/**
 * Module Model - Database operations for modules and theory sections
 * @package CyberShield\Models
 */
class Module
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Get all active modules ordered by sort_order */
    public function getAllActive(): array
    {
        return $this->db->query(
            "SELECT * FROM modules WHERE is_active = 1 ORDER BY sort_order ASC"
        )->fetchAll();
    }

    /** Get all modules (admin) */
    public function getAll(): array
    {
        return $this->db->query("SELECT * FROM modules ORDER BY sort_order ASC")->fetchAll();
    }

    /** Find module by slug */
    public function findBySlug(string $slug): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM modules WHERE slug = ?");
        $stmt->execute([$slug]);
        return $stmt->fetch();
    }

    /** Find module by ID */
    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM modules WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /** Get theory sections for a module */
    public function getTheorySections(int $moduleId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM theory_sections WHERE module_id = ? ORDER BY section_order ASC"
        );
        $stmt->execute([$moduleId]);
        return $stmt->fetchAll();
    }

    /** Count active modules */
    public function countActive(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM modules WHERE is_active = 1")->fetchColumn();
    }

    /** Toggle module active status */
    public function toggleActive(int $moduleId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE modules SET is_active = NOT is_active WHERE id = ?"
        );
        $stmt->execute([$moduleId]);
    }

    /** Update module details */
    public function update(int $id, string $title, string $description): void
    {
        $stmt = $this->db->prepare(
            "UPDATE modules SET title = ?, description = ? WHERE id = ?"
        );
        $stmt->execute([$title, $description, $id]);
    }

    /** Get module with completion stats (admin) */
    public function getWithStats(): array
    {
        return $this->db->query(
            "SELECT m.*, 
                    COUNT(DISTINCT p.user_id) as enrolled_users,
                    SUM(CASE WHEN p.completed_at IS NOT NULL THEN 1 ELSE 0 END) as completed_users
             FROM modules m 
             LEFT JOIN progress p ON m.id = p.module_id
             GROUP BY m.id 
             ORDER BY m.sort_order ASC"
        )->fetchAll();
    }

    /** Get most attempted module */
    public function getMostAttempted(): array|false
    {
        return $this->db->query(
            "SELECT m.title, COUNT(qa.id) as attempts 
             FROM modules m 
             JOIN quiz_attempts qa ON m.id = qa.module_id 
             GROUP BY m.id 
             ORDER BY attempts DESC 
             LIMIT 1"
        )->fetch();
    }

    /** Get most failed module */
    public function getMostFailed(): array|false
    {
        return $this->db->query(
            "SELECT m.title, COUNT(qa.id) as failures 
             FROM modules m 
             JOIN quiz_attempts qa ON m.id = qa.module_id 
             WHERE qa.passed = 0 
             GROUP BY m.id 
             ORDER BY failures DESC 
             LIMIT 1"
        )->fetch();
    }
}
