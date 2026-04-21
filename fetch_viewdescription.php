<?php
$conn = new mysqli("localhost", "root", "", "production_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$term = $_GET['term'] ?? '';

if(!empty($term)){

    $stmt = $conn->prepare("
        SELECT DISTINCT description 
        FROM production_reports 
        WHERE description LIKE CONCAT('%', ?, '%')
        LIMIT 10
    ");

    $stmt->bind_param("s", $term);
    $stmt->execute();
    $result = $stmt->get_result();

    while($row = $result->fetch_assoc()){
        echo "<div style='padding:8px; cursor:pointer;' 
            onclick=\"selectDescription('".$row['description']."')\">
            ".$row['description']."
        </div>";
    }
}
?>