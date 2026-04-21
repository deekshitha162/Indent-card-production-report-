<?php
$conn = new mysqli("localhost","root","","production_db");

$sql = "SELECT DISTINCT description FROM record ORDER BY description ASC";
$result = $conn->query($sql);

while($row = $result->fetch_assoc()){
    echo "<div class='qs-chip' onclick=\"selectDescription('".$row['description']."')\">
            ".$row['description']."
          </div>";
}
?>