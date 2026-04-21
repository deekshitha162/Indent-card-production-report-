<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "production_db");

if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed"]);
    exit;
}

$description = $_GET['description'] ?? '';

$data = [];

if(!empty($description)){

    $stmt = $conn->prepare("
        SELECT 
            dispatch_date,
            description,
            customer,
            part_no,
            po_no,
            invoice_no,
            qty_dispatch
        FROM dispatch
        WHERE description = ?
        ORDER BY dispatch_date ASC
    ");

    if($stmt){
        $stmt->bind_param("s", $description);
        $stmt->execute();
        $result = $stmt->get_result();

        while($row = $result->fetch_assoc()){
            $data[] = $row;
        }
    }
}

echo json_encode($data);