<?php
include "db.php";

$description = $_GET['description'] ?? '';
$customer = $_GET['customer'] ?? '';

$data = [
    "po_qty" => 0,
    "dispatched" => 0,
    "balance" => 0
];

if($description && $customer){

    // ✅ 1. GET PO QTY (CHECK BOTH customer + new_customer)
    $stmt1 = $conn->prepare("
        SELECT po_qty
        FROM record
        WHERE description=? 
        AND (customer=? OR new_customer=?)
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt1->bind_param("sss", $description, $customer, $customer);
    $stmt1->execute();
    $row1 = $stmt1->get_result()->fetch_assoc();

    $po = (int)($row1['po_qty'] ?? 0);

    // ✅ 2. TOTAL DISPATCHED (dispatch table uses only 'customer')
    $stmt2 = $conn->prepare("
        SELECT SUM(qty_dispatch) as total_dispatched
        FROM dispatch
        WHERE description=? AND customer=?
    ");
    $stmt2->bind_param("ss", $description, $customer);
    $stmt2->execute();
    $row2 = $stmt2->get_result()->fetch_assoc();

    $dispatched = (int)($row2['total_dispatched'] ?? 0);

    // ✅ 3. BALANCE
    $balance = $po - $dispatched;
    if($balance < 0) $balance = 0;

    $data["po_qty"] = $po;
    $data["dispatched"] = $dispatched;
    $data["balance"] = $balance;
}

echo json_encode($data);
?>