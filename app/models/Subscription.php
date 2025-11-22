<?php
// FILE: /app/models/Subscription.php

/**
 * SplashDesk - Subscription Model
 *
 * Manages tenant subscriptions
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class Subscription extends Model {

    protected $table = 'tenant_subscriptions';
    protected $hasTenant = false;

    /**
     * Get active subscription for tenant
     *
     * @param int $tenantId
     * @return array|null
     */
    public function getActiveTenantSubscription($tenantId) {
        $sql = "SELECT s.*, p.*,
                       s.id as subscription_id,
                       p.id as plan_id
                FROM {$this->table} s
                INNER JOIN plans p ON s.plan_id = p.id
                WHERE s.tenant_id = :tenant_id
                AND s.status IN ('active', 'trialing')
                ORDER BY s.created_at DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Check if tenant has reached limit
     *
     * @param int $tenantId
     * @param string $limitType (agents, tickets, storage)
     * @param int $currentValue
     * @return bool
     */
    public function hasReachedLimit($tenantId, $limitType, $currentValue) {
        $subscription = $this->getActiveTenantSubscription($tenantId);

        if (!$subscription) {
            return true; // No active subscription
        }

        switch ($limitType) {
            case 'agents':
                return $currentValue >= $subscription['max_agents'];
            case 'tickets':
                return $currentValue >= $subscription['max_tickets_per_month'];
            case 'storage':
                return $currentValue >= $subscription['max_storage_mb'];
            default:
                return false;
        }
    }

    /**
     * Get subscription with usage data
     *
     * @param int $tenantId
     * @return array|null
     */
    public function getWithUsage($tenantId) {
        $subscription = $this->getActiveTenantSubscription($tenantId);

        if (!$subscription) {
            return null;
        }

        // Get usage data
        $usageModel = new UsageRecord();

        $ticketsUsage = $usageModel->getCurrentUsage($tenantId, 'tickets');
        $agentsUsage = $usageModel->getCurrentUsage($tenantId, 'agents');
        $storageUsage = $usageModel->getCurrentUsage($tenantId, 'storage');

        $subscription['usage'] = [
            'tickets' => [
                'current' => $ticketsUsage,
                'limit' => $subscription['max_tickets_per_month'],
                'percentage' => $subscription['max_tickets_per_month'] > 0 ? round(($ticketsUsage / $subscription['max_tickets_per_month']) * 100, 2) : 0,
            ],
            'agents' => [
                'current' => $agentsUsage,
                'limit' => $subscription['max_agents'],
                'percentage' => $subscription['max_agents'] > 0 ? round(($agentsUsage / $subscription['max_agents']) * 100, 2) : 0,
            ],
            'storage' => [
                'current' => $storageUsage,
                'limit' => $subscription['max_storage_mb'],
                'percentage' => $subscription['max_storage_mb'] > 0 ? round(($storageUsage / $subscription['max_storage_mb']) * 100, 2) : 0,
            ],
        ];

        return $subscription;
    }
}
