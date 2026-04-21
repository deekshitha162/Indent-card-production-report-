<?php
include "db.php";

$description = $_GET['description'] ?? '';

$data = [];

if($description){

    $stmt = $conn->prepare("
        SELECT customer, SUM(qty_dispatch) as total_dispatch
        FROM dispatch
        WHERE description = ?
        GROUP BY customer
    ");
    $stmt->bind_param("s",$description);
    $stmt->execute();
    $res = $stmt->get_result();

    while($row = $res->fetch_assoc()){
        $data[] = $row;
    }

    // get latest balance
    $stmt2 = $conn->prepare("
        SELECT qty_balance 
        FROM dispatch
        WHERE description=?
        ORDER BY id DESC LIMIT 1
    ");
    $stmt2->bind_param("s",$description);
    $stmt2->execute();

    $bal = $stmt2->get_result()->fetch_assoc();

    $data_final = [
        "balance" => $bal['qty_balance'] ?? 0,
        "customers" => $data
    ];

    echo json_encode($data_final);
}