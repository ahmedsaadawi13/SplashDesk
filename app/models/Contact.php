<?php
// FILE: /app/models/Contact.php

/**
 * SplashDesk - Contact Model
 *
 * Manages customer/contact data
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class Contact extends Model {

    protected $table = 'contacts';
    protected $hasTenant = true;

    /**
     * Find contact by email
     *
     * @param string $email
     * @param int $tenantId
     * @return array|null
     */
    public function findByEmail($email, $tenantId) {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email AND tenant_id = :tenant_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Find or create contact by email
     *
     * @param int $tenantId
     * @param string $email
     * @param array $additionalData
     * @return int Contact ID
     */
    public function findOrCreate($tenantId, $email, $additionalData = []) {
        $contact = $this->findByEmail($email, $tenantId);

        if ($contact) {
            return $contact['id'];
        }

        // Create new contact
        $data = array_merge([
            'tenant_id' => $tenantId,
            'email' => $email,
            'first_name' => isset($additionalData['first_name']) ? $additionalData['first_name'] : 'Unknown',
            'last_name' => isset($additionalData['last_name']) ? $additionalData['last_name'] : 'User',
        ], $additionalData);

        return $this->create($data);
    }

    /**
     * Get contact full name
     *
     * @param array $contact
     * @return string
     */
    public static function getFullName($contact) {
        if (!$contact) return '';
        return trim($contact['first_name'] . ' ' . $contact['last_name']);
    }

    /**
     * Search contacts
     *
     * @param int $tenantId
     * @param string $query
     * @param int $limit
     * @return array
     */
    public function search($tenantId, $query, $limit = 20) {
        $sql = "SELECT * FROM {$this->table}
                WHERE tenant_id = :tenant_id
                AND (
                    first_name LIKE :query
                    OR last_name LIKE :query
                    OR email LIKE :query
                    OR company LIKE :query
                )
                ORDER BY first_name, last_name
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':query', "%$query%");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get contact with ticket count
     *
     * @param int $tenantId
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getWithTicketCount($tenantId, $limit = 20, $offset = 0) {
        $sql = "SELECT c.*, COUNT(t.id) as ticket_count
                FROM {$this->table} c
                LEFT JOIN tickets t ON c.id = t.contact_id
                WHERE c.tenant_id = :tenant_id
                GROUP BY c.id
                ORDER BY c.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
