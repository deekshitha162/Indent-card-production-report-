<?php
$conn = new mysqli("localhost", "root", "", "production_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$month = $_GET['month'] ?? '';
$year = $_GET['year'] ?? '';
$customer = $_GET['customer'] ?? '';
$part = $_GET['part'] ?? ''; // ✅ IMPORTANT

$query = "SELECT * FROM dispatch WHERE 1=1";

// MONTH FILTER
if(!empty($month)){
    $query .= " AND DATE_FORMAT(dispatch_date, '%Y-%m') = '$month'";
}

// YEAR FILTER
if(!empty($year)){
    $query .= " AND YEAR(dispatch_date) = '$year'";
}

// CUSTOMER FILTER
if(!empty($customer)){
    $query .= " AND customer LIKE '%$customer%'";
}

// ✅ PART NO FILTER (MAIN FIX)
if(!empty($part)){
    $query .= " AND part_no LIKE '%$part%'";
}

$query .= " ORDER BY dispatch_date DESC";

$result = $conn->query($query);

$data = [];

while($row = $result->fetch_assoc()){
    $data[] = $row;
}

echo json_encode($data);
?>