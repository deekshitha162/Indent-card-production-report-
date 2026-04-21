<?php
$conn = new mysqli("localhost", "root", "", "production_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$description = $_GET['description'] ?? '';
$data = [];

if (!empty($description)) {

    $stmt = $conn->prepare("

    /* =========================
       PART 1: RECORD BASED
    ========================= */
    SELECT 
        r.customer,
        r.po_no,
        r.po_date,
        r.po_qty,
        r.planned_qty,

        COALESCE(SUM(d.qty_dispatch),0) AS dispatch_qty,
        COALESCE(SUM(d.qty_cancelled),0) AS cancelled_qty,
        MAX(d.dispatch_date) AS dispatch_date

    FROM record r

    LEFT JOIN dispatch d
        ON TRIM(r.description) = TRIM(d.description)
        AND TRIM(r.customer) = TRIM(d.customer)
        AND TRIM(r.po_no) = TRIM(d.po_no)

    WHERE TRIM(r.description) = TRIM(?)

    GROUP BY r.id


    UNION ALL


    /* =========================
       PART 2: DISPATCH ONLY (NO RECORD)
    ========================= */
    SELECT 
        d.customer,
        d.po_no,
        '' AS po_date,
        0 AS po_qty,
        0 AS planned_qty,

        COALESCE(SUM(d.qty_dispatch),0) AS dispatch_qty,
        COALESCE(SUM(d.qty_cancelled),0) AS cancelled_qty,
        MAX(d.dispatch_date) AS dispatch_date

    FROM dispatch d

    LEFT JOIN record r
        ON TRIM(r.description) = TRIM(d.description)
        AND TRIM(r.customer) = TRIM(d.customer)
        AND TRIM(r.po_no) = TRIM(d.po_no)

    WHERE TRIM(d.description) = TRIM(?)
    AND r.id IS NULL

    GROUP BY d.customer, d.po_no

    ORDER BY dispatch_date ASC
    ");

    $stmt->bind_param("ss", $description, $description);
    $stmt->execute();
    $res = $stmt->get_result();

    while($row = $res->fetch_assoc()){

        $po_qty    = (int)$row['po_qty'];
        $dispatch  = (int)$row['dispatch_qty'];
        $cancelled = (int)$row['cancelled_qty'];

        /* =========================
           FINAL CALCULATION
        ========================= */
        $pending = $po_qty - ($dispatch + $cancelled);
        if($pending < 0) $pending = 0;

        /* =========================
           STATUS LOGIC
        ========================= */
        if(strtolower(trim($row['customer'])) === "make to stock"){
            $status = "Stocked";
        } else {
            if($pending > 0){
                $status = "Pending";
            } else {
                $status = "Completed";
            }
        }

        $data[] = [
            "customer"       => $row['customer'],
            "po_no"          => $row['po_no'],
            "po_date"        => $row['po_date'],
            "po_qty"         => $po_qty,
            "planned"        => $row['planned_qty'],
            "dispatch_date"  => $row['dispatch_date'] ?? '',
            "dispatch_qty"   => $dispatch,
            "cancelled_qty"  => $cancelled,
            "po_pending"     => $pending,
            "status"         => $status
        ];
    }
}

echo json_encode($data);
?>