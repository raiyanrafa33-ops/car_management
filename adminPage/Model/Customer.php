<?php
class Customer
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Every customer, without the password hash.
    public function all(): array
    {
        $sql = "SELECT id, full_name AS name, email
                FROM users ORDER BY id";
        return $this->pdo->query($sql)->fetchAll();
    }
}
