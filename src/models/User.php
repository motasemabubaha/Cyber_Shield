<?php
declare(strict_types=1);

/**
 * User Model - Database operations for users table
 * @package CyberShield\Models
 */
class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Find user by ID */
    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /** Find user by email */
    public function findByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    /** Find user by username */
    public function findByUsername(string $username): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    /** Find user by email or username */
    public function findByLogin(string $login): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
        $stmt->execute([$login, $login]);
        return $stmt->fetch();
    }

    /** Create a new user */
    public function create(string $username, string $email, string $passwordHash, string $role = 'student'): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$username, $email, $passwordHash, $role]);
        return (int) $this->db->lastInsertId();
    }

    /** Update login attempts */
    public function incrementLoginAttempts(int $userId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET login_attempts = login_attempts + 1 WHERE id = ?"
        );
        $stmt->execute([$userId]);
    }

    /** Lock account */
    public function lockAccount(int $userId): void
    {
        $lockUntil = date('Y-m-d H:i:s', time() + (LOGIN_LOCK_MINUTES * 60));
        $stmt = $this->db->prepare(
            "UPDATE users SET locked_until = ?, login_attempts = 0 WHERE id = ?"
        );
        $stmt->execute([$lockUntil, $userId]);
    }

    /** Reset login attempts on successful login */
    public function resetLoginAttempts(int $userId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?"
        );
        $stmt->execute([$userId]);
    }

    /** Check if account is locked */
    public function isLocked(array $user): bool
    {
        if (empty($user['locked_until'])) return false;
        return strtotime($user['locked_until']) > time();
    }

    /** Update total points */
    public function addPoints(int $userId, int $points): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET total_points = total_points + ? WHERE id = ?"
        );
        $stmt->execute([$points, $userId]);
    }

    /** Get user points */
    public function getPoints(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT total_points FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return (int) ($stmt->fetchColumn() ?: 0);
    }

    /** Get all users paginated */
    public function getAllPaginated(int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?");
        $stmt->execute([$perPage, $offset]);
        return $stmt->fetchAll();
    }

    /** Count total users */
    public function countAll(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    }

    /** Count active users (last 7 days) */
    public function countActive(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM users WHERE last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
        )->fetchColumn();
    }

    /** Update user role */
    public function updateRole(int $userId, string $role): void
    {
        $stmt = $this->db->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->execute([$role, $userId]);
    }

    /** Toggle account lock */
    public function toggleLock(int $userId, bool $lock): void
    {
        if ($lock) {
            $this->lockAccount($userId);
        } else {
            $stmt = $this->db->prepare("UPDATE users SET locked_until = NULL, login_attempts = 0 WHERE id = ?");
            $stmt->execute([$userId]);
        }
    }

    /** Get leaderboard */
    public function getLeaderboard(int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, username, avatar, total_points, role FROM users ORDER BY total_points DESC LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}
