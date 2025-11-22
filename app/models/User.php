<?php
// FILE: /app/models/User.php

/**
 * SplashDesk - User Model
 *
 * Manages user data and authentication
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class User extends Model {

    protected $table = 'users';
    protected $hasTenant = true;

    /**
     * Find user by email
     *
     * @param string $email
     * @return array|null
     */
    public function findByEmail($email) {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Authenticate user
     *
     * @param string $email
     * @param string $password
     * @return array|false User data or false on failure
     */
    public function authenticate($email, $password) {
        $user = $this->findByEmail($email);

        if (!$user) {
            return false;
        }

        if ($user['status'] !== 'active') {
            return false;
        }

        if (!password_verify($password, $user['password'])) {
            return false;
        }

        // Update last login
        $this->query("UPDATE {$this->table} SET last_login_at = NOW() WHERE id = :id", [
            ':id' => $user['id']
        ]);

        return $user;
    }

    /**
     * Create new user
     *
     * @param array $data
     * @return int|bool
     */
    public function create($data) {
        // Hash password if provided
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        return parent::create($data);
    }

    /**
     * Update user password
     *
     * @param int $userId
     * @param string $newPassword
     * @return bool
     */
    public function updatePassword($userId, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $sql = "UPDATE {$this->table} SET password = :password WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':password', $hashedPassword);
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Get agents for a tenant
     *
     * @param int $tenantId
     * @param bool $activeOnly
     * @return array
     */
    public function getAgents($tenantId, $activeOnly = true) {
        $sql = "SELECT * FROM {$this->table} WHERE tenant_id = :tenant_id AND role = 'agent'";

        if ($activeOnly) {
            $sql .= " AND status = 'active'";
        }

        $sql .= " ORDER BY first_name, last_name";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get user full name
     *
     * @param array $user
     * @return string
     */
    public static function getFullName($user) {
        if (!$user) return '';
        return trim($user['first_name'] . ' ' . $user['last_name']);
    }

    /**
     * Check if user has role
     *
     * @param array $user
     * @param string|array $roles
     * @return bool
     */
    public static function hasRole($user, $roles) {
        if (!$user) return false;

        if (!is_array($roles)) {
            $roles = [$roles];
        }

        return in_array($user['role'], $roles);
    }

    /**
     * Get users by department
     *
     * @param int $departmentId
     * @return array
     */
    public function getByDepartment($departmentId) {
        $sql = "SELECT u.* FROM {$this->table} u
                INNER JOIN department_users du ON u.id = du.user_id
                WHERE du.department_id = :department_id
                AND u.status = 'active'
                ORDER BY u.first_name, u.last_name";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':department_id', $departmentId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
