<?php
$conn = new mysqli("localhost", "root", "", "production_db");


if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$currentPage = basename($_SERVER['PHP_SELF']);


if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit'])) {

    if(empty($_POST)){
        exit;
    }

    $description = trim($_POST['description'] ?? '');
    $part_no = trim($_POST['part_no'] ?? '');
    $customer = trim($_POST['customer'] ?? '');
    $dispatch_date = $_POST['dispatch_date'] ?? '';
    $qty_dispatch = (int)($_POST['qty_dispatch'] ?? 0);

    if(
        $description === '' ||
        $part_no === '' ||
        $customer === '' ||
        $dispatch_date === '' ||
        $qty_dispatch <= 0
    ){
        exit; // 🛑 stop auto insert
    }
    

/* =========================
   GET PREVIOUS STOCK ACROSS ALL CUSTOMERS
========================= */
/* =========================
   CORRECT STOCK LOGIC
========================= */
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

// AVAILABLE STOCK
$previous_stock = $total_planned - $total_dispatched;

// VALIDATION
if($qty_dispatch > $previous_stock){
    die("❌ Not enough stock");
}

// FINAL BALANCE
$qty_balance = $previous_stock - $qty_dispatch;

// SHOW AVAILABLE
$total_qty = $previous_stock;

/* SAFETY */
if($qty_balance < 0){
    die(" Cannot dispatch more than available stock");
}
    $invoice_no = $_POST['invoice_no'] ?? '';
    $po_no = $_POST['po_no'] ?? '';
    $remarks = $_POST['remarks'] ?? '';
    // 🔥 GET PO PENDING
$poCheck = $conn->prepare("
    SELECT po_pending_qty 
    FROM record 
    WHERE description=? AND customer=? AND po_no=?
");

$poCheck->bind_param("sss", $description, $customer, $po_no);
$poCheck->execute();
$poData = $poCheck->get_result()->fetch_assoc();

$po_pending = $poData['po_pending_qty'] ?? 0;

/* SAFETY */
if($qty_balance < 0){
    die(" Cannot dispatch more than available stock");
}
    

    $stmt = $conn->prepare("INSERT INTO dispatch 
    (description, part_no, customer, dispatch_date, total_qty, qty_dispatch, qty_balance, invoice_no, po_no, remarks)
    VALUES (?,?,?,?,?,?,?,?,?,?)");

    if(!$stmt){
        die("Prepare Error  " . $conn->error);
    }

    $stmt->bind_param("ssssiiisss",
        $description,
        $part_no,
        $customer,
        $dispatch_date,
        $total_qty,
        $qty_dispatch,
        $qty_balance,
        $invoice_no,
        $po_no,
        $remarks

    );

        if ($stmt->execute()) {

    /* =========================
       UPDATE RECORD (ONLY SAME PO)
    ========================= */

    if(!empty($po_no)){

        $update = $conn->prepare("
            UPDATE record
            SET po_pending_qty = GREATEST(po_pending_qty - ?, 0)
            WHERE TRIM(description)=TRIM(?)
            AND TRIM(customer)=TRIM(?)
            AND TRIM(po_no)=TRIM(?)
        ");

        if($update){
            $update->bind_param("isss",
                $qty_dispatch,
                $description,
                $customer,
                $po_no
            );
            $update->execute();
        }
    }

    header("Location: dispatch.php");
    exit();
}
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Dispatch</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
    body{
    font-family:'Poppins', sans-serif;
    margin:0;
    background:#e9eef3;
}

/* HEADER */
.header{
    display:flex;
    justify-content:center;
    align-items:center;
    background:white;
    padding:15px;
    border-bottom:1px solid #ddd;
}

.header-buttons{
    display:flex;
    gap:15px;
}

.nav-btn{
    background:#e2e8f0;
    color:black;
    border:none;
    padding:10px 22px;
    border-radius:8px;
    font-size:15px;
    cursor:pointer;
    display:flex;
    align-items:center;
    gap:8px;
}

.nav-btn.active{
    background:black;
    color:white;
}


/* 🔥 ONE ROW FIX */
.top-row{
    display:flex;
    gap:15px;
    align-items:center;
    position:relative;
}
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
    


.input-box i {
    position: absolute;
    right: 12px;
    bottom: 10px;   /* 👈 perfect inside input */
    color: #080808;
    font-size: 14px;
    pointer-events: none;
}

/* Input Boxes - Rounded */
.search-box input {
    width: 100%;
    padding:7px 5px 7px 5px;  /* Icon ge right side space */
    border: 1px solid #171717;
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




/* INPUT BOX */
.input-box{
    flex:1;
    position:relative;
    background:white;   /* 🔥 important */
    padding:2px;        /* 🔥 small gap feel */
    border-radius:10px;
}

.input-box input{
    width:100%;
    padding:7px;
    border:1px solid #cbd5e1;
    border-radius:10px;
    outline:none;
    font-size:14px;
    background:#f8fafc;
}

/* FOCUS EFFECT */
.input-box input:focus{
    border:1.5px solid #1c1c1c;
    background:white;
}

/* BROWSE BUTTON */
.browse-btn{
    padding:12px 18px;
    background:#e2e8f0;
    border:none;
    border-radius:10px;
    cursor:pointer;
    white-space:nowrap;
}

.browse-btn:hover{
    background:#cbd5e1;
}

/* DROPDOWN */
#suggestions{
    position:absolute;
    top:calc(100% + 5px);   /* 🔥 small gap */
    left:0;
    width:100%;
    background:white;
    border-radius:8px;
    box-shadow:0 8px 20px rgba(0,0,0,0.2);
    display:none;
    z-index:999;
}
.suggestion-item{
    padding:10px;
    cursor:pointer;
    border-bottom:1px solid #eee;
}

.suggestion-item:hover{
    background:#f1f5f9;
}

/* FORM CONTAINER */
.container{
    width:1050px;
    margin:0 auto;   /* 🔥 top remove */
    margin-top:0px;  /* 🔥 or 2px / 5px try madu */
    background:white;
    padding:30px;
    border-radius:16px;
    box-shadow:0 10px 25px rgba(0,0,0,0.05);
}
/* GRID */
.grid{
    display:grid;
    grid-template-columns: repeat(2, 1fr);
    gap:25px;
}

.form-group{
    display:flex;
    flex-direction:column;
}

.form-group label{
    font-size:13px;
    margin-bottom:6px;
    color:#334155;
}

/* INPUT */
input, textarea{
    padding:12px;
    border:1px solid #cbd5e1;
    border-radius:10px;
    font-size:14px;
    outline:none;
    background:#f8fafc;
}

input:focus, textarea:focus{
    border:1.5px solid #0d0d0d;
    background:white;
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
/* FULL WIDTH */
.full{
    grid-column: span 2;
}

/* BUTTON */
button{
    padding:12px;
    background:#0d0d0d;
    color:white;
    border:none;
    border-radius:10px;
    cursor:pointer;
}

button:hover{
    background:#ddd;
}
.dropdown-menu {
    position: absolute;
    top: 45px;
    right: 0;
    background: white;
    border-radius: 8px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    display: none;
    z-index: 1000;
    width: 150px;
}

.dropdown-item {
    padding: 10px;
    cursor: pointer;
    border-bottom: 1px solid #eee;
}

.dropdown-item:hover {
    background: #f1f5f9;
}

.browse-wrapper{
    position: relative;
    display: inline-block;
}

.browse-results{
    position: absolute;
    top: 110%;
    left: 0;
    width: 260px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    display: none;
    z-index: 9999;
}

.result-item {
    padding: 10px;
    cursor: pointer;
    border-bottom: 1px solid #eee;
}

.result-item:hover {
    background: #f1f5f9;
}
.browse-wrapper {
    position: relative;
}

.dropdown-menu {
    position: absolute;
    top: 45px;   /* 👈 button kelage */
    left: 0;
    width: 160px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    display: none;
    z-index: 1000;
}


.summary-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:15px;
}

.history-btn{
    background:black;
    color:white;
    border:none;
    padding:8px 14px;
    border-radius:8px;
    cursor:pointer;
    font-size:13px;
}

.history-btn:hover{
    background:#333;
}

.section-title{
    font-size:18px;
    font-weight:600;
    margin-bottom:15px;
    margin-left: 180px;
    display:flex;
    align-items:center;
    gap:8px;
    color:#111;
}

.dispatch-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:10px;
    margin-left:150px;
}

.dispatch-header h2{
    font-size:20px;
    font-weight:600;
}

.history-btn{
    background:black;
    color:white;
    border:none;
    padding:8px 14px;
    margin-right: 100px;
    border-radius:8px;
    cursor:pointer;
    font-size:13px;
    display:flex;
    align-items:center;
    gap:6px;
}

.history-btn:hover{
    background:#333;
}
.summary-table{
    width:100%;
    border-collapse:collapse;
    margin-top:10px;
}

.summary-table th,
.summary-table td{
    padding:10px;
    border-bottom:1px solid #eee;
    text-align:left;
}

.summary-table th{
    background:#f1f5f9;
}

#dispatchSummary{
    display:none;
}

#dispatchSummary{
    display:none;
    width:95%;
    margin:20px auto;
    overflow-x:auto;
}
.summary-table{
    min-width:1000px;
}
.filter-bar{
    display:flex;
    gap:10px;
    margin-bottom:15px;
}

.filter-bar input{
    padding:8px;
    border:1px solid #ccc;
    border-radius:8px;
}

.filter-bar button{
    background:black;
    color:white;
    border:none;
    padding:8px 15px;
    border-radius:8px;
    cursor:pointer;
}
.summary-container{
    width:95%;
    margin:20px auto;
    background:white;
    padding:20px;
    border-radius:12px;
    box-shadow:0 8px 20px rgba(0,0,0,0.08);
}

.summary-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:15px;
}

.filter-bar{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    margin-bottom:15px;
}

.filter-bar input{
    padding:8px;
    border:1px solid #ccc;
    border-radius:8px;
}

.filter-bar button{
    background:black;
    color:white;
    border:none;
    padding:8px 15px;
    border-radius:8px;
    cursor:pointer;
}

.summary-table{
    width:100%;
    border-collapse:collapse;
}

.summary-table th{
    background:#111;
    color:white;
}

.summary-table th,
.summary-table td{
    padding:10px;
    border-bottom:1px solid #eee;
    text-align:left;
}

.summary-table tr:hover{
    background:#f9fafb;
}

.input-icon{
    position: relative;
    display: flex;
    align-items: center;
}

.input-icon input{
    padding: 8px 35px 8px 10px; /* right space for icon */
    border: 1px solid #ccc;
    border-radius: 8px;
    outline: none;
    width: 150px;
}

/* ICON POSITION */
.input-icon i{
    position: absolute;
    right: 10px;
    color: #666;
    font-size: 13px;
    pointer-events: none;
}

</style>
</head>

<body>

<!-- ✅ POPUP MUST BE INSIDE BODY -->
<div id="poPopup" style="
    position:fixed;
    top:50%;
    left:50%;
    transform:translate(-50%,-50%);
    background:white;
    padding:25px;
    border-radius:12px;
    box-shadow:0 10px 30px rgba(0,0,0,0.2);
    display:none;
    z-index:9999;
    width:300px;
    text-align:center;
">
    <h3>PO Status</h3>
    <p id="poPendingText"></p>

    <div style="margin-top:20px;">
        <button onclick="confirmDispatch()" 
            style="background:green;color:white;padding:10px 15px;border:none;border-radius:8px;">
            Dispatch
        </button>

        <button onclick="showCancelInput()" 
            style="background:red;color:white;padding:10px 15px;border:none;border-radius:8px;">
            Cancel
        </button>
    </div>

    <div id="cancelBox" style="display:none;margin-top:15px;">
        <input type="number" id="cancelQty" placeholder="Enter cancel qty">
        <button onclick="confirmCancel()">Submit</button>
    </div>
</div>

<!-- HEADER -->
<div class="header">
    <div class="header-buttons">

        <button class="nav-btn <?php if($currentPage == 'dispatch.php') echo 'active'; ?>" 
                onclick="location.href='dispatch.php'">
            <i class="fa-solid fa-arrow-up-right-from-square"></i>Dispatch
            
        </button>

        <button class="nav-btn <?php if($currentPage == 'viewdispatch.php') echo 'active'; ?>" 
                onclick="location.href='viewdispatch.php'">
            <i class="fa-regular fa-eye"></i>View
            
        </button>

    </div>
</div>

<!-- FORM -->
<form method="POST">
<div class="dispatch-header">
    <h2><i class="fa-solid fa-truck"></i> Dispatch</h2>

    <button type="button" id="viewHistoryBtn" class="history-btn">
    <i class="fa-solid fa-clock-rotate-left"></i> View History
</button>
</div>

<input type="hidden" name="description" id="desc_hidden">
<input type="hidden" name="part_no" id="part_no_hidden">
<input type="hidden" name="customer" id="final_customer">

<div class="container">


    <!-- TOP ROW -->
    <div class="top-row">

        <div class="input-box">
            <label>Description</label>
            <i class="fa-solid fa-magnifying-glass icon"></i>
            <input type="text" id="description" placeholder="Select Description">
            <div id="suggestions"></div>
        </div>

        <div class="input-box">
            <label>Part No</label>
            <i class="fa-solid fa-magnifying-glass icon"></i>
            <input type="text" id="part_no" placeholder="Part No" readonly>
        </div>

        <div class="input-box">
            <label>Customer</label>
            <i class="fa-solid fa-magnifying-glass icon"></i>
            <input type="text" id="customer" placeholder="Select Customer">
        </div>
        
    <div class="browse-wrapper">

    <button type="button" id="browseBtn" class="browse-btn">
        <i class="fa-solid fa-database"></i>
        Browse List
    </button>

    <div class="dropdown-menu" id="dropdownMenu">
        <div class="dropdown-item" onclick="loadComponents()">Components</div>
        <div class="dropdown-item" onclick="loadCustomers()">Customers</div>
    </div>

    <!-- 🔥 IMPORTANT: OUTSIDE dropdown -->
    <div id="browseResults" class="browse-results"></div>

</div>

    </div>

    <!-- GRID -->
    <div class="grid">

        <div class="form-group">
            <label>Dispatch Date</label>
            <input type="date" name="dispatch_date" required>
        </div>

        <div class="form-group">
            <label>Total Qty</label>
            <input type="number" name="total_qty" id="total_qty" readonly placeholder="System generated" >
        </div>

        <div class="form-group">
            <label>PO No</label>
            <input type="text" name="po_no" placeholder="Enter PO number " required>
        </div>

        <div class="form-group">
            <label>Qty Balance</label>
            <input type="number" name="qty_balance" id="qty_balance" readonly placeholder="System generated">
        </div>

        <div class="form-group">
            <label>Invoice No</label>
            <input type="text" name="invoice_no" placeholder="Enter Invoice number">
        </div>

        <div class="form-group">
            <label>Qty Dispatch</label>
            <input type="number" name="qty_dispatch" id="qty_dispatch" required placeholder="Enter dispatch quantity" required>
        </div>

        <div class="form-group full">
            <label>Remarks</label>
            <textarea name="remarks" placeholder="Enter remarks..."></textarea>
        </div>

        <div class="form-group full">
            <button type="submit" name="submit">Submit</button>
        </div>

    </div> <!-- grid -->

</div> <!-- container -->
<div id="dispatchSummary" class="summary-container">

    <!-- HEADER -->
    <div class="summary-header">
        <h3>Dispatch Summary</h3>
    </div>

    <!-- FILTER BAR -->
    <div class="filter-bar">
         
        <div class="input-icon">
        <input type="month" id="monthFilter" placeholder="Month">
        <i class="fa-solid fa-magnifying-glass"></i>
    </div>

    <div class="input-icon">
        <input type="number" id="yearFilter" placeholder="Year">
        <i class="fa-solid fa-magnifying-glass"></i>
    </div>

    <div class="input-icon">
        <input type="text" id="customerFilter" placeholder="Customer">
        <i class="fa-solid fa-magnifying-glass"></i>
    </div>

    <div class="input-icon">
        <input type="text" id="partFilter" placeholder="Part No">
        <i class="fa-solid fa-magnifying-glass"></i>
    </div>

        <button type="button" onclick="loadDispatchSummary()">Search</button>

    </div>

    <!-- TABLE -->
    <table class="summary-table">
        <thead>
            <tr>
                <th>Dispatch Date</th>
<th>Description</th>
<th>Customer</th>
<th>Part No</th>
<th>PO No</th>
<th>Invoice No</th>
<th>Dispatched Qty</th>
<th>Remarks</th>

            </tr>
        </thead>
        <tbody id="summaryBody"></tbody>
    </table>

</div>
</form>
<script>

const desc = document.getElementById("description");
const box = document.getElementById("suggestions");
const total = document.getElementById("total_qty");
const dispatch = document.getElementById("qty_dispatch");
const balance = document.getElementById("qty_balance");

const customerInput = document.getElementById("customer");

let initialBalance = 0;

/* =======================
   DESCRIPTION SEARCH
======================= */
desc.addEventListener("keyup", function(){

    let val = this.value;

    box.innerHTML = "";
    box.style.display = "none";

    if(val.length < 1) return;

    fetch("search.php?search=" + encodeURIComponent(val))
    .then(res => res.json())
    .then(data => {

        if(data.length === 0) return;

        box.style.display = "block";

        data.forEach(row => {

            let div = document.createElement("div");
            div.className = "suggestion-item";
            div.innerText = row.description;

            div.onclick = function(){

                desc.value = row.description;
                scrollToSummary();
                document.getElementById("part_no").value = row.part_no;

                document.getElementById("desc_hidden").value = row.description;
                document.getElementById("part_no_hidden").value = row.part_no;

                customerInput.value = "";
                document.getElementById("final_customer").value = "";
                balance.value = "";
                initialBalance = 0;

                box.style.display = "none";

                fetchCustomerBalance();
            };

            box.appendChild(div);
        });
    });
});

/* =======================
   CUSTOMER SEARCH
======================= */
const customerBox = document.createElement("div");
customerBox.id = "customerSuggestions";
customerBox.style.position = "absolute";
customerBox.style.background = "white";
customerBox.style.width = "100%";
customerBox.style.boxShadow = "0 8px 20px rgba(0,0,0,0.2)";
customerBox.style.display = "none";
customerBox.style.zIndex = "999";

customerInput.parentElement.appendChild(customerBox);

customerInput.addEventListener("keyup", function(){

    let val = this.value.trim();

    if(!document.getElementById("part_no").value){
        alert("Select description first");
        customerInput.value="";
        return;
    }

    if(val.length < 1){
        customerBox.style.display = "none";
        return;
    }

    fetch("search_customer.php?mode=existing&search=" + encodeURIComponent(val) + "&description=" + encodeURIComponent(desc.value))
    .then(res => res.json())
    .then(data => {

        customerBox.innerHTML = "";
        customerBox.style.display = "block";

        data.forEach(name => {

            let div = document.createElement("div");
            div.className = "suggestion-item";
            div.innerText = name;

            div.onclick = function(){

                customerInput.value = name;
                document.getElementById("final_customer").value = name;

                customerBox.style.display = "none";

                fetchCustomerBalance();
            };

            customerBox.appendChild(div);
        });
    });
});

/* =======================
   BALANCE CALCULATION
======================= */
function calculateBalance(){

    let d = parseInt(dispatch.value) || 0;

    // STOCK CHECK
    if(d > initialBalance){
        alert("❌ Only " + initialBalance + " stock available!");
        dispatch.value = "";
        balance.value = initialBalance;
        return;
    }

    // 🔥 PO LIMIT CHECK
    if(currentPOPending > 0 && d > currentPOPending){
        alert("❌ Only " + currentPOPending + " allowed for this PO");
        dispatch.value = currentPOPending; // auto correct
        return;
    }

    balance.value = initialBalance - d;
}

/* =======================
   PO CHECK
======================= */
let currentPOPending = 0;

document.querySelector("input[name='po_no']").addEventListener("blur", function(){

    let po_no = this.value;
    let description = desc.value;
    let customer = document.getElementById("final_customer").value;

    if(!po_no || !description || !customer) return;

    fetch(`get_po_pending.php?description=${description}&customer=${customer}&po_no=${po_no}`)
    .then(res => res.json())
    .then(data => {

        if(data.found){

            currentPOPending = data.pending;

            if(currentPOPending <= 0){
                alert("✅ This PO already completed");
                return;
            }

            document.getElementById("poPendingText").innerText =
                `Pending Qty: ${currentPOPending}`;

            document.getElementById("poPopup").style.display = "block";
        }
    });
});

function confirmDispatch(){
    document.getElementById("poPopup").style.display = "none";
    document.getElementById("qty_dispatch").focus();
}

function showCancelInput(){
    document.getElementById("cancelBox").style.display = "block";
}

function confirmCancel(){

    let cancelQty = parseInt(document.getElementById("cancelQty").value);

    if(!cancelQty || cancelQty <= 0){
        alert("Enter valid qty");
        return;
    }

    let po_no = document.querySelector("input[name='po_no']").value;
    let description = desc.value;
    let customer = document.getElementById("final_customer").value;

    fetch("cancel_po.php", {
        method:"POST",
        headers:{"Content-Type":"application/x-www-form-urlencoded"},
        body:`description=${description}&customer=${customer}&po_no=${po_no}&cancel_qty=${cancelQty}`
    })
    .then(res => res.text())
    .then(() => {
        alert("Cancelled updated");
        document.getElementById("poPopup").style.display = "none";
    });
}

/* =======================
   HIDE DROPDOWN
======================= */
document.addEventListener("click", function(e){

    if(!customerInput.contains(e.target) && !customerBox.contains(e.target)){
        customerBox.style.display = "none";
    }

    if(!desc.contains(e.target) && !box.contains(e.target)){
        box.style.display = "none";
    }
});

/* =======================
   FETCH STOCK
======================= */
function fetchCustomerBalance(){

    let description = desc.value;

    if(!description) return;

    fetch("get_previous_stock.php?description=" + encodeURIComponent(description))
    .then(res => res.json())
    .then(data => {

        initialBalance = data.previous_stock || 0;

        total.value = initialBalance;
        balance.value = initialBalance;
    });
}

/* =======================
   🔥 FINAL FIX (IMPORTANT)
======================= */
document.querySelector("form").addEventListener("submit", function(event){

    document.getElementById("desc_hidden").value = desc.value.trim();
    document.getElementById("part_no_hidden").value = document.getElementById("part_no").value.trim();
    document.getElementById("final_customer").value = customerInput.value.trim();

    if(!customerInput.value.trim()){
        alert("Please select customer");
        event.preventDefault();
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

    // 🔥 IMPORTANT
    document.getElementById("desc_hidden").value = row.description;
    document.getElementById("part_no_hidden").value = row.part_no;

    // reset customer
    document.getElementById("customer").value = "";
    document.getElementById("final_customer").value = "";

    resultsBox.style.display = "none";

    // 🔥 MUST CALL
    fetchCustomerBalance();
    scrollToSummary();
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

    resultsBox.style.display = "none";

    // 🔥 MUST CALL
    fetchCustomerBalance();
};
            resultsBox.appendChild(div);
        });
    });
}

browseBtn.onclick = function(e){
    e.stopPropagation(); // 🔥 important (prevents instant close)

    dropdown.style.display =
        dropdown.style.display === "block" ? "none" : "block";
};

function scrollToSummary(){
    document.getElementById("dispatchSummary").scrollIntoView({
        behavior: "smooth"
    });
}
function loadDispatchSummary(){

    
    let month = document.getElementById("monthFilter").value;
    let year = document.getElementById("yearFilter").value;
    let customer = document.getElementById("customerFilter").value;
    let part = document.getElementById("partFilter").value;

    console.log("Filters:", month, year, customer, part); // 🔥 DEBUG

    fetch(`get_dispatch_summary.php?month=${month}&year=${year}&customer=${customer}&part=${part}`)
    .then(res => res.json())
    .then(data => {

        console.log("Response:", data); // 🔥 DEBUG

        let html = "";

        if(data.length === 0){
            html = `<tr><td colspan="9">No records found</td></tr>`;
        }

        data.forEach(row => {
            html += `
<tr>
    <td>${row.dispatch_date}</td>
    <td>${row.description}</td>
    <td>${row.customer}</td>
    <td>${row.part_no}</td>
    <td>${row.po_no}</td>
    <td>${row.invoice_no}</td>
    <td>${row.qty_dispatch}</td>
    <td>${row.remarks}</td>
</tr>

            `;
        });

        document.getElementById("summaryBody").innerHTML = html;

        // 🔥 IMPORTANT
        document.getElementById("dispatchSummary").style.display = "block";

    });
}
document.getElementById("viewHistoryBtn").addEventListener("click", function(){

    const box = document.getElementById("dispatchSummary");

    box.style.display = "block";

    box.scrollIntoView({
        behavior: "smooth"
    });

    loadDispatchSummary();
});

document.getElementById("monthFilter").addEventListener("input", loadDispatchSummary);
document.getElementById("yearFilter").addEventListener("input", loadDispatchSummary);
document.getElementById("customerFilter").addEventListener("input", loadDispatchSummary);
document.getElementById("partFilter").addEventListener("input", loadDispatchSummary);

</script>
</body>