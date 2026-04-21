<?php
$conn = new mysqli("localhost","root","","production_db");

$description = $_GET['description'] ?? '';
$customer    = $_GET['customer'] ?? '';
$po_no       = $_GET['po_no'] ?? '';

$response = [];

/* 🔹 RECORD DETAILS */
$stmt1 = $conn->prepare("
    SELECT * FROM record
    WHERE description=? AND customer=? AND po_no=?
");
$stmt1->bind_param("sss", $description, $customer, $po_no);
$stmt1->execute();
$result1 = $stmt1->get_result();
$response["record"] = $result1->fetch_assoc();

/* 🔹 DISPATCH HISTORY */
$stmt2 = $conn->prepare("
    SELECT dispatch_date,po_no,invoice_no, qty_dispatch, qty_cancelled, remarks
    FROM dispatch
    WHERE description=? AND customer=? AND po_no=?
    ORDER BY dispatch_date ASC
");
$stmt2->bind_param("sss", $description, $customer, $po_no);
$stmt2->execute();
$result2 = $stmt2->get_result();

$dispatch = [];
while($row = $result2->fetch_assoc()){
    $dispatch[] = $row;
}

$response["dispatch"] = $dispatch;

echo json_encode($response);
?>
