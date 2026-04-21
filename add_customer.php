<?php
include "db.php";

$name = trim($_POST['name'] ?? '');
$type = $_POST['type'] ?? 'customer';

if(!empty($name)){

    if($type === "customer"){

        $check = $conn->prepare("
            SELECT id FROM customers 
            WHERE TRIM(customer) = ?
            LIMIT 1
        ");
        $check->bind_param("s", $name);
        $check->execute();
        $res = $check->get_result();

        if($res->num_rows == 0){
            $stmt = $conn->prepare("
                INSERT INTO customers (customer) 
                VALUES (?)
            ");
            $stmt->bind_param("s", $name);
            $stmt->execute();
        }

    }else if($type === "new"){   // ✅ FIX

        $check = $conn->prepare("
            SELECT id FROM new_customers 
            WHERE TRIM(customer) = ?
            LIMIT 1
        ");
        $check->bind_param("s", $name);
        $check->execute();
        $res = $check->get_result();

        if($res->num_rows == 0){
            $stmt = $conn->prepare("
                INSERT INTO new_customers (customer)  // ✅ FIX
                VALUES (?)
            ");
            $stmt->bind_param("s", $name);
            $stmt->execute();
        }

    }
}

echo "success";
?>