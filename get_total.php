<?php
include "db.php";

$description = $_GET['description'] ?? '';

$total = 0;
$balance = 0;

if(!empty($description)){

    // 1️⃣ Get latest record (planned + previous stock)
    $stmtRec = $conn->prepare("
        SELECT planned_qty, previous_stock
        FROM record
        WHERE description=?
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmtRec->bind_param("s", $description);
    $stmtRec->execute();
    $rec = $stmtRec->get_result()->fetch_assoc();

    $planned = (int)($rec['planned_qty'] ?? 0);
    $prev_stock = (int)($rec['previous_stock'] ?? 0);

    // ✅ TOTAL STOCK
    $total = $planned + $prev_stock;

    // 2️⃣ TOTAL DISPATCH (ALL CUSTOMERS)
    $stmtDisp = $conn->prepare("
        SELECT SUM(qty_dispatch) AS total_dispatched
        FROM dispatch
        WHERE description=?
    ");
    $stmtDisp->bind_param("s", $description);
    $stmtDisp->execute();
    $disp = $stmtDisp->get_result()->fetch_assoc();

    $total_dispatched = (int)($disp['total_dispatched'] ?? 0);

    // 3️⃣ FINAL BALANCE
    $balance = $total - $total_dispatched;

    if($balance < 0){
        $balance = 0; // safety
    }
}

echo json_encode([
    "total" => $total,
    "balance" => $balance
]);
?>