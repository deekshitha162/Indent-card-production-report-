<?php
$conn = new mysqli("localhost", "root", "", "production_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$query = "SELECT DISTINCT customer FROM dispatch ORDER BY customer ASC";
$result = $conn->query($query);

$data = [];

while($row = $result->fetch_assoc()){
    $data[] = $row;
}

echo json_encode($data);