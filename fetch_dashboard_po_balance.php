<?php
include "db.php";

$description = $_GET['description'] ?? '';

if($description == ''){
    echo json_encode([]);
    exit;
}

$sql = "
SELECT 
    r.card_no,
    r.description,
    r.part_no,
    r.customer,
    r.po_no,
    r.po_date,
    r.mo_no,
    r.prev_mo_no,
    r.po_accepted_date,
    r.po_due_date,
    r.po_qty,

    COALESCE(SUM(d.qty_dispatch),0) AS dispatch_qty,

    (r.po_qty - COALESCE(SUM(d.qty_dispatch),0)) AS balance_qty

FROM record r

LEFT JOIN dispatch d 
    ON r.po_no = d.po_no   -- 🔥 IMPORTANT FIX (use PO instead of description)

WHERE r.description = ?

GROUP BY 
    r.card_no,
    r.description,
    r.part_no,
    r.customer,
    r.po_no,
    r.po_date,
    r.mo_no,
    r.prev_mo_no,
    r.po_accepted_date,
    r.po_due_date,
    r.po_qty

HAVING balance_qty > 0
";

$stmt = $conn->prepare($sql);

if(!$stmt){
    die("SQL ERROR: " . $conn->error);
}

$stmt->bind_param("s", $description);
$stmt->execute();

$result = $stmt->get_result();

$data = [];

while($row = $result->fetch_assoc()){
    $data[] = $row;
}

echo json_encode($data);
?>