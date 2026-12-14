<?php
/**
 * Base Model cung cấp kết nối PDO dùng chung
 */
class Model
{
    protected ?PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function isConnected(): bool
    {
        return $this->db !== null;
    }
}

