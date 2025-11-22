<?php
// FILE: /app/models/Department.php

/**
 * SplashDesk - Department Model
 *
 * Manages departments and team assignments
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class Department extends Model {

    protected $table = 'departments';
    protected $hasTenant = true;

    /**
     * Get active departments for a tenant
     *
     * @param int $tenantId
     * @return array
     */
    public function getActive($tenantId) {
        return $this->findAll($tenantId, ['status' => 'active'], 'name ASC');
    }

    /**
     * Assign user to department
     *
     * @param int $departmentId
     * @param int $userId
     * @return bool
     */
    public function assignUser($departmentId, $userId) {
        $sql = "INSERT INTO department_users (department_id, user_id) VALUES (:department_id, :user_id)";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':department_id', $departmentId, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            // Duplicate entry - user already assigned
            return false;
        }
    }

    /**
     * Remove user from department
     *
     * @param int $departmentId
     * @param int $userId
     * @return bool
     */
    public function removeUser($departmentId, $userId) {
        $sql = "DELETE FROM department_users WHERE department_id = :department_id AND user_id = :user_id";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':department_id', $departmentId, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Get users assigned to department
     *
     * @param int $departmentId
     * @return array
     */
    public function getUsers($departmentId) {
        $sql = "SELECT u.* FROM users u
                INNER JOIN department_users du ON u.id = du.user_id
                WHERE du.department_id = :department_id
                AND u.status = 'active'
                ORDER BY u.first_name, u.last_name";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':department_id', $departmentId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get department with user count
     *
     * @param int $tenantId
     * @return array
     */
    public function getWithUserCount($tenantId) {
        $sql = "SELECT d.*, COUNT(DISTINCT du.user_id) as user_count
                FROM {$this->table} d
                LEFT JOIN department_users du ON d.id = du.department_id
                WHERE d.tenant_id = :tenant_id
                GROUP BY d.id
                ORDER BY d.name";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
