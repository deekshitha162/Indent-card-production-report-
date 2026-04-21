<?php
include "db.php";

$description = $_GET['description'] ?? '';

$data = [];

if(!empty($description)){

    $stmt = $conn->prepare("
        SELECT mo_no 
        FROM record 
        WHERE description = ? 
        ORDER BY mo_no DESC 
        LIMIT 1
    ");

    $stmt->bind_param("s", $description);
    $stmt->execute();

    $result = $stmt->get_result();

    if($row = $result->fetch_assoc()){
        $data = $row;
    } else {
        $data = ["mo_no" => 0];
    }
}

echo json_encode($data);
?>