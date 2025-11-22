<?php
// FILE: /app/models/ActivityLog.php

/**
 * SplashDesk - Activity Log Model
 *
 * Manages activity logging
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class ActivityLog extends Model {

    protected $table = 'activity_log';
    protected $hasTenant = true;

    /**
     * Log an activity
     *
     * @param int $tenantId
     * @param string $actionType
     * @param string $description
     * @param int|null $ticketId
     * @param int|null $userId
     * @param array|null $metadata
     * @return int|bool
     */
    public function log($tenantId, $actionType, $description, $ticketId = null, $userId = null, $metadata = null) {
        $data = [
            'tenant_id' => $tenantId,
            'action_type' => $actionType,
            'description' => $description,
        ];

        if ($ticketId) {
            $data['ticket_id'] = $ticketId;
        }

        if ($userId) {
            $data['user_id'] = $userId;
        }

        if ($metadata) {
            $data['metadata'] = json_encode($metadata);
        }

        return $this->create($data);
    }

    /**
     * Get activities for a ticket
     *
     * @param int $ticketId
     * @param int $limit
     * @return array
     */
    public function getByTicket($ticketId, $limit = 50) {
        $sql = "SELECT al.*,
                       u.first_name as user_first_name,
                       u.last_name as user_last_name
                FROM {$this->table} al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE al.ticket_id = :ticket_id
                ORDER BY al.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':ticket_id', $ticketId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get recent activities for tenant
     *
     * @param int $tenantId
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getRecent($tenantId, $limit = 50, $offset = 0) {
        $sql = "SELECT al.*,
                       u.first_name as user_first_name,
                       u.last_name as user_last_name,
                       t.ticket_number
                FROM {$this->table} al
                LEFT JOIN users u ON al.user_id = u.id
                LEFT JOIN tickets t ON al.ticket_id = t.id
                WHERE al.tenant_id = :tenant_id
                ORDER BY al.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
