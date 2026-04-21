<?php
include "db.php";

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$customer = $_GET['customer'] ?? '';
$desc = $_GET['desc'] ?? '';

$sql = "SELECT * FROM record WHERE 1=1";

$params = [];
$types = "";

/* DATE FILTER */
if($from && $to){
    $sql .= " AND po_date BETWEEN ? AND ?";
    $params[] = $from;
    $params[] = $to;
    $types .= "ss";
}

/* CUSTOMER FILTER */
if($customer){
    $sql .= " AND customer LIKE ?";
    $params[] = "%$customer%";
    $types .= "s";
}

/* DESCRIPTION / PART NO FILTER */
if($desc){
    $sql .= " AND (description LIKE ? OR part_no LIKE ?)";
    $params[] = "%$desc%";
    $params[] = "%$desc%";
    $types .= "ss";
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);

if(!empty($params)){
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$data = [];

while($row = $result->fetch_assoc()){
    $data[] = $row;
}

echo json_encode($data);
?>