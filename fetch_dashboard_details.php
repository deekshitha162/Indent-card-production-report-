
<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "production_db");

if ($conn->connect_error) {
    echo json_encode(["error" => "Database connection failed"]);
    exit;
}

$description = trim($_GET['description'] ?? '');

if ($description === '') {
    echo json_encode(["error" => "Description is required"]);
    exit;
}

$query = "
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
    r.planned_qty,

    /* DISPATCH DATA (FIXED) */
    MAX(d.dispatch_date) AS dispatch_date,
    MAX(d.invoice_no) AS invoice_no,
    COALESCE(SUM(d.qty_dispatch),0) AS dispatch_qty,
    MAX(d.remarks) AS remarks

FROM record r

LEFT JOIN dispatch d 
    ON r.description = d.description
    AND r.po_no = d.po_no
    AND r.customer = d.customer

WHERE r.description = ?

GROUP BY r.card_no

ORDER BY r.card_no ASC
";

$stmt = $conn->prepare($query);

if (!$stmt) {
    echo json_encode(["error" => "Prepare failed: " . $conn->error]);
    exit;
}

$stmt->bind_param("s", $description);
$stmt->execute();

$result = $stmt->get_result();

$data = [];

while ($row = $result->fetch_assoc()) {

    // SAFE VALUES
    $po_qty = $row['po_qty'] ?? 0;
    $dispatch = $row['dispatch_qty'] ?? 0;

    // CALCULATE BALANCE (SERVER SIDE)
    $balance = $po_qty - $dispatch;
    if ($balance < 0) $balance = 0;

    $row['balance'] = $balance;

    $data[] = $row;
}

echo json_encode($data);

$stmt->close();
$conn->close();
?>
