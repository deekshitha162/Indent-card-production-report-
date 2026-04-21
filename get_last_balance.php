<?php
include "db.php";

$description = $_GET['description'] ?? '';

$data = ["qty_balance" => 0];

if(!empty($description)){

    $q = $conn->prepare("
        SELECT qty_balance 
        FROM dispatch 
        WHERE description = ?
        ORDER BY id DESC 
        LIMIT 1
    ");

    $q->bind_param("s", $description);
    $q->execute();

    $res = $q->get_result()->fetch_assoc();

    if($res){
        $data["qty_balance"] = (int)$res['qty_balance'];
    }
}

echo json_encode($data);
?>