<?php
include "db.php";

/* =========================
   GENERATE CARD NUMBER
========================= */
$yearShort = date("y");   // 26
$monthNow  = date("m");   // 04

$prefix = $yearShort . $monthNow;

// get last number for same month
$stmtCard = $conn->prepare("
    SELECT card_no 
    FROM record 
    WHERE card_no LIKE CONCAT(?, '%')
    ORDER BY card_no DESC 
    LIMIT 1
");

$stmtCard->bind_param("s", $prefix);
$stmtCard->execute();
$resCard = $stmtCard->get_result()->fetch_assoc();

if($resCard){
    $last = substr($resCard['card_no'], -3); // last 3 digits
    $next = str_pad($last + 1, 3, '0', STR_PAD_LEFT);
} else {
    $next = "001";
}

$card_no = $prefix . $next;

/* =========================
   SHOW NEXT MO NUMBER (UI)
========================= */
$year = date("Y");
$month = date("m");

if ($month >= 4) {
    $start = $year . "-04-01";
    $end = ($year + 1) . "-03-31";
} else {
    $start = ($year - 1) . "-04-01";
    $end = $year . "-03-31";
}

$q = $conn->prepare("
    SELECT MAX(CAST(mo_no AS UNSIGNED)) AS last_mo 
    FROM record 
    WHERE po_date BETWEEN ? AND ?
");

$q->bind_param("ss", $start, $end);
$q->execute();

$res = $q->get_result()->fetch_assoc();
$mo_no = (!empty($res['last_mo'])) ? $res['last_mo'] + 1 : 1;

$prev_mo_no = $_POST['prev_mo_no'] ?? 0;
$previous_stock = 0;

/* =========================
   FORM SUBMIT
========================= */

$description = $_POST['description'] ?? '';
    $part_no = $_POST['part_no'] ?? '';
$customer = $_POST['customer'] ?? ''; 


if($_SERVER["REQUEST_METHOD"] == "POST"){
    // ✅ GET PREVIOUS STOCK (COMMON)
// TOTAL PRODUCTION
$stmtRec = $conn->prepare("
    SELECT SUM(planned_qty) AS total_planned 
    FROM record 
    WHERE description=?
");
$stmtRec->bind_param("s", $description);
$stmtRec->execute();
$rec = $stmtRec->get_result()->fetch_assoc();
$total_planned = $rec['total_planned'] ?? 0;

// TOTAL DISPATCH
$stmtDisp = $conn->prepare("
    SELECT SUM(qty_dispatch) AS total_dispatched 
    FROM dispatch 
    WHERE description=?
");
$stmtDisp->bind_param("s", $description);
$stmtDisp->execute();
$disp = $stmtDisp->get_result()->fetch_assoc();
$total_dispatched = $disp['total_dispatched'] ?? 0;

// FINAL STOCK
$previous_stock = $total_planned - $total_dispatched;
// ✅ CALCULATE NEW BALANCE

    $po_no = $_POST['po_no'] ?? '';
    $po_date = $_POST['po_date'] ?? '';

    $po_accepted_date = $_POST['po_accepted_date'] ?? '';
    $po_due_date = $_POST['po_due_date'] ?? '';

    $po_qty = (int)($_POST['po_qty'] ?? 0);
    $planned_qty = (int)($_POST['planned_qty'] ?? 0);
    $new_balance = $previous_stock;
    $card_release_date = $_POST['card_release_date'] ?? '';
    $new_customer = $_POST['new_customer'] ?? '';

    $po_pending_qty = (int)($_POST['po_pending_qty'] ?? 0);

    /* =======================
       1. MO NUMBER (INSERT)
    ======================= */
    $year = date("Y", strtotime($po_date));
    $month = date("m", strtotime($po_date));

    if ($month >= 4) {
        $start = $year . "-04-01";
        $end = ($year + 1) . "-03-31";
    } else {
        $start = ($year - 1) . "-04-01";
        $end = $year . "-03-31";
    }

    if(strtolower($customer) !== "make to stock"){

    $year = date("Y", strtotime($po_date));
    $month = date("m", strtotime($po_date));

    if ($month >= 4) {
        $start = $year . "-04-01";
        $end = ($year + 1) . "-03-31";
    } else {
        $start = ($year - 1) . "-04-01";
        $end = $year . "-03-31";
    }

    $stmt = $conn->prepare("
        SELECT MAX(CAST(mo_no AS UNSIGNED)) AS last_mo 
        FROM record 
        WHERE po_date BETWEEN ? AND ?
    ");
    $stmt->bind_param("ss", $start, $end);
    $stmt->execute();

    $res = $stmt->get_result()->fetch_assoc();
    $mo_no = (!empty($res['last_mo'])) ? $res['last_mo'] + 1 : 1;

} else {
    $mo_no = NULL; // 🔥 no MO for make to stock
}
/* =======================
   MAKE TO STOCK
======================= */
$make_to_stock = ($planned_qty + $previous_stock) - $po_qty;

if($make_to_stock < 0){
    $make_to_stock = 0;
}

/* =======================
   PO PENDING (INITIAL)
======================= */
if(strtolower($customer) === "make to stock"){
    $po_pending_qty = 0; // 🔥 no PO → no pending
} else {
    $po_pending_qty = $po_qty;
}
    /* =======================
       FINAL INSERT
    ======================= */
   $stmt = $conn->prepare("
INSERT INTO record 
(description,part_no,customer,po_no,po_date,mo_no,prev_mo_no,
po_accepted_date,po_due_date,po_qty,planned_qty,previous_stock,make_to_stock,
card_release_date,po_pending_qty,card_no,created_at)
VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())
");

if(!$stmt){
    die("Prepare Error: " . $conn->error);
}
   $stmt->bind_param(
"sssssiissiiiisis",
$description,
$part_no,
$customer,
$po_no,
$po_date,
$mo_no,
$prev_mo_no,
$po_accepted_date,
$po_due_date,
$po_qty,
$planned_qty,
$previous_stock,
$make_to_stock,
$card_release_date,
$po_pending_qty,
$card_no
);

    $stmt->execute();

/* =======================
   UPDATE STOCK (IMPORTANT)
======================= */

// 1. Get last balance
$stmtPrev = $conn->prepare("
    SELECT qty_balance 
    FROM dispatch 
    WHERE description=? 
    ORDER BY id DESC 
    LIMIT 1
");
$stmtPrev->bind_param("s", $description);
$stmtPrev->execute();
$resPrev = $stmtPrev->get_result()->fetch_assoc();

$previous_stock = $resPrev['qty_balance'] ?? 0;

$new_balance = $previous_stock + $planned_qty;

header("Location: " . $_SERVER['PHP_SELF']);
exit();
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Records</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>

    .header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    background:white;
    padding:15px 40px;
    gap:5px;   
    border-bottom:1px solid #ddd;
}
.header-btn{
    text-decoration: none;
    padding: 8px 14px;
    border-radius: 8px;
    font-weight: 500;
    font-size: 14px;
    color: #1e293b;
    border: 1px solid #e2e8f0;
    background: #fff;
    transition: 0.2s;

    display: flex;      /* 🔥 needed for gap */
    align-items: center;
    gap: 5px;           /* icon + text spacing */
}

.header-btn + .header-btn{
    margin-left: -330px;   /* 🔥 5px gap between buttons */
}

.header-btn:hover{
    background: #1e293b;
    color: #fff;
}

.header-btn.active{
    background: #1e293b;
    color: #fff;
}

.header-title{
    display:flex;
    align-items:center;
    gap:10px;
    font-weight:600;
    font-size:18px;
}

    body {
    font-family: 'Poppins', sans-serif;
    margin: 0;
    background-color: #eef1f5;
}


.page-wrapper{
    width: 100%;
    padding: 20px;
    box-sizing: border-box;
}

.main-container{
    margin: 0 auto;   /* 🔥 THIS IS KEY */
}
    /* MAIN CONTAINER */
    .main-container {
        width: 100%;
        max-width: 1000px;
        background: white;
        padding: 30px 40px;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    }

    /* HEADER SECTION */
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
    }

    .card-header h2 {
        font-size: 22px;
        font-weight: 600;
        color: #333;
        margin: 0;
    }

    .card-badge {
        font-size: 14px;
        font-weight: 600;
        color: #444;
        background: #f1f5f9;
        padding: 8px 15px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }

    /* SEARCH BAR (TOP ROW) */
    /* Search Bar Background & Layout */
.search-bar {
    display: flex;
    gap: 12px;
    background: #f8fafc;
    padding: 15px 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    border: 1px solid #e2e8f0;
}

/* Search Box Container */
.search-box {
    position: relative;
    flex: 1;
    display: flex;
    flex-direction: column;
    position: relative; /* 🔥 ADD THIS */
}
    


/* Icons Style - Blue & Clean */
.search-box i {
    position: absolute;
    right: 15px; /* Image nalli icons right side ive */
    top: 70%;
    transform: translateY(-50%);
    color: #080808; /* Blue color */
    font-size: 14px;
    pointer-events: none;
}

/* Input Boxes - Rounded */
.search-box input {
    width: 100%;
    padding: 10px 35px 10px 15px; /* Icon ge right side space */
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 14px;
    outline: none;
    box-sizing: border-box;
}
.search-box label{
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 5px;
}

/* Label styling */
.search-box label{
    font-size: 13px;
    font-weight: 500;
    color: #111112;
    margin-bottom: 5px;
}

/* Input wrapper for icon */
.input-wrapper{
    position: relative;
    
}

.input-wrapper i{
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #161617;
    font-size: 13px;
    align-items: center;
}

/* Input padding adjust */
.input-wrapper input{
    height: 40px;   /* 🔥 FIX */
    padding: 10px 35px 10px 12px;
}
/* Browse Button - Rounded like image */
.browse-btn {
    height: 40px;
    background: black;
    border: 1px solid #cbd5e1;
    padding: 0 15px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
    color: #f3f4f5;
}

    
    .browse-btn:hover {
        background: #0b0b0b;
    }

    /* FORM GRID (2 COLUMNS) */
    .grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px 40px;
    }

    .field {
        display: flex;
        flex-direction: column;
    }

    .field label {
        font-size: 13px;
        font-weight: 500;
        color: #475569;
        margin-bottom: 6px;
    }

    .field input {
        padding: 10px 12px;
        border: 1px solid #0b0b0b;
        border-radius: 8px;
        font-size: 14px;
        background: white;
        outline: none;
        width: 100%;
        box-sizing: border-box;
        box-shadow: 0 10px 30px rgba(48, 71, 85, 0.05);
    }

    /* READONLY FIELDS */
    .field input[readonly] {
        background-color: #f8fafc;
        color: #64748b;
        cursor: not-allowed;
    }

    /* BUTTONS SECTION */
    .btn-row {
        margin-top: 35px;
        display: flex;
        justify-content: flex-end;
        gap: 15px;
    }

    .clear-btn {
        padding: 10px 25px;
        border: 1px solid #cbd5e1;
        background: white;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
    }

    .submit-btn {
        background: #1e293b; /* Dark Navy Blue */
        color: white;
        border: none;
        padding: 10px 30px;
        border-radius: 8px;
        font-weight: 500;
        cursor: pointer;
        transition: 0.3s;
    }

    .submit-btn:hover {
        background: #0f172a;
    }

    /* SUGGESTIONS BOX */
    #suggestions, #customerSuggestions {
    position: absolute;
    top: 100%;
    bottom: auto;
    left: 0;
    width: 100%;
    background: white;
    border: 1px solid #e2e8f0;
    z-index: 999;
    max-height: 200px;
    overflow-y: auto;
    box-shadow: 0 6px 12px rgba(0,0,0,0.1);
    border-radius: 0 0 8px 8px;
}

    .browse-wrapper{
    position: relative;
}

/* DROPDOWN */
.dropdown-menu{
    display:none;
    position:absolute;
    top:45px;
    right:0;
    background:white;
    border:1px solid #e2e8f0;
    border-radius:10px;
    box-shadow:0 8px 20px rgba(0,0,0,0.1);
    width:180px;
    z-index:100;
}

.dropdown-item{
    padding:10px;
    cursor:pointer;
}

.dropdown-item:hover{
    background:#f1f5f9;
}

/* RESULTS */
.browse-results{
    position:absolute;
    background:white;
    border:1px solid #e2e8f0;
    width:320px;
    max-height:250px;
    overflow-y:auto;
    border-radius:10px;
    margin-top:5px;
    display:none;
    z-index:100;
}

.result-item{
    padding:10px;
    border-bottom:1px solid #eee;
    cursor:pointer;
}

.result-item:hover{
    background:#f8fafc;
}

.summary-section{
    width: 100%;
    max-width: none;
    margin: 50px 0;
    padding: 0 20px;
    box-sizing: border-box;
}
.summary-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}

.total-box{
    background:#1e293b;
    color:white;
    padding:10px 20px;
    border-radius:8px;
    font-weight:600;
}

.summary-filters{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    margin-bottom:20px;
}

.summary-filters input{
    padding:8px;
    border:1px solid #ccc;
    border-radius:6px;
}

.summary-filters button{
    background:black;
    color:white;
    border:none;
    padding:8px 15px;
    border-radius:6px;
    cursor:pointer;
}

.summary-table-container{
    background:white;
    padding:20px;
    border-radius:12px;
    box-shadow:0 10px 25px rgba(0,0,0,0.05);
    overflow-x:auto;
}

#summaryTable{
    width:100%;
    border-collapse:collapse;
}

#summaryTable th, #summaryTable td{
    padding:10px;
    border-bottom:1px solid #eee;
    text-align:left;
}
#recordSummary .main-container{
    max-width: 1150px;   /* or 100% too */
    width: 100%;
}
</style>


</head>

<body>

<!-- ✅ HEADER TOP -->
<div class="header">
    <div class="header-title">
        <i class="fa-solid fa-industry"></i>
        Production System
    </div>

    <a href="record.php" class="header-btn active">
        <i class="fa-solid fa-file-lines"></i> Records
    </a>

    <a href="dispatch.php" class="header-btn">
        <i class="fa-solid fa-arrow-up-right-from-square"></i> Dispatch Record
    </a>


    <div>
        <a href="#recordSummary" class="header-btn">
    <i class="fa-solid fa-list-check"></i> Records
</a>
    </div>
</div>

<!-- ✅ WRAPPER -->
<div class="page-wrapper">

<form method="POST">

<div class="top-container">
<div class="main-container">

    <!-- HEADER INSIDE CARD -->
    <div class="card-header">

        <h2>Production Card</h2>
        


        <div class="card-badge">
             CARD NO: <?php echo $card_no; ?>
        </div>
    </div>

    <!-- SEARCH BAR -->
    <div class="search-bar">
        

        <!-- Description -->
        <div class="search-box">
            <label>Description</label>
            <i class="fa-solid fa-magnifying-glass icon"></i> <!-- Professional Icon -->
            <input type="text" name="description" id="description" placeholder="Select Description name" required>
            
            <div id="suggestions"></div>
            
        </div>
        <small id="descWarning" style="color:red; display:none;">
⚠️ Description not found. Please add it in Production Report page.
</small>

        <!-- Part No -->
        <div class="search-box">
            <label>Part No</label>
            <i class="fa-solid fa-magnifying-glass icon"></i> <!-- Professional Icon -->
            <input type="text" name="part_no" id="part_no" placeholder="SelectPart No" readonly>
        </div>

        <!-- Customer -->
        <div class="search-box">
            <label>Customer</label>
            <i class="fa-solid fa-magnifying-glass icon"></i> <!-- Professional Icon -->
            <input type="text" id="customer" placeholder="Choose Customer Name">
            <input type="hidden" name="customer" id="final_customer">
            <div id="customerSuggestions"></div>
            <input type="hidden" id="is_new_card" name="is_new_card" value="1">
        </div>
            <div class="browse-wrapper">

    <button type="button" class="browse-btn" id="browseBtn">
        <i class="fa-solid fa-database"></i> Browse List
    </button>

    <div class="dropdown-menu" id="dropdownMenu">
        <div class="dropdown-item" onclick="loadComponents()">Components</div>
        <div class="dropdown-item" onclick="loadCustomers()">Customers</div>
    </div>

    <!-- 🔥 MOVE INSIDE -->
    <div id="browseResults" class="browse-results"></div>

</div>
            
            </div>
            

    <!-- FORM -->
    <div class="grid">

        <div class="field">
            <label>PO Number</label>
            <input type="text" name="po_no" placeholder="Enter po no">
        </div>

        <div class="field">
            <label>PO Date</label>
            <input type="date" name="po_date" placeholder="Enter po date">
        </div>

        <div class="field">
            <label>MO Number</label>
            <input type="text" name="mo_no" id="mo_no" value="<?php echo $mo_no; ?>" readonly>
        </div>

        <div class="field">
            <label>Previous MO Number</label>
            <input type="text" id="prev_mo_no" readonly>
            <input type="hidden" name="prev_mo_no" id="prev_mo_no_hidden">
        </div>

        <div class="field">
            <label>PO Accepted Date</label>
            <input type="date" name="po_accepted_date" placeholder="select accepted date">
        </div>

        <div class="field">
            <label>PO Due Date</label>
            <input type="date" name="po_due_date" placeholder="select due date">
        </div>

        <div class="field">
            <label>PO Qty</label>
            <input type="number" name="po_qty" placeholder="Enter po qty">
        </div>

        <div class="field">
            <label>Planned Qty</label>
            <input type="number" name="planned_qty" placeholder="Enter planned qty">
        </div>

        <div class="field">
            <label>Previous Stock</label>
            <input type="number" id="previous_stock" readonly>
            <input type="hidden" name="previous_stock" id="previous_stock_hidden">
        </div>

        <div class="field">
            <label>Make To Stock</label>
            <input type="text" name="make_to_stock" id="make_to_stock" readonly>
        </div>

        <div class="field">
            <label>Card Release Date</label>
            <input type="date" name="card_release_date">
        </div>

    </div>

    <!-- BUTTON -->
    <div class="btn-row">
        <button type="submit" class="submit-btn">
            Submit Analysis
        </button>
    </div>

</div>

</div>
</form>
<div id="recordSummary" class="summary-section">

    <div class="main-container" style="margin:40px auto;">

        <!-- HEADER -->
        <div class="summary-header">
            <h2>📊 Record Summary</h2>
            <div class="total-box">
                Total Cards: <span id="totalCards">0</span>
            </div>
        </div>

        <!-- FILTERS -->
        <div class="summary-filters">
            <input type="date" id="from_date">
            <input type="date" id="to_date">

            <input type="text" id="search_customer" placeholder="Customer">
            <input type="text" id="search_desc" placeholder="Description / Part No">

            <button onclick="loadSummary()">Search</button>
        </div>

        <!-- TABLE -->

            <table id="summaryTable">
                <thead>
                    <tr>
                        <th>Card No</th>
                        <th>Description</th>
                        <th>Part No</th>
                        <th>Customer</th>
                        <th>PO No</th>
                        <th>PO Date</th>
                        <th>mo no</th>
                        <th>Prev MO</th>
                         <th>po accepted date</th>
                        <th>po due date</th>
                        <th>po qty</th>
                        <th>Planned Qty</th>
                        <th>previous stock</th>
                        <th> make to stock</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        

    </div>
</div>
</body>
<script>
document.querySelector("form").addEventListener("submit", function(e){

    document.getElementById("previous_stock_hidden").value =
        document.getElementById("previous_stock").value;

    let customerVal = customerInput.value.trim().toLowerCase();

    if(customerVal && !customerSelected){
        alert("Select customer from suggestion");
        e.preventDefault();
        return;
    }

    document.getElementById("final_customer").value = customerInput.value;

    // 🔥 ONLY validate when NOT make to stock
    // 🔥 BASIC REQUIRED
if(!desc.value || !document.getElementById("part_no").value){
    alert("Description & Part No required");
    e.preventDefault();
    return;
}

// 🔥 ONLY FOR NORMAL CUSTOMER
// 🔥 NORMAL CUSTOMER → ALL FIELDS MANDATORY
if(customerVal !== "make to stock"){

    if(
        !document.querySelector('[name="po_no"]').value.trim() ||
        !document.querySelector('[name="po_date"]').value ||
        !document.getElementById("mo_no").value ||
        !document.getElementById("prev_mo_no_hidden").value ||
        !document.querySelector('[name="po_accepted_date"]').value ||
        !document.querySelector('[name="po_due_date"]').value ||
        !document.querySelector('[name="po_qty"]').value ||
        !document.querySelector('[name="planned_qty"]').value ||
        !document.getElementById("previous_stock").value ||
        !document.querySelector('[name="card_release_date"]').value
    ){
        alert("All fields are mandatory for customer!");
        e.preventDefault();
        return;
    }
}

});

// Set into actual form field

const desc = document.getElementById("description");
const box = document.getElementById("suggestions");
const moInput = document.getElementById("mo_no");
const prevMo = document.getElementById("prev_mo_no");
const prevStock = document.getElementById("previous_stock");

/* =======================
   MAKE TO STOCK LIVE
======================= */
const poQty = document.querySelector('[name="po_qty"]');
const plannedQty = document.querySelector('[name="planned_qty"]');
const makeStock = document.getElementById("make_to_stock");
poQty.addEventListener("input", calcMakeStock);
plannedQty.addEventListener("input", calcMakeStock);
prevStock.addEventListener("input", calcMakeStock);



function calcMakeStock(){
    let prev = parseInt(prevStock.value) || 0;
    let planned = parseInt(plannedQty.value) || 0;
    let po = parseInt(poQty.value) || 0;

    let result = (prev + planned) - po;

    if(result < 0) result = 0;

    makeStock.value = result;
}

/* =======================
   PO PENDING CALCULATION  
======================= */
const poPending = document.getElementById("po_pending_qty");

function calcPoPending(){
    poPending.value = 0; 
}

/* =======================
   FETCH PREVIOUS MO
======================= */
function fetchPreviousMO(){
    let description = desc.value;

    if(!description) return;

    fetch(`get_previous_mo.php?description=${encodeURIComponent(description)}`)
    .then(res => res.json())
    .then(data => {

        let mo = data.mo_no || 0;

        // UI ge torisu
        document.getElementById("prev_mo_no").value = mo;

        // DB ge save madakke hidden field
        document.getElementById("prev_mo_no_hidden").value = mo;
    });
}

/* =======================
   FETCH PREVIOUS STOCK
======================= */
function fetchPreviousStock(){

    let description = desc.value;

    if(!description) return;

    fetch(`get_previous_stock.php?description=${encodeURIComponent(description)}`)
    .then(res => res.json())
    .then(data => {

        let val = data.previous_stock ?? 0;

        prevStock.value = val;
        document.getElementById("previous_stock_hidden").value = val;

        makeStock.value = data.make_to_stock ?? 0;

        // 🔥 IMPORTANT
        if(val > 0){
            document.getElementById("is_new_card").value = "0"; // existing
        } else {
            document.getElementById("is_new_card").value = "1"; // new
        }
    });
}

/* =======================
   DESCRIPTION AUTOCOMPLETE
======================= */
desc.addEventListener("keyup", function(){

    let val = this.value;

    document.getElementById("part_no").value = "";
    document.getElementById("customer").value = "";
    prevStock.value = "";

    // 🔥 hide warning initially
    document.getElementById("descWarning").style.display = "none";

    if(val.length < 1){
        box.style.display = "none";
        return;
    }

    fetch("search.php?search=" + encodeURIComponent(val))
    .then(res => res.json())
    .then(data => {

        box.innerHTML = "";

        if(!data || data.length === 0){

            box.style.display = "none";

            // 🔥 SHOW WARNING
            document.getElementById("descWarning").style.display = "block";

            document.getElementById("part_no").value = "";
            document.getElementById("customer").value = "";

            return;
        }

        // 🔥 HIDE WARNING if results exist
        document.getElementById("descWarning").style.display = "none";

        box.style.display = "block";

        data.forEach(row => {

            let div = document.createElement("div");
            div.className = "suggestion-item";
            div.innerText = row.description;

            div.onclick = function(){
                desc.value = row.description;
                document.getElementById("part_no").value = row.part_no;

                box.style.display = "none";

                fetchPreviousMO();
                fetchPreviousStock();

                setTimeout(calcMakeStock, 200);
            };

            box.appendChild(div);
        });

    });

});

/* =======================
   CUSTOMER AUTOCOMPLETE
======================= */
let customerSelected = false; 

const customerInput = document.getElementById("customer");
const customerBox = document.getElementById("customerSuggestions");

customerInput.addEventListener("keyup", function(){

    customerSelected = false; // reset every typing

    // Must select description first
    if(!desc.value){
        alert("First select Description");
        customerInput.value = "";
        return;
    }

    let val = this.value.trim();

    if(val.length < 1){
        customerBox.style.display = "none";
        return;
    }

    fetch("search_customer.php?mode=existing&search=" + encodeURIComponent(val))
    .then(res => res.json())
    .then(data => {

        customerBox.innerHTML = "";

        if(data.length === 0){
            customerBox.innerHTML = '<div class="suggestion-part_no">No match found</div>';
            customerBox.style.display = "block";
            return;
        }

        customerBox.style.display = "block";

        data.forEach(name => {

            let div = document.createElement("div");
            div.className = "suggestion-item";
            div.innerText = name;

            
            div.onclick = function(){
    customerSelected = true; 
    customerInput.value = name;
    customerBox.style.display = "none";

    /* 🔥 MAKE TO STOCK UI LOGIC */
    if(name.trim().toLowerCase() === "make to stock"){

    document.querySelector('[name="po_no"]').value = "";
    document.querySelector('[name="po_date"]').value = "";
    document.querySelector('[name="po_qty"]').value = "";

    document.querySelector('[name="po_no"]').disabled = true;
    document.querySelector('[name="po_date"]').disabled = true;
    document.querySelector('[name="po_qty"]').disabled = true;

    // 🔥 REMOVE REQUIRED
    document.querySelector('[name="po_no"]').required = false;
    document.querySelector('[name="po_date"]').required = false;
    document.querySelector('[name="po_qty"]').required = false;

    // 🔥 IMPORTANT FIX
    document.querySelector('[name="po_accepted_date"]').value = "";
    document.querySelector('[name="po_due_date"]').value = "";

    document.querySelector('[name="po_accepted_date"]').disabled = true;
    document.querySelector('[name="po_due_date"]').disabled = true;

    document.getElementById("mo_no").value = "";
    document.getElementById("mo_no").disabled = true;

} else {

    document.querySelector('[name="po_no"]').disabled = false;
    document.querySelector('[name="po_date"]').disabled = false;
    document.querySelector('[name="po_qty"]').disabled = false;

    // 🔥 ADD REQUIRED BACK
    document.querySelector('[name="po_no"]').required = true;
    document.querySelector('[name="po_date"]').required = true;
    document.querySelector('[name="po_qty"]').required = true;

    // 🔥 ENABLE BACK
    document.querySelector('[name="po_accepted_date"]').disabled = false;
    document.querySelector('[name="po_due_date"]').disabled = false;

    document.getElementById("mo_no").disabled = false;
}
    fetchPreviousStock(); 
};

            customerBox.appendChild(div);
        });

    });

});


/* =======================
   HIDE DROPDOWN (UPDATED)
======================= */
document.addEventListener("click", function(e){

    // CUSTOMER SUGGESTION HIDE
    if(!customerInput.contains(e.target) && !customerBox.contains(e.target)){
        customerBox.style.display = "none";
    }

    // DESCRIPTION SUGGESTION HIDE
    if(!desc.contains(e.target) && !box.contains(e.target)){
        box.style.display = "none";
    }

    // 🔥 BROWSE RESULTS HIDE
    if(
        !browseBtn.contains(e.target) &&
        !dropdown.contains(e.target) &&
        !resultsBox.contains(e.target)
    ){
        resultsBox.style.display = "none";
        dropdown.style.display = "none";
    }

});

const browseBtn = document.getElementById("browseBtn");
const dropdown = document.getElementById("dropdownMenu");
const resultsBox = document.getElementById("browseResults");

// toggle dropdown
browseBtn.onclick = () => {
    dropdown.style.display = dropdown.style.display === "block" ? "none" : "block";
};

// close dropdown outside
document.addEventListener("click", function(e){
    if(!browseBtn.contains(e.target) && !dropdown.contains(e.target)){
        dropdown.style.display = "none";
    }
});

/* =========================
   COMPONENTS
========================= */
function loadComponents(){
    dropdown.style.display = "none";

    fetch("get_components.php")
    .then(res => res.json())
    .then(data => {

        resultsBox.innerHTML = "";
        resultsBox.style.display = "block";

        data.forEach(row => {
            let div = document.createElement("div");
            div.className = "result-item";
            div.innerText = row.description + " | " + row.part_no;

            div.onclick = () => {
    document.getElementById("description").value = row.description;
    document.getElementById("part_no").value = row.part_no;

    resultsBox.style.display = "none";

    // 🔥 SAME FLOW AS AUTOCOMPLETE
    fetchPreviousMO();
    fetchPreviousStock();
    setTimeout(calcMakeStock, 200);
};
            resultsBox.appendChild(div);
        });
    });
}

/* =========================
   CUSTOMERS
========================= */
function loadCustomers(){
    dropdown.style.display = "none";

    fetch("get_customers.php")
    .then(res => res.json())
    .then(data => {

        resultsBox.innerHTML = "";
        resultsBox.style.display = "block";

        data.forEach(name => {
            let div = document.createElement("div");
            div.className = "result-item";
            div.innerText = name;

            div.onclick = () => {
    customerInput.value = name;
    document.getElementById("final_customer").value = name;

    customerSelected = true; // 🔥 IMPORTANT FIX

    resultsBox.style.display = "none";

    // 🔥 TRIGGER SAME BEHAVIOR AS AUTOCOMPLETE
    fetchPreviousStock();
};

            resultsBox.appendChild(div);
        });
    });
}
   
window.addEventListener("load", function(){

    const today = new Date();

    let yyyy = today.getFullYear();
    let mm = String(today.getMonth() + 1).padStart(2, '0');
    let dd = String(today.getDate()).padStart(2, '0');

    let formatted = yyyy + "-" + mm + "-" + dd;

    document.querySelector('[name="card_release_date"]').value = formatted;

});

function loadSummary(){

    let from = document.getElementById("from_date").value;
    let to = document.getElementById("to_date").value;
    let customer = document.getElementById("search_customer").value;
    let desc = document.getElementById("search_desc").value;

    fetch(`get_record_summary.php?from=${from}&to=${to}&customer=${customer}&desc=${desc}`)
    .then(res => res.json())
    .then(data => {

        let tbody = document.querySelector("#summaryTable tbody");
        tbody.innerHTML = "";

        data.forEach(row => {

            let tr = `
                <tr>
                    <td>${row.card_no}</td>
                    <td>${row.description}</td>
                    <td>${row.part_no}</td>
                    <td>${row.customer}</td>
                    <td>${row.po_no}</td>
                    <td>${row.po_date}</td>
                    <td>${row.mo_no}</td>
                    <td>${row.prev_mo_no}</td>
                    <td>${row.po_accepted_date}</td>
                    <td>${row.po_due_date}</td>
                    <td>${row.po_qty}</td>
                    <td>${row.planned_qty}</td>
                    <td>${row.previous_stock}</td>
                    <td>${row.make_to_stock}</td>
                </tr>
            `;

            tbody.innerHTML += tr;
        });

        // ✅ total cards
        document.getElementById("totalCards").innerText = data.length;

    });
}

// page load alli data show
window.addEventListener("load", loadSummary);
</script>

</body>
</html>

