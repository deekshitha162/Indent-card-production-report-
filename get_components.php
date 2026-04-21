<?php
include "db.php"; // better than new connection again

$res = $conn->query("
    SELECT DISTINCT description, part_no 
    FROM production_reports
    ORDER BY description ASC
");

$data = [];

if($res){
    while($row = $res->fetch_assoc()){
        $data[] = $row;
    }
}

echo json_encode($data);