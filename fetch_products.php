<?php
include "db.php";

$search = $_GET['search'] ?? '';

if(!empty($search)){
    $stmt = $conn->prepare("
        SELECT * FROM production_reports 
        WHERE description LIKE ? OR part_no LIKE ?
        ORDER BY id DESC
    ");

    $like = "%$search%";
    $stmt->bind_param("ss", $like, $like);
}else{
    $stmt = $conn->prepare("
        SELECT * FROM production_reports 
        ORDER BY id DESC
    ");
}

$stmt->execute();
$result = $stmt->get_result();

$data = [];

while($row = $result->fetch_assoc()){
    $data[] = $row;
}

echo json_encode($data);