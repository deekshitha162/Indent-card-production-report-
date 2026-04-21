<?php
$conn = new mysqli("localhost", "root", "", "production_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>View Dispatch</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
body{
    font-family: Poppins;
    margin: 0;
    background: #eef1f5;
}

/* HEADER */
.header{
    width: 100%;
    margin: 1px auto;
    background: white;
    padding: 10px 20px;
    border-radius: 10px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);

    display: flex;
    justify-content: center;   /* 🔥 CENTER */
    align-items: center;
}
.header-title{
    font-size: 16px;
    font-weight: 600;
    color: #1e293b;
}
.header-buttons{
    display: flex;
    gap: 15px;
}

.page-heading{
    width: 95%;
    margin: 10px auto 0 auto;
}

.main-title{
    margin: 0;
    font-size: 22px;
    font-weight: 600;
    color: #1e293b;
}

.sub-title{
    margin: 4px 0 0 0;
    font-size: 13px;
    color: #64748b;
}

/* BUTTON */
.nav-btn{
    display: flex;
    align-items: center;
    gap: 6px;
    background: #f1f5f9;
    border: none;
    padding: 10px 20px;
    border-radius: 10px;
    cursor: pointer;
    font-size: 14px;
}

/* ICON INSIDE BUTTON */
.nav-btn span{
    display: flex;
    align-items: center;
    font-size: 16px;
}

/* ACTIVE */
.nav-btn.active{
    background: black;
    color: white;
}
.nav-btn span{
    font-size: 16px;
    display: flex;
    align-items: center;
}
/* SEARCH CARD */
.search-wrapper{
    width: 95%;
    margin: 30px auto;
}
.search-card{
    position: relative; /* 🔥 important */
}

.search-card{
    width: 100%;
    padding: 20px;
    border-radius: 15px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    background: white;
}

.search-input-box{
    display: flex;
    align-items: center;
    background: #f1f5f9;
    padding: 10px 12px;
    border-radius: 10px;
}
.search-input-box{
    flex: 2; /* takes more space */
}

.search-input-box .icon{
    margin-right: 8px;
}

#description{
    border: none;
    outline: none;
    background: transparent;
    width: 100%;
}

/* SUMMARY BOXES */
.summary-boxes{
    flex: 1;
    display: flex;
    justify-content: flex-end;
    gap: 15px;
}

.summary{
    flex: 1;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px;
    border-radius: 12px;
}

.summary .icon{
    font-size: 20px;
}

.summary .label{
    font-size: 11px;
    opacity: 0.7;
}

.summary .value{
    font-size: 20px;
    font-weight: 600;
}

/* COLORS like screenshot */
.planned-box{
    background: #e6f0ff;
    color: #1e3a8a;
    border: 1px solid #bcd2ff;
}

.dispatch-box{
    background: #e8f8ef;
    color: #166534;
    border: 1px solid #b7ebc6;
}
.brown{
    background:#f3e8ff;  /* light maroon feel */
    color:#7c2d12;
    border:1px solid #e9d5ff;
}

/* SUGGESTIONS */
#suggestions{
    position: absolute;
    top: 100%;          /* 🔥 directly below input */
    left: 0;
    width: 100%;
    margin-top: 5px;

    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;

    display: none;
    max-height: 150px;
    overflow-y: auto;
    z-index: 1000;
}

#suggestions div{
    padding: 8px;
    cursor: pointer;
}

#suggestions div:hover{
    background: #f1f5f9;
}

/* TABLE */
.top-row{
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

table{
    width: 100%;
    border-collapse: collapse;
}

th, td{
    padding: 10px;
    border: 1px solid #ddd;
    text-align: center;
}

th{
    background: #f1f1f1;
}

tr:hover{
    background: #f9fafb;
}

/* STATUS */
.status-completed{
    color: green;
    font-weight: 600;
}

.status-pending{
    color: red;
    font-weight: 600;
}

.status-stocked{
    color: blue;
    font-weight: 600;
}
.quick-select{
    margin-top: -10px;
}

.qs-title{
    font-weight: 600;
    margin-bottom: 10px;
    color: #1e293b;
}

.qs-list{
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.qs-chip{
    padding: 8px 14px;
    border-radius: 20px;
    background: #f1f5f9;
    cursor: pointer;
    font-size: 13px;
    transition: 0.2s;
}

.qs-chip:hover{
    background: black;
    color: white;
}
#detailsPopup{
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    
    width: 90%;
    max-width: 1000px;
    height: 85vh;

    background: white;
    border-radius: 16px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.25);

    padding: 25px;
    overflow: hidden;

    display: none;
    z-index: 9999;
}

/* 🔥 INNER SCROLL */
.popup-body{
    height: 100%;
    overflow-y: auto;
    padding-right: 10px;
}

/* HEADER */
.popup-header{
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.popup-title{
    font-size: 18px;
    font-weight: 600;
}

/* CLOSE BUTTON */
.close-btn{
    background: black;
    color: white;
    border: none;
    padding: 6px 12px;
    border-radius: 8px;
    cursor: pointer;
}
/* 🔥 HEADING ROW */
.heading-row{
    display: flex;
    justify-content: space-between;
    align-items: center;
}

/* 🔥 DASHBOARD BUTTON */
.dashboard-btn{
    display: flex;
    align-items: center;
    gap: 15px;
    margin-right: 100px;

    background: black;
    color: white;

    border: none;
    padding: 10px 15px;
    border-radius: 12px;

    font-size: 14px;
    cursor: pointer;

    transition: 0.2s;
}

/* HOVER EFFECT */
.dashboard-btn:hover{
    background: #1e293b;
}
.filter-row{
    display: flex;
    gap: 10px;
    margin-top: 15px;
    flex-wrap: wrap;
}

.filter-row input,
.filter-row select{
    padding: 8px 10px;
    border-radius: 8px;
    border: 1px solid #ccc;
}
.details-grid{
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px 30px;
    margin-top: 10px;
}

.details-grid div{
    background: #f8fafc;
    padding: 8px 10px;
    border-radius: 6px;
    font-size: 14px;
}
</style>
</head>

<body>

<!-- HEADER -->
<div class="header">
    <!-- LEFT TITLE -->
    <div class="header-title">
        
    </div>
    <div class="header-buttons">

        <div class="header">
    <div class="header-buttons">

        <button class="nav-btn <?php if($currentPage == 'dispatch.php') echo 'active'; ?>"
    onclick="location.href='dispatch.php'">
    <i class="fa-solid fa-arrow-up-right-from-square"></i> Dispatch
</button>

<button class="nav-btn <?php if($currentPage == 'viewdispatch.php') echo 'active'; ?>"
    onclick="location.href='viewdispatch.php'">
    <i class="fa-regular fa-eye"></i> View
</button>

    </div>
</div>
    </div>
</div>

<div class="page-heading">

    <div class="heading-row">

        <!-- LEFT -->
        <div>
            <h2 class="main-title">Dispatch Summary</h2>
            <p class="sub-title">Overview of all dispatched orders & current status</p>
        </div>

        <!-- RIGHT -->
        <button class="dashboard-btn" onclick="location.href='dashboard.php'">
            <i class="fa-solid fa-house"></i> Dashboard
        </button>

    </div>

</div>
<!-- SEARCH CARD -->
<div class="search-wrapper">
    <div class="search-card">

    <div class="top-row">

        <!-- LEFT: SEARCH -->
        <div class="search-input-box">
            <span class="icon">🔍</span>
            <input type="text" id="description" placeholder="Search by description name....">
        </div>

        <!-- RIGHT: SUMMARY -->
        <div class="summary-boxes">
            
    <div class="summary planned-box">
        <div class="icon">📦</div>
        <div>
            <div class="label">TOTAL PLANNED</div>
            <div class="value" id="totalPlanned">0</div>
        </div>
    </div>

    <div class="summary dispatch-box">
        <div class="icon">🚚</div>
        <div>
            <div class="label">TOTAL DISPATCH</div>
            <div class="value" id="totalDispatch">0</div>
        </div>
    </div>

    <!-- ✅ NEW BALANCE BOX -->
    <div class="summary brown">
        <div class="icon">📦</div>
        <div>
            <div class="label">BALANCE</div>
            <div class="value" id="totalBalance">0</div>
        </div>
    </div>

</div>
    </div>

    <div id="suggestions"></div>
    <div class="quick-select">

    <div class="qs-title">Quick Select Description</div>

    <div id="quickList" class="qs-list">
        <!-- dynamic from DB -->
    </div>

</div>

</div>
<div class="filter-row">

    <input type="text" id="filterCustomer" placeholder="Search Customer...">

    <input type="date" id="fromDate">
    <input type="date" id="toDate">

    <select id="yearFilter">
        <option value="">All Years</option>
    </select>

</div>


<!-- TABLE -->
<div class="table-container">
    <table id="resultTable">
        <div class="table-container" id="tableBox" style="display:none;"></div>
        <thead>
            <tr>
                <th>Customer</th>
                <th>PO No</th>
                <th>PO Date</th>
                <th>PO Qty</th>
                <th>Planned</th>
                <th>Dispatch Date</th>
                <th>Dispatch Qty</th>
                <th>Cancelled Qty</th>
                <th>Pending</th>
                <th>Status</th>
                <th>View</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
   
</div>
<div id="detailsPopup" style="
position:fixed;
top:50%;
left:50%;
transform:translate(-50%,-50%);
background:white;
padding:25px;
border-radius:12px;
box-shadow:0 10px 30px rgba(0,0,0,0.3);
display:none;
width:700px;
max-height:80vh;
overflow:auto;
z-index:9999;
">

<h3>PO Full Details</h3>

<div id="recordDetails"></div>

<h4 style="margin-top:20px;">Dispatch History</h4>
<table style="width:100%; border-collapse:collapse;">
<thead>
<tr>
    <th>Date</th>
    <th>po no</th>
    <th>Invoice</th>
    <th>Dispatch</th>
    <th>Cancelled</th>
    <th>Remarks</th>
</tr>
</thead>
<tbody id="dispatchDetails"></tbody>
</table>

<br>
<button onclick="closeDetails()">Close</button>
</div>

<script>
const input = document.getElementById("description");
const suggestionBox = document.getElementById("suggestions");
let fullData = [];

/* AUTOCOMPLETE */
input.addEventListener("keyup", function() {
    let value = this.value;

    if (value.length < 1) {
        suggestionBox.style.display = "none";
        return;
    }

    fetch("fetch_viewdescription.php?term=" + value)
    .then(res => res.text())
    .then(data => {
         
        suggestionBox.innerHTML = data;
        suggestionBox.style.display = "block";
    });
});

/* SELECT DESCRIPTION */
function selectDescription(value){
    
    input.value = value;
    suggestionBox.style.display = "none";

    document.getElementById("tableBox").style.display = "block";
    

    document.querySelector("#resultTable tbody").innerHTML =
        "<tr><td colspan='9'>Loading...</td></tr>";

    fetch("fetch_viewdata.php?description=" + value)
    .then(res => res.json())
    .then(data => {
        fullData = data;
        let years = [...new Set(fullData.map(r => r.po_date?.substring(0,4)))];

let yearSelect = document.getElementById("yearFilter");
yearSelect.innerHTML = '<option value="">All Years</option>';

years.forEach(y => {
    if(y){
        let opt = document.createElement("option");
        opt.value = y;
        opt.textContent = y;
        yearSelect.appendChild(opt);
    }
});     

    let rows = "";
    let totalPlanned = 0;
    let totalDispatch = 0;

    if(data.length === 0){
        rows = "<tr><td colspan='9'>No Data Found</td></tr>";
    } else {

        data.forEach(row => {

            totalPlanned += Number(row.planned);
            totalDispatch += Number(row.dispatch_qty);

            let statusClass = "";

if(row.status === "Stocked"){
    statusClass = "status-stocked";   // BLUE
}
else if(row.status === "Completed" || row.status === "Dispatched"){
    statusClass = "status-completed"; //  GREEN
}
else{
    statusClass = "status-pending";   //  RED
}

            rows += `
            <tr>
               <td>${row.customer || '-'}</td>
<td>${row.po_no || '-'}</td>
<td>${row.po_date == '0000-00-00' || !row.po_date ? '-' : row.po_date}</td>
<td>${row.po_qty == 0 ? '-' : row.po_qty}</td>
<td>${row.planned == 0 ? '-' : row.planned}</td>
<td>${row.dispatch_date || '-'}</td>
<td>${row.dispatch_qty == 0 ? '-' : row.dispatch_qty}</td>
<td>${row.cancelled_qty == 0 ? '-' : row.cancelled_qty}</td>
<td>${row.po_pending == 0 ? '-' : row.po_pending}</td>
                <td class="${statusClass}">${row.status}</td>
                <td>
    <span 
    onclick="openDetails(
        \`${value}\`,
        \`${row.customer}\`,
        \`${row.po_no}\`
    )"
          style="cursor:pointer; display:inline-flex; align-items:center;">
        
        <!-- BLACK & WHITE EYE ICON -->
        <svg width="18" height="18" viewBox="0 0 24 24" fill="black">
            <path d="M12 5c-7 0-10 7-10 7s3 7 10 7 10-7 10-7-3-7-10-7zm0 12c-3 
                     0-5-2-5-5s2-5 5-5 5 2 5 5-2 5-5 5zm0-8a3 3 0 100 6 
                     3 3 0 000-6z"/>
        </svg>

    </span>
</td>
            </tr>`;
        });
    }

    // ✅ FIRST render table
    document.querySelector("#resultTable tbody").innerHTML = rows;

    // ✅ THEN update totals
    document.getElementById("totalPlanned").innerText = totalPlanned;
    document.getElementById("totalDispatch").innerText = totalDispatch;

    // ✅ FINALLY calculate balance
    let balance = totalPlanned - totalDispatch;

    if(balance < 0){
        balance = 0;
    }

    document.getElementById("totalBalance").innerText = balance;

});
    
}

function openDetails(description, customer, po_no){
    description = decodeURIComponent(description);
    customer = decodeURIComponent(customer);
    po_no = decodeURIComponent(po_no);


    fetch(`get_po_details.php?description=${encodeURIComponent(description)}&customer=${encodeURIComponent(customer)}&po_no=${encodeURIComponent(po_no)}`)
    .then(res => res.text())
    .then(text => {

        console.log("RAW RESPONSE:", text);

        let data = JSON.parse(text);

        /* ================= RECORD ================= */
        let r = data.record || {};

        let recordHTML = `

<div class="details-grid">

    <div><b>Description:</b> ${r.description || '-'}</div>
    <div><b>Part No:</b> ${r.part_no || '-'}</div>

    <div><b>Customer:</b> ${r.customer || '-'}</div>
    <div><b>Card Release:</b> ${r.card_release_date || '-'}</div>

    <div><b>PO No:</b> ${r.po_no || '-'}</div>
    <div><b>PO Date:</b> ${r.po_date == '0000-00-00' ? '-' : r.po_date}</div>

    <div><b>MO No:</b> ${r.mo_no || '-'}</div>
    <div><b>Previous MO:</b> ${r.prev_mo_no || '-'}</div>

    <div><b>Accepted Date:</b> ${r.po_accepted_date == '0000-00-00' ? '-' : r.po_accepted_date}</div>
    <div><b>Due Date:</b> ${r.po_due_date == '0000-00-00' ? '-' : r.po_due_date}</div>

    <div><b>PO Qty:</b> ${r.po_qty || '-'}</div>
    <div><b>Planned Qty:</b> ${r.planned_qty || '-'}</div>

</div>

<hr>
`;

        document.getElementById("recordDetails").innerHTML = recordHTML;

        /* ================= DISPATCH ================= */
        let rows = "";

        (data.dispatch || []).forEach(d => {
            rows += `
            <tr>
                <td>${d.dispatch_date}</td>
                <td>${po_no}</td>
                <td>${d.invoice_no}</td>
                <td>${d.qty_dispatch}</td>
                <td>${d.qty_cancelled}</td>
                <td>${d.remarks}</td>
            </tr>
            `;
        });

        document.getElementById("dispatchDetails").innerHTML = rows;

        document.getElementById("detailsPopup").style.display = "block";

    })
    .catch(err => {
        console.log("ERROR:", err);
    });
}


function closeDetails(){
    document.getElementById("detailsPopup").style.display = "none";
}
window.addEventListener("load", function(){

    fetch("fetch_quick_description.php")
    .then(res => res.text())
    .then(data => {
        document.getElementById("quickList").innerHTML = data;
    });

});

function hideTableOutside(e){

    let table = document.getElementById("tableBox");
    let searchCard = document.querySelector(".search-card");

    if(table.style.display === "block"){

        if(searchCard.contains(e.target) || table.contains(e.target)){
            return;
        }

        table.style.display = "none";
        document.removeEventListener("click", hideTableOutside);
    }
}
function renderTable(data){

    let rows = "";

    if(data.length === 0){
        rows = "<tr><td colspan='11'>No Data Found</td></tr>";
    } else {

        data.forEach(row => {

            let statusClass = "";

            if(row.status === "Stocked"){
                statusClass = "status-stocked";
            }
            else if(row.status === "Completed" || row.status === "Dispatched"){
                statusClass = "status-completed";
            }
            else{
                statusClass = "status-pending";
            }

            rows += `
            <tr>
                <td>${row.customer || '-'}</td>
                <td>${row.po_no || '-'}</td>
                <td>${row.po_date == '0000-00-00' || !row.po_date ? '-' : row.po_date}</td>
                <td>${row.po_qty == 0 ? '-' : row.po_qty}</td>
                <td>${row.planned == 0 ? '-' : row.planned}</td>
                <td>${row.dispatch_date || '-'}</td>
                <td>${row.dispatch_qty == 0 ? '-' : row.dispatch_qty}</td>
                <td>${row.cancelled_qty == 0 ? '-' : row.cancelled_qty}</td>
                <td>${row.po_pending == 0 ? '-' : row.po_pending}</td>
                <td class="${statusClass}">${row.status}</td>
                <td>👁</td>
            </tr>`;
        });
    }

    document.querySelector("#resultTable tbody").innerHTML = rows;
}

function applyFilters(){

    let customer = document.getElementById("filterCustomer").value.toLowerCase();
    let fromDate = document.getElementById("fromDate").value;
    let toDate = document.getElementById("toDate").value;
    let year = document.getElementById("yearFilter").value;

    let filtered = fullData.filter(row => {

        let matchCustomer = (row.customer || "").toLowerCase().includes(customer);

        let matchDate = true;
        if(fromDate && row.po_date < fromDate) matchDate = false;
        if(toDate && row.po_date > toDate) matchDate = false;

        let matchYear = true;
        if(year){
            matchYear = row.po_date && row.po_date.startsWith(year);
        }

        return matchCustomer && matchDate && matchYear;
    });

    renderTable(filtered);
}

document.getElementById("filterCustomer").addEventListener("input", applyFilters);
document.getElementById("fromDate").addEventListener("change", applyFilters);
document.getElementById("toDate").addEventListener("change", applyFilters);
document.getElementById("yearFilter").addEventListener("change", applyFilters);

window.addEventListener("click", function(e){
    let popup = document.getElementById("detailsPopup");

    if(popup.style.display === "block" && !popup.contains(e.target)){
        closeDetails();
    }
});
</script>

</body>
</html>