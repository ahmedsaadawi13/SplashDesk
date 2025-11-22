<?php
// FILE: /app/models/ApiKey.php

/**
 * SplashDesk - API Key Model
 *
 * Manages API authentication keys
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class ApiKey extends Model {

    protected $table = 'api_keys';
    protected $hasTenant = true;

    /**
     * Generate new API key
     *
     * @return string
     */
    public function generateKey() {
        return 'sk_live_' . bin2hex(random_bytes(32));
    }

    /**
     * Find API key and validate
     *
     * @param string $key
     * @return array|null
     */
    public function findByKey($key) {
        $sql = "SELECT * FROM {$this->table} WHERE key_value = :key AND status = 'active' LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':key', $key);
        $stmt->execute();

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Update last used timestamp
     *
     * @param int $apiKeyId
     * @return bool
     */
    public function updateLastUsed($apiKeyId) {
        $sql = "UPDATE {$this->table} SET last_used_at = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $apiKeyId, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Revoke API key
     *
     * @param int $apiKeyId
     * @param int $tenantId
     * @return bool
     */
    public function revoke($apiKeyId, $tenantId) {
        return $this->update($apiKeyId, ['status' => 'revoked'], $tenantId);
    }
}
