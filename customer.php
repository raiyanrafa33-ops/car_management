
<?php
class Customer {
    private mysqli $db;

    public function __construct(mysqli $db) {
        $this->db = $db;
    }

    public function isTaken(string $field, string $value): bool {
        if (!in_array($field, ['username', 'email'], true)) return true;
        $st = $this->db->prepare("SELECT id FROM customers WHERE $field = ? LIMIT 1");
        $st->bind_param("s", $value);
        $st->execute();
        return $st->get_result()->num_rows > 0;
    }

    public function create(array $d): int {
        $hash = password_hash($d['password'], PASSWORD_DEFAULT);
        try {
            $st = $this->db->prepare("INSERT INTO customers (full_name, username, email, phone, password) VALUES (?,?,?,?,?)");
            $st->bind_param("sssss", $d['full_name'], $d['username'], $d['email'], $d['phone'], $hash);
            $st->execute();
            return (int)$this->db->insert_id;
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1062) throw $ex;
            return 0;
        }
    }

    public function findByLogin(string $login): ?array {
        $st = $this->db->prepare("SELECT * FROM customers WHERE username = ? OR email = ? LIMIT 1");
        $st->bind_param("ss", $login, $login);
        $st->execute();
        return $st->get_result()->fetch_assoc() ?: null;
    }

    public function saveToken(int $id, string $token, int $expires): void {
        $hash = hash('sha256', $token);
        $date = date('Y-m-d H:i:s', $expires);
        $st = $this->db->prepare("INSERT INTO remember_tokens (customer_id, token_hash, expires_at) VALUES (?,?,?)");
        $st->bind_param("iss", $id, $hash, $date);
        $st->execute();
    }

    public function findByToken(string $token): ?array {
        $hash = hash('sha256', $token);
        $st = $this->db->prepare("SELECT c.* FROM remember_tokens t JOIN customers c ON c.id = t.customer_id WHERE t.token_hash = ? AND t.expires_at > NOW() LIMIT 1");
        $st->bind_param("s", $hash);
        $st->execute();
        return $st->get_result()->fetch_assoc() ?: null;
    }

    public function deleteTokens(int $id): void {
        $st = $this->db->prepare("DELETE FROM remember_tokens WHERE customer_id = ?");
        $st->bind_param("i", $id);
        $st->execute();
    }
}
