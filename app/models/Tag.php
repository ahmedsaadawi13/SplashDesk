<?php
// FILE: /app/models/Tag.php

/**
 * SplashDesk - Tag Model
 *
 * Manages ticket tags
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class Tag extends Model {

    protected $table = 'tags';
    protected $hasTenant = true;

    /**
     * Get tags for a ticket
     *
     * @param int $ticketId
     * @return array
     */
    public function getByTicket($ticketId) {
        $sql = "SELECT t.* FROM {$this->table} t
                INNER JOIN ticket_tags tt ON t.id = tt.tag_id
                WHERE tt.ticket_id = :ticket_id
                ORDER BY t.name";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':ticket_id', $ticketId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Attach tag to ticket
     *
     * @param int $ticketId
     * @param int $tagId
     * @return bool
     */
    public function attachToTicket($ticketId, $tagId) {
        $sql = "INSERT INTO ticket_tags (ticket_id, tag_id) VALUES (:ticket_id, :tag_id)";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':ticket_id', $ticketId, PDO::PARAM_INT);
            $stmt->bindValue(':tag_id', $tagId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            // Duplicate entry - tag already attached
            return false;
        }
    }

    /**
     * Detach tag from ticket
     *
     * @param int $ticketId
     * @param int $tagId
     * @return bool
     */
    public function detachFromTicket($ticketId, $tagId) {
        $sql = "DELETE FROM ticket_tags WHERE ticket_id = :ticket_id AND tag_id = :tag_id";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':ticket_id', $ticketId, PDO::PARAM_INT);
        $stmt->bindValue(':tag_id', $tagId, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Find tag by name
     *
     * @param string $name
     * @param int $tenantId
     * @return array|null
     */
    public function findByName($name, $tenantId) {
        $sql = "SELECT * FROM {$this->table} WHERE name = :name AND tenant_id = :tenant_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result ?: null;
    }
}
