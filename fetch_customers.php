<?php
include "db.php";

$search = $_GET['search'] ?? '';

$data = [];
$like = "%".$search."%";

// ✅ ONLY customers table use
$stmt = $conn->prepare("
    SELECT customer 
    FROM customers 
    WHERE customer LIKE ?
");
$stmt->bind_param("s", $like);
$stmt->execute();

$res = $stmt->get_result();

while($row = $res->fetch_assoc()){
    $data[] = $row['customer'];
}

echo json_encode($data);
?>