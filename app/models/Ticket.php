<?php
// FILE: /app/models/Ticket.php

/**
 * SplashDesk - Ticket Model
 *
 * Manages support tickets
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class Ticket extends Model {

    protected $table = 'tickets';
    protected $hasTenant = true;

    /**
     * Generate unique ticket number
     *
     * @return string
     */
    public function generateTicketNumber() {
        $config = require __DIR__ . '/../../config/app.php';
        $prefix = $config['ticket_prefix'];
        $length = $config['ticket_number_length'];

        // Get the last ticket number
        $sql = "SELECT ticket_number FROM {$this->table} ORDER BY id DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $last = $stmt->fetch();

        if ($last) {
            // Extract number from last ticket
            $lastNumber = (int) preg_replace('/[^0-9]/', '', $last['ticket_number']);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . '-' . str_pad($nextNumber, $length, '0', STR_PAD_LEFT);
    }

    /**
     * Find ticket by ticket number
     *
     * @param string $ticketNumber
     * @param int|null $tenantId
     * @return array|null
     */
    public function findByTicketNumber($ticketNumber, $tenantId = null) {
        $sql = "SELECT * FROM {$this->table} WHERE ticket_number = :ticket_number";

        if ($tenantId !== null) {
            $sql .= " AND tenant_id = :tenant_id";
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':ticket_number', $ticketNumber);

        if ($tenantId !== null) {
            $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        }

        $stmt->execute();
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get tickets with filters
     *
     * @param int $tenantId
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getFiltered($tenantId, $filters = [], $limit = 20, $offset = 0) {
        $where = ["t.tenant_id = :tenant_id"];
        $params = [':tenant_id' => $tenantId];

        // Status filter
        if (isset($filters['status']) && $filters['status'] !== '') {
            $where[] = "t.status = :status";
            $params[':status'] = $filters['status'];
        }

        // Priority filter
        if (isset($filters['priority']) && $filters['priority'] !== '') {
            $where[] = "t.priority = :priority";
            $params[':priority'] = $filters['priority'];
        }

        // Department filter
        if (isset($filters['department_id']) && $filters['department_id'] !== '') {
            $where[] = "t.department_id = :department_id";
            $params[':department_id'] = $filters['department_id'];
        }

        // Assigned to filter
        if (isset($filters['assigned_to'])) {
            if ($filters['assigned_to'] === 'unassigned') {
                $where[] = "t.assigned_to IS NULL";
            } elseif ($filters['assigned_to'] !== '') {
                $where[] = "t.assigned_to = :assigned_to";
                $params[':assigned_to'] = $filters['assigned_to'];
            }
        }

        // Search query
        if (isset($filters['search']) && $filters['search'] !== '') {
            $where[] = "(t.ticket_number LIKE :search OR t.subject LIKE :search OR c.email LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql = "SELECT t.*,
                       c.first_name as contact_first_name,
                       c.last_name as contact_last_name,
                       c.email as contact_email,
                       d.name as department_name,
                       u.first_name as assigned_first_name,
                       u.last_name as assigned_last_name
                FROM {$this->table} t
                INNER JOIN contacts c ON t.contact_id = c.id
                LEFT JOIN departments d ON t.department_id = d.id
                LEFT JOIN users u ON t.assigned_to = u.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY t.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Count tickets with filters
     *
     * @param int $tenantId
     * @param array $filters
     * @return int
     */
    public function countFiltered($tenantId, $filters = []) {
        $where = ["t.tenant_id = :tenant_id"];
        $params = [':tenant_id' => $tenantId];

        if (isset($filters['status']) && $filters['status'] !== '') {
            $where[] = "t.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (isset($filters['priority']) && $filters['priority'] !== '') {
            $where[] = "t.priority = :priority";
            $params[':priority'] = $filters['priority'];
        }

        if (isset($filters['department_id']) && $filters['department_id'] !== '') {
            $where[] = "t.department_id = :department_id";
            $params[':department_id'] = $filters['department_id'];
        }

        if (isset($filters['assigned_to'])) {
            if ($filters['assigned_to'] === 'unassigned') {
                $where[] = "t.assigned_to IS NULL";
            } elseif ($filters['assigned_to'] !== '') {
                $where[] = "t.assigned_to = :assigned_to";
                $params[':assigned_to'] = $filters['assigned_to'];
            }
        }

        if (isset($filters['search']) && $filters['search'] !== '') {
            $where[] = "(t.ticket_number LIKE :search OR t.subject LIKE :search OR c.email LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql = "SELECT COUNT(*) as count
                FROM {$this->table} t
                INNER JOIN contacts c ON t.contact_id = c.id
                WHERE " . implode(' AND ', $where);

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        $result = $stmt->fetch();

        return (int) $result['count'];
    }

    /**
     * Get ticket with related data
     *
     * @param int $ticketId
     * @param int $tenantId
     * @return array|null
     */
    public function getWithRelations($ticketId, $tenantId) {
        $sql = "SELECT t.*,
                       c.first_name as contact_first_name,
                       c.last_name as contact_last_name,
                       c.email as contact_email,
                       c.phone as contact_phone,
                       c.company as contact_company,
                       d.name as department_name,
                       u.first_name as assigned_first_name,
                       u.last_name as assigned_last_name,
                       u.email as assigned_email
                FROM {$this->table} t
                INNER JOIN contacts c ON t.contact_id = c.id
                LEFT JOIN departments d ON t.department_id = d.id
                LEFT JOIN users u ON t.assigned_to = u.id
                WHERE t.id = :id AND t.tenant_id = :tenant_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $ticketId, PDO::PARAM_INT);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get tickets by contact
     *
     * @param int $contactId
     * @param int $tenantId
     * @param int $limit
     * @return array
     */
    public function getByContact($contactId, $tenantId, $limit = 50) {
        $sql = "SELECT * FROM {$this->table}
                WHERE contact_id = :contact_id AND tenant_id = :tenant_id
                ORDER BY created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':contact_id', $contactId, PDO::PARAM_INT);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get ticket statistics by status
     *
     * @param int $tenantId
     * @return array
     */
    public function getStatsByStatus($tenantId) {
        $sql = "SELECT status, COUNT(*) as count
                FROM {$this->table}
                WHERE tenant_id = :tenant_id
                GROUP BY status";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get ticket statistics by priority
     *
     * @param int $tenantId
     * @return array
     */
    public function getStatsByPriority($tenantId) {
        $sql = "SELECT priority, COUNT(*) as count
                FROM {$this->table}
                WHERE tenant_id = :tenant_id
                GROUP BY priority";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get average resolution time in hours
     *
     * @param int $tenantId
     * @return float
     */
    public function getAvgResolutionTime($tenantId) {
        $sql = "SELECT AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours
                FROM {$this->table}
                WHERE tenant_id = :tenant_id
                AND resolved_at IS NOT NULL";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch();
        return $result['avg_hours'] ? round($result['avg_hours'], 2) : 0;
    }

    /**
     * Get average first response time in hours
     *
     * @param int $tenantId
     * @return float
     */
    public function getAvgFirstResponseTime($tenantId) {
        $sql = "SELECT AVG(TIMESTAMPDIFF(HOUR, created_at, first_response_at)) as avg_hours
                FROM {$this->table}
                WHERE tenant_id = :tenant_id
                AND first_response_at IS NOT NULL";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch();
        return $result['avg_hours'] ? round($result['avg_hours'], 2) : 0;
    }

    /**
     * Mark first response
     *
     * @param int $ticketId
     * @return bool
     */
    public function markFirstResponse($ticketId) {
        $sql = "UPDATE {$this->table}
                SET first_response_at = NOW()
                WHERE id = :id
                AND first_response_at IS NULL";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $ticketId, PDO::PARAM_INT);

        return $stmt->execute();
    }
}
