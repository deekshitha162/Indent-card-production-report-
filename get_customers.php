<?php
$conn = new mysqli("localhost", "root", "", "production_db");

$res = $conn->query("SELECT DISTINCT customer FROM customers");

$data = [];

while($row = $res->fetch_assoc()){
    $data[] = $row['customer'];
}

echo json_encode($data);