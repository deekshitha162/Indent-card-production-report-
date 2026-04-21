<?php
include "db.php";

$search = trim($_GET['search'] ?? '');
$mode = $_GET['mode'] ?? 'existing';

if(empty($search)){
    echo json_encode([]);
    exit;
}

$data = [];
$like = "%" . $search . "%";

if($mode === "existing"){
    $stmt = $conn->prepare("
        SELECT customer AS name
        FROM customers
        WHERE customer LIKE ?
    ");
} elseif($mode === "new") {
    $stmt = $conn->prepare("
        SELECT customer AS name
        FROM new_customers
        WHERE customer LIKE ?
    ");
} else {
    echo json_encode([]);
    exit;
}

$stmt->bind_param("s", $like);
$stmt->execute();
$res = $stmt->get_result();

while($row = $res->fetch_assoc()){
    $data[] = $row['name'];
}

echo json_encode($data);