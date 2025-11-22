<?php
// FILE: /app/models/TicketMessage.php

/**
 * SplashDesk - Ticket Message Model
 *
 * Manages ticket messages (replies and internal notes)
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class TicketMessage extends Model {

    protected $table = 'ticket_messages';
    protected $hasTenant = false;

    /**
     * Get messages for a ticket
     *
     * @param int $ticketId
     * @param bool $includeInternal
     * @return array
     */
    public function getByTicket($ticketId, $includeInternal = true) {
        $sql = "SELECT tm.*,
                       u.first_name as user_first_name,
                       u.last_name as user_last_name,
                       c.first_name as contact_first_name,
                       c.last_name as contact_last_name,
                       c.email as contact_email
                FROM {$this->table} tm
                LEFT JOIN users u ON tm.user_id = u.id
                LEFT JOIN contacts c ON tm.contact_id = c.id
                WHERE tm.ticket_id = :ticket_id";

        if (!$includeInternal) {
            $sql .= " AND tm.type = 'reply'";
        }

        $sql .= " ORDER BY tm.created_at ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':ticket_id', $ticketId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get latest message for a ticket
     *
     * @param int $ticketId
     * @return array|null
     */
    public function getLatest($ticketId) {
        $sql = "SELECT * FROM {$this->table}
                WHERE ticket_id = :ticket_id
                ORDER BY created_at DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':ticket_id', $ticketId, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Count messages for a ticket
     *
     * @param int $ticketId
     * @param string|null $type
     * @return int
     */
    public function countByTicket($ticketId, $type = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE ticket_id = :ticket_id";

        if ($type) {
            $sql .= " AND type = :type";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':ticket_id', $ticketId, PDO::PARAM_INT);

        if ($type) {
            $stmt->bindValue(':type', $type);
        }

        $stmt->execute();
        $result = $stmt->fetch();

        return (int) $result['count'];
    }
}
