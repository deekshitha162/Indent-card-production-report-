<?php
include "db.php";

$description = $_GET['description'] ?? '';

if($description == ''){
    echo json_encode([]);
    exit;
}

$sql = "
SELECT *
FROM dispatch
WHERE description = ?
AND po_no NOT IN (
    SELECT po_no FROM record WHERE description = ?
)
ORDER BY dispatch_date DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $description, $description);
$stmt->execute();

$result = $stmt->get_result();

$data = [];

while($row = $result->fetch_assoc()){
    $data[] = $row;
}

echo json_encode($data);
?>