<?php
// FILE: /app/models/Payment.php

/**
 * SplashDesk - Payment Model
 *
 * Manages payments
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class Payment extends Model {

    protected $table = 'payments';
    protected $hasTenant = true;

    /**
     * Get payments for an invoice
     *
     * @param int $invoiceId
     * @return array
     */
    public function getByInvoice($invoiceId) {
        $sql = "SELECT * FROM {$this->table} WHERE invoice_id = :invoice_id ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':invoice_id', $invoiceId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get total paid amount for invoice
     *
     * @param int $invoiceId
     * @return float
     */
    public function getTotalPaid($invoiceId) {
        $sql = "SELECT SUM(amount) as total FROM {$this->table}
                WHERE invoice_id = :invoice_id AND status = 'completed'";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':invoice_id', $invoiceId, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch();
        return $result['total'] ? (float) $result['total'] : 0;
    }
}
