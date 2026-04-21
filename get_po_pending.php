<?php
$conn = new mysqli("localhost", "root", "", "production_db");

$description = $_GET['description'] ?? '';
$customer    = $_GET['customer'] ?? '';
$po_no       = $_GET['po_no'] ?? '';

$data = [];

if($description && $customer && $po_no){

    $stmt = $conn->prepare("
        SELECT po_pending_qty
        FROM record
        WHERE TRIM(description)=TRIM(?)
        AND TRIM(customer)=TRIM(?)
        AND TRIM(po_no)=TRIM(?)
    ");

    $stmt->bind_param("sss", $description, $customer, $po_no);
    $stmt->execute();
    $res = $stmt->get_result();

    if($row = $res->fetch_assoc()){
        $data = [
            "found" => true,
            "pending" => (int)$row['po_pending_qty']
        ];
    } else {
        $data = [
            "found" => false
        ];
    }
}

echo json_encode($data);