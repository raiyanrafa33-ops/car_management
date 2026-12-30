<?php
class Inbox {
    private PDO $db;
    private string $table;
    public function __construct(PDO $db, bool $feedback) {
        $this->db = $db;
        $this->table = $feedback ? 'feedback' : 'contact_messages';
    }

    public function search(string $query, int $page): array {
        $where = "WHERE LOCATE(?,name)>0 OR LOCATE(?,email)>0 OR LOCATE(?,message)>0";
        $params = [$query,$query,$query];
        $count = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} $where");
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $pages = max(1,(int)ceil($total/10));
        $page = max(1,min($pages,$page));
        $offset = ($page-1)*10;
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} $where ORDER BY created_at DESC,id DESC LIMIT 10 OFFSET $offset");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        return compact('rows','total','page','pages');
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id=?");
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }
}
