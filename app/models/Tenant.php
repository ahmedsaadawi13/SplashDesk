<?php
// FILE: /app/models/Tenant.php

/**
 * SplashDesk - Tenant Model
 *
 * Manages tenant (company) data
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class Tenant extends Model {

    protected $table = 'tenants';
    protected $hasTenant = false; // This is the tenants table itself

    /**
     * Find tenant by subdomain
     *
     * @param string $subdomain
     * @return array|null
     */
    public function findBySubdomain($subdomain) {
        $sql = "SELECT * FROM {$this->table} WHERE subdomain = :subdomain LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':subdomain', $subdomain);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get tenant statistics
     *
     * @param int $tenantId
     * @return array
     */
    public function getStatistics($tenantId) {
        $stats = [];

        // Count users
        $stmt = $this->query("SELECT COUNT(*) as count FROM users WHERE tenant_id = :tenant_id AND role != 'platform_admin'", [
            ':tenant_id' => $tenantId
        ]);
        $stats['total_users'] = $stmt->fetch()['count'];

        // Count tickets
        $stmt = $this->query("SELECT COUNT(*) as count FROM tickets WHERE tenant_id = :tenant_id", [
            ':tenant_id' => $tenantId
        ]);
        $stats['total_tickets'] = $stmt->fetch()['count'];

        // Count contacts
        $stmt = $this->query("SELECT COUNT(*) as count FROM contacts WHERE tenant_id = :tenant_id", [
            ':tenant_id' => $tenantId
        ]);
        $stats['total_contacts'] = $stmt->fetch()['count'];

        return $stats;
    }

    /**
     * Get active tenants
     *
     * @return array
     */
    public function getActive() {
        return $this->findAll(null, ['status' => 'active']);
    }
}
