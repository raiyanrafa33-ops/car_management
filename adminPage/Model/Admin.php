<?php
class Admin {
    private PDO $pdo;
    function __construct(PDO $pdo){$this->pdo=$pdo;}
    function account(int $id) {
        $q=$this->pdo->prepare("SELECT * FROM admins WHERE id=?");
        $q->execute([$id]);
        return $q->fetch();
    }
    function taken(int $id,string $login): bool {
        $q=$this->pdo->prepare("SELECT id FROM users WHERE username=? OR email=?
            UNION ALL SELECT id FROM admins WHERE id<>? AND (username=? OR email=?)");
        $q->execute([$login,$login,$id,$login,$login]);
        return (bool)$q->fetchColumn();
    }
    function save($id,$name,$username,$email,$hash,$old) {
        $q=$this->pdo->prepare("UPDATE admins SET display_name=?,username=?,email=?,password_hash=? WHERE id=? AND BINARY password_hash=?");
        $q->execute([$name,$username,$email,$hash,$id,$old]);
        return $q->rowCount()===1;
    }
}
