<?php
include "db.php";

$data = [];

$res1 = $conn->query("SELECT id, customer FROM customers");

while($row = $res1->fetch_assoc()){
    $data[] = [
        "id"=>$row['id'],
        "name"=>$row['customer'],
        
    ];
}

echo json_encode($data);