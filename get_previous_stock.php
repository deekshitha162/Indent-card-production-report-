<?php
include "db.php";

$description = $_GET['description'] ?? '';

$data = [
    "previous_stock" => 0,
    "make_to_stock" => 0
];

if(!empty($description)){

    // TOTAL PRODUCTION
    $stmtRec = $conn->prepare("
        SELECT SUM(planned_qty) AS total_planned 
        FROM record 
        WHERE description=?
    ");
    $stmtRec->bind_param("s", $description);
    $stmtRec->execute();
    $rec = $stmtRec->get_result()->fetch_assoc();
    $total_planned = $rec['total_planned'] ?? 0;

    // TOTAL DISPATCH
    $stmtDisp = $conn->prepare("
        SELECT SUM(qty_dispatch) AS total_dispatched 
        FROM dispatch 
        WHERE description=?
    ");
    $stmtDisp->bind_param("s", $description);
    $stmtDisp->execute();
    $disp = $stmtDisp->get_result()->fetch_assoc();
    $total_dispatched = $disp['total_dispatched'] ?? 0;

    // FINAL STOCK
    $stock = $total_planned - $total_dispatched;

    $data["previous_stock"] = $stock;
    $data["make_to_stock"] = 0;
}

echo json_encode($data);
?>