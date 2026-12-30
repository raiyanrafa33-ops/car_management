<?php
class Order
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Every order with the customer's name and the car's name.
    // LEFT JOIN keeps an order even if its car was deleted later.
    public function all(): array
    {
        $sql = "SELECT o.id,o.order_code,o.user_id AS customer_id,u.full_name AS customer_name,
                o.car_model AS vehicle,o.total_amount AS amount,o.order_status AS status,
                o.payment_status,o.unit_price,DATE_FORMAT(o.created_at,'%d %b %Y') AS order_date
                FROM orders o JOIN users u ON u.id=o.user_id
                ORDER BY o.id DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function updateStatus(int $id,string $status): bool {
        $db=$this->pdo;
        $db->beginTransaction();
        $q=$db->prepare("SELECT * FROM orders WHERE id=? FOR UPDATE");
        $q->execute([$id]);
        $order=$q->fetch();
        $next=['Pending'=>'Confirmed','Confirmed'=>'In Transit','In Transit'=>'Delivered','Cancellation Requested'=>'Cancelled'];
        if(!$order || ($next[$order['order_status']]??'')!==$status){
            $db->rollBack();return false;
        }
        $db->prepare("UPDATE orders SET order_status=? WHERE id=?")->execute([$status,$id]);
        $state=['Delivered'=>'Sold','Cancelled'=>'Available'][$status]??'Reserved';
        $db->prepare("UPDATE cars SET availability=? WHERE id=?")->execute([$state,$order['car_id']]);
        return $db->commit();
    }
}
