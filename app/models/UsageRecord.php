<?php
// FILE: /app/models/UsageRecord.php

/**
 * SplashDesk - Usage Record Model
 *
 * Manages usage tracking for subscription limits
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class UsageRecord extends Model {

    protected $table = 'usage_records';
    protected $hasTenant = true;

    /**
     * Get current month usage
     *
     * @param int $tenantId
     * @param string $metricType
     * @return int
     */
    public function getCurrentUsage($tenantId, $metricType) {
        $startDate = date('Y-m-01');
        $endDate = date('Y-m-t');

        $sql = "SELECT metric_value FROM {$this->table}
                WHERE tenant_id = :tenant_id
                AND metric_type = :metric_type
                AND period_start = :period_start
                AND period_end = :period_end
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':metric_type', $metricType);
        $stmt->bindValue(':period_start', $startDate);
        $stmt->bindValue(':period_end', $endDate);
        $stmt->execute();

        $result = $stmt->fetch();
        return $result ? (int) $result['metric_value'] : 0;
    }

    /**
     * Update or create usage record
     *
     * @param int $tenantId
     * @param string $metricType
     * @param int $value
     * @return bool
     */
    public function updateUsage($tenantId, $metricType, $value) {
        $startDate = date('Y-m-01');
        $endDate = date('Y-m-t');

        // Check if record exists
        $sql = "SELECT id FROM {$this->table}
                WHERE tenant_id = :tenant_id
                AND metric_type = :metric_type
                AND period_start = :period_start
                AND period_end = :period_end
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':metric_type', $metricType);
        $stmt->bindValue(':period_start', $startDate);
        $stmt->bindValue(':period_end', $endDate);
        $stmt->execute();

        $existing = $stmt->fetch();

        if ($existing) {
            // Update existing record
            $sql = "UPDATE {$this->table}
                    SET metric_value = :value
                    WHERE id = :id";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':value', $value, PDO::PARAM_INT);
            $stmt->bindValue(':id', $existing['id'], PDO::PARAM_INT);

            return $stmt->execute();
        } else {
            // Create new record
            return $this->create([
                'tenant_id' => $tenantId,
                'metric_type' => $metricType,
                'metric_value' => $value,
                'period_start' => $startDate,
                'period_end' => $endDate,
            ]);
        }
    }

    /**
     * Increment usage metric
     *
     * @param int $tenantId
     * @param string $metricType
     * @param int $increment
     * @return bool
     */
    public function incrementUsage($tenantId, $metricType, $increment = 1) {
        $current = $this->getCurrentUsage($tenantId, $metricType);
        return $this->updateUsage($tenantId, $metricType, $current + $increment);
    }
}
