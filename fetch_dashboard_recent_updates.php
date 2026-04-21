<?php
$conn = new mysqli("localhost", "root", "", "production_db");

$query = "
SELECT 
    description,
    SUM(qty_dispatch) as total_dispatch
FROM dispatch
GROUP BY description
ORDER BY total_dispatch DESC
LIMIT 6
";

$result = $conn->query($query);

$data = [];

while($row = $result->fetch_assoc()){
    $data[] = $row;
}

echo json_encode($data);