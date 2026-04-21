<?php
$conn = new mysqli("localhost", "root", "", "production_db");

$description = trim($_POST['description']);
$customer    = trim($_POST['customer']);
$po_no       = trim($_POST['po_no']);
$cancel_qty  = (int)$_POST['cancel_qty'];

if(!$description || !$customer || !$po_no || $cancel_qty <= 0){
    die("Invalid data");
}

/* =========================
   INSERT CANCEL RECORD
========================= */
$insert = $conn->prepare("
    INSERT INTO dispatch 
    (description, part_no, customer, dispatch_date, total_qty, qty_dispatch, qty_balance, invoice_no, po_no, remarks, qty_cancelled)
    VALUES (?, '', ?, NOW(), 0, 0, 0, '', ?, 'CANCEL', ?)
");

$insert->bind_param("sssi",
    $description,
    $customer,
    $po_no,
    $cancel_qty
);

if(!$insert->execute()){
    die("Insert failed: " . $conn->error);
}

/* =========================
   UPDATE RECORD
========================= */
$update = $conn->prepare("
    UPDATE record
    SET po_pending_qty = GREATEST(po_pending_qty - ?, 0)
    WHERE TRIM(description)=TRIM(?)
    AND TRIM(customer)=TRIM(?)
    AND TRIM(po_no)=TRIM(?)
");

$update->bind_param("isss",
    $cancel_qty,
    $description,
    $customer,
    $po_no
);
$update->execute();

echo "success";
?>