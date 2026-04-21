<?php
include "db.php";

$search = trim($_GET['search'] ?? '');

if(empty($search)){
    echo json_encode([]);
    exit;
}

$like = "%" . $search . "%";

$stmt = $conn->prepare("
    SELECT DISTINCT description, part_no
    FROM production_reports
    WHERE description LIKE ?
    LIMIT 10
");

$stmt->bind_param("s", $like);
$stmt->execute();

$result = $stmt->get_result();
$data = [];

while($row = $result->fetch_assoc()){
    $data[] = [
        "description" => $row['description'],
        "part_no" => $row['part_no'],
        "label" => $row['description'] . " (" . $row['part_no'] . ")"
    ];
}

echo json_encode($data);