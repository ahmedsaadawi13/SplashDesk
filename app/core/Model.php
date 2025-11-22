<?php
// FILE: /app/core/Model.php

/**
 * SplashDesk - Base Model
 *
 * All models extend this base class
 * Provides common database operations with tenant isolation
 *
 * @package SplashDesk
 * @version 1.0.0
 */

class Model {

    /**
     * PDO database connection
     * @var PDO
     */
    protected $db;

    /**
     * Table name
     * @var string
     */
    protected $table;

    /**
     * Primary key column
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Whether table has tenant_id column
     * @var bool
     */
    protected $hasTenant = true;

    /**
     * Constructor
     */
    public function __construct() {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }

    /**
     * Find record by ID
     *
     * @param int $id
     * @param int|null $tenantId
     * @return array|null
     */
    public function findById($id, $tenantId = null) {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id";

        if ($this->hasTenant && $tenantId !== null) {
            $sql .= " AND tenant_id = :tenant_id";
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        if ($this->hasTenant && $tenantId !== null) {
            $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        }

        $stmt->execute();
        $result = $stmt->fetch();

        return $result ?: null;
    }

    /**
     * Find all records
     *
     * @param int|null $tenantId
     * @param array $conditions
     * @param string $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function findAll($tenantId = null, $conditions = [], $orderBy = null, $limit = null, $offset = 0) {
        $sql = "SELECT * FROM {$this->table}";
        $where = [];
        $params = [];

        if ($this->hasTenant && $tenantId !== null) {
            $where[] = "tenant_id = :tenant_id";
            $params[':tenant_id'] = $tenantId;
        }

        foreach ($conditions as $key => $value) {
            $where[] = "$key = :$key";
            $params[":$key"] = $value;
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        if ($orderBy) {
            $sql .= " ORDER BY $orderBy";
        }

        if ($limit !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        if ($limit !== null) {
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Create new record
     *
     * @param array $data
     * @return int|bool Last insert ID or false on failure
     */
    public function create($data) {
        $columns = array_keys($data);
        $placeholders = array_map(function($col) {
            return ":$col";
        }, $columns);

        $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ")
                VALUES (" . implode(', ', $placeholders) . ")";

        $stmt = $this->db->prepare($sql);

        foreach ($data as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }

        if ($stmt->execute()) {
            return $this->db->lastInsertId();
        }

        return false;
    }

    /**
     * Update record
     *
     * @param int $id
     * @param array $data
     * @param int|null $tenantId
     * @return bool
     */
    public function update($id, $data, $tenantId = null) {
        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = "$column = :$column";
        }

        $sql = "UPDATE {$this->table} SET " . implode(', ', $sets) .
               " WHERE {$this->primaryKey} = :id";

        if ($this->hasTenant && $tenantId !== null) {
            $sql .= " AND tenant_id = :tenant_id";
        }

        $stmt = $this->db->prepare($sql);

        foreach ($data as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }

        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        if ($this->hasTenant && $tenantId !== null) {
            $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        }

        return $stmt->execute();
    }

    /**
     * Delete record
     *
     * @param int $id
     * @param int|null $tenantId
     * @return bool
     */
    public function delete($id, $tenantId = null) {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id";

        if ($this->hasTenant && $tenantId !== null) {
            $sql .= " AND tenant_id = :tenant_id";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        if ($this->hasTenant && $tenantId !== null) {
            $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        }

        return $stmt->execute();
    }

    /**
     * Count records
     *
     * @param int|null $tenantId
     * @param array $conditions
     * @return int
     */
    public function count($tenantId = null, $conditions = []) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        $where = [];
        $params = [];

        if ($this->hasTenant && $tenantId !== null) {
            $where[] = "tenant_id = :tenant_id";
            $params[':tenant_id'] = $tenantId;
        }

        foreach ($conditions as $key => $value) {
            $where[] = "$key = :$key";
            $params[":$key"] = $value;
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        $result = $stmt->fetch();

        return (int) $result['count'];
    }

    /**
     * Execute raw query
     *
     * @param string $sql
     * @param array $params
     * @return PDOStatement
     */
    protected function query($sql, $params = []) {
        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        return $stmt;
    }
}
