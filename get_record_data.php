<?php
include "db.php";

$description = $_GET['description'] ?? '';

$data = [
    "previous_stock" => 0,
    "make_to_stock" => 0
];

if(!empty($description)){

    /* =========================
       1. GET previous_stock (FROM DISPATCH)
    ========================= */
    $q1 = $conn->prepare("
        SELECT qty_balance 
        FROM dispatch 
        WHERE TRIM(LOWER(description)) = TRIM(LOWER(?))
        ORDER BY id DESC 
        LIMIT 1
    ");

    if($q1){
        $q1->bind_param("s", $description);
        $q1->execute();
        $res1 = $q1->get_result()->fetch_assoc();

        if($res1){
            $data["previous_stock"] = (int)$res1['qty_balance'];
        }
    }

    /* =========================
       2. GET make_to_stock (FROM RECORD)
    ========================= */
    $q2 = $conn->prepare("
        SELECT make_to_stock 
        FROM record 
        WHERE TRIM(LOWER(description)) = TRIM(LOWER(?))
        ORDER BY id DESC 
        LIMIT 1
    ");

    if($q2){
        $q2->bind_param("s", $description);
        $q2->execute();
        $res2 = $q2->get_result()->fetch_assoc();

        if($res2){
            $data["make_to_stock"] = (int)$res2['make_to_stock'];
        }
    }
}

header('Content-Type: application/json');
echo json_encode($data);
?>