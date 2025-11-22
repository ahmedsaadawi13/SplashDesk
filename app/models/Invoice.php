<?php
// FILE: /app/models/Invoice.php

/**
 * SplashDesk - Invoice Model
 *
 * Manages invoices
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class Invoice extends Model {

    protected $table = 'invoices';
    protected $hasTenant = true;

    /**
     * Generate unique invoice number
     *
     * @return string
     */
    public function generateInvoiceNumber() {
        $year = date('Y');
        $month = date('m');

        $sql = "SELECT invoice_number FROM {$this->table}
                WHERE invoice_number LIKE :pattern
                ORDER BY id DESC LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':pattern', "INV-$year-$month%");
        $stmt->execute();
        $last = $stmt->fetch();

        if ($last) {
            $lastNumber = (int) substr($last['invoice_number'], -4);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return sprintf('INV-%s-%s-%04d', $year, $month, $nextNumber);
    }

    /**
     * Get invoices for tenant with pagination
     *
     * @param int $tenantId
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getByTenant($tenantId, $limit = 20, $offset = 0) {
        return $this->findAll($tenantId, [], 'created_at DESC', $limit, $offset);
    }

    /**
     * Get invoice with payments
     *
     * @param int $invoiceId
     * @param int $tenantId
     * @return array|null
     */
    public function getWithPayments($invoiceId, $tenantId) {
        $invoice = $this->findById($invoiceId, $tenantId);

        if (!$invoice) {
            return null;
        }

        // Get payments for this invoice
        $sql = "SELECT * FROM payments WHERE invoice_id = :invoice_id ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':invoice_id', $invoiceId, PDO::PARAM_INT);
        $stmt->execute();

        $invoice['payments'] = $stmt->fetchAll();

        return $invoice;
    }
}
