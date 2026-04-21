<?php
include "db.php";

$description = $_GET['description'] ?? '';
$customer = $_GET['customer'] ?? '';

$data = [];

if(!empty($description) && !empty($customer)){

    $stmt = $conn->prepare("
        SELECT * 
        FROM dispatch 
        WHERE description=? 
        AND customer=? 
        AND dispatch_date IS NOT NULL
        AND qty_dispatch IS NOT NULL
        ORDER BY dispatch_date DESC, id DESC
    ");

    $stmt->bind_param("ss", $description, $customer);
    $stmt->execute();

    $res = $stmt->get_result();

    while($row = $res->fetch_assoc()){
        $data[] = $row;
    }
}

header('Content-Type: application/json');
echo json_encode($data);
?>