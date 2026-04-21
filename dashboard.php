<?php
$conn = new mysqli("localhost", "root", "", "production_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$currentPage = basename($_SERVER['PHP_SELF']);

/* FETCH SUMMARY */
$query = "
SELECT 
    r.description,
    SUM(r.planned_qty) AS total_planned,
    SUM(r.po_qty) AS total_po,
    SUM(r.po_pending_qty) AS total_po_balance,
    (
        SELECT COALESCE(SUM(d.qty_dispatch),0)
        FROM dispatch d
        WHERE d.description = r.description
    ) AS total_dispatch
FROM record r
GROUP BY r.description
";

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Dashboard</title>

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
    margin: 5px auto;
    background: white;
    padding: 10px 20px;
    border-radius: 10px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    display: flex;
    justify-content: center;
}

.header-buttons{
    display: flex;
    gap: 15px;
}

.nav-btn{
    display: flex;
    align-items: center;
    gap: 6px;
    background: #f1f5f9;
    border: none;
    padding: 8px 18px;
    border-radius: 20px;
    cursor: pointer;
}

.nav-btn.active{
    background: black;
    color: white;
}

/* HELLO */
.hello-box{
    width: 95%;
    margin: auto;
    display: flex;
    align-items: center;
    gap: 10px;
}

.hello-box i{
    font-size: 28px;
    background: black;
    color: white;
    padding: 10px;
    border-radius: 10px;
}

/* CARDS */
.cards{
    width: 95%;
    margin: auto;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px,1fr));
    gap: 20px;
}

.card{
    background: white;
    padding: 18px;
    border-radius: 12px;
    cursor: pointer;
    transition: 0.2s;
}

.card:hover{
    transform: translateY(-3px);
}

/* PROGRESS */
.progress{
    height: 8px;
    background: #eee;
    border-radius: 10px;
    margin: 12px 0;
}

.bar{
    height: 100%;
    background: orange;
    border-radius: 10px;
}

/* STATS */
.stats{
    display: grid;
    grid-template-columns: repeat(4,1fr);
    gap: 10px;
    text-align: center;
}

.blue{color:#2563eb;}
.green{color:#16a34a;}
.red{color:#dc2626;}
.purple{color:#7c3aed;}

/* TABLE */
#detailsSection{
    width:95%;
    margin:20px auto;
    display:none;
}

table{
    width:100%;
    border-collapse: collapse;
    background:white;
}

th,td{
    border:1px solid #ddd;
    padding:8px;
    text-align:center;
}

th{
    background:#f1f1f1;
}
#detailsSection{
    width:95%;
    margin:20px auto;
    display:none;
    overflow-x:auto;   /* 👈 IMPORTANT */
}
table{
    width:100%;
    border-collapse: collapse;
    background:white;
    min-width:1200px;  /* 👈 forces horizontal scroll */
}
th, td{
    border:1px solid #ddd;
    padding:8px;
    text-align:center;
    white-space: nowrap; /* 👈 IMPORTANT */
}

.card-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.other-dispatch-btn{
    font-size:13px;
    color:#000;
    cursor:pointer;
    font-weight:500;
}

.other-dispatch-btn:hover{
    text-decoration: underline;
}

.tabs{
    width:95%;
    margin:15px auto;
    display:flex;
    gap:25px;
    border-bottom:2px solid #ddd;
}

.tab{
    padding:10px 5px;
    cursor:pointer;
    font-weight:500;
    color:#555;
    position:relative;
}

.tab.active{
    color:#2563eb;
}

.tab.active::after{
    content:"";
    position:absolute;
    bottom:-2px;
    left:0;
    width:100%;
    height:3px;
    background:#2563eb;
    border-radius:5px;
}
</style>
</head>

<body>

<!-- HEADER -->
<div class="header">
    <div class="header-buttons">

        <button class="nav-btn <?php if($currentPage == 'dashboard.php') echo 'active'; ?>"
            onclick="location.href='dashboard.php'">
            <i class="fa-solid fa-house"></i> Dashboard
        </button>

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

<!-- HELLO -->
<div class="hello-box">
    <i class="fa-regular fa-user"></i>
    <div>
        <b>Hello User</b><br>
        <small>Production Overview</small>
    </div>
</div>

<!-- TABS -->
<div class="tabs">
    <span class="tab active" onclick="switchTab('dashboard', event)">Dashboard</span>
    <span class="tab" onclick="openComponents(event)">Components</span>
    <span class="tab" onclick="openCustomers(event)">Customers</span>
    <span class="tab" onclick="openUpdates(event)">Recent Updates</span>
</div>

<div id="dashboardTab">
    <!-- EXISTING cards + details section -->
</div>

<div id="componentsDropdown" style="
    position:absolute;
    display:none;
    z-index:1000;
"></div>

<div id="customersDropdown" style="
    position:absolute;
    display:none;
    z-index:1000;
"></div>

<div id="updatesTab" style="display:none;">
    <div id="updatesContainer" style="
        width:95%;
        margin:20px auto;
        display:none;
        grid-template-columns: repeat(auto-fit, minmax(220px,1fr));
        gap:20px;
    "></div>
</div>
<!-- CARDS -->
<div class="cards">

<?php
while($row = $result->fetch_assoc()){

    $planned  = $row['total_planned'] ?? 0;
    $po       = $row['total_po'] ?? 0;
    $dispatch = $row['total_dispatch'] ?? 0;

    $balance = max(0, $planned - $dispatch);
    $po_balance = $row['total_po_balance'];

    $percent = ($planned > 0) ? ($dispatch / $planned) * 100 : 0;
?>

<div class="card" data-desc="<?php echo $row['description']; ?>">

    <div class="card-header">
        <h4><?php echo $row['description']; ?></h4>

        <span class="other-dispatch-btn"
      data-desc="<?php echo $row['description']; ?>">
    + Other Customer Dispatch
</span>
    </div>

    <div class="progress">
        <div class="bar" style="width:<?php echo $percent; ?>%"></div>
    </div>

    <div class="stats">

        <div class="blue">
            Planned<br><b><?php echo $planned; ?></b>
        </div>

       <div class="green dispatch-click" 
     data-desc="<?php echo $row['description']; ?>"
     style="cursor:pointer;">
    Dispatch<br><b><?php echo $dispatch; ?></b>
</div>

        <div class="red po-click"
     data-desc="<?php echo $row['description']; ?>"
     style="cursor:pointer;">
    PO Balance<br><b><?php echo $po_balance; ?></b>
</div>

        <div class="purple">
            Balance<br><b><?php echo $balance; ?></b>
        </div>

    </div>

</div>

<?php } ?>

</div>

<!-- DETAILS TABLE -->
<div id="detailsSection">
    

<table>
<thead>
<tr>
<th>Card No</th>
<th>Description</th>
<th>Part No</th>
<th>Customer</th>
<th>PO No</th>
<th>PO Date</th>
<th>MO No</th>
<th>Prev MO</th>
<th>Accepted</th>
<th>Due</th>
<th>PO Qty</th>
<th>Planned</th>
<th>Dispatch Date</th>
<th>Invoice</th>
<th>Dispatch</th>
<th>Balance</th>
<th>Remarks</th>
<th>View</th>
</tr>
</thead>

<tbody id="detailsTable"></tbody>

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
    <th>PO No</th>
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
    let currentView = "";
    function show(value){
    if(value === null || value === undefined || value === "" || value == 0){
        return "-";
    }
    return value;
}
function loadDetails(description){



    document.getElementById("detailsTable").innerHTML = "";
    document.getElementById("detailsSection").style.display = "block";

    // ✅ THIS LINE MISSING BEFORE (VERY IMPORTANT)
    document.querySelector("#detailsSection thead").innerHTML = `
    <tr>
        <th>Card No</th>
        <th>Description</th>
        <th>Part No</th>
        <th>Customer</th>
        <th>PO No</th>
        <th>PO Date</th>
        <th>MO No</th>
        <th>Prev MO</th>
        <th>Accepted</th>
        <th>Due</th>
        <th>PO Qty</th>
        <th>Planned</th>
        <th>Dispatch Date</th>
        <th>Invoice</th>
        <th>Dispatch</th>
        <th>Balance</th>
        <th>Remarks</th>
        <th>View</th>
        <th>Status</th>
    </tr>`;

    fetch("fetch_dashboard_details.php?description=" + encodeURIComponent(description))
    .then(res => res.json())
    .then(data => {

        let rows = "";

        data.forEach(row => {

            let balance = row.po_qty - row.dispatch_qty;
            if(balance < 0) balance = 0;

            rows += `
            <tr>
                <td>${show(row.card_no)}</td>
    <td>${show(row.description)}</td>
    <td>${show(row.part_no)}</td>
    <td>${show(row.customer)}</td>
    <td>${show(row.po_no)}</td>
    <td>${show(row.po_date)}</td>
    <td>${show(row.mo_no)}</td>
    <td>${show(row.prev_mo_no)}</td>
    <td>${show(row.po_accepted_date)}</td>
    <td>${show(row.po_due_date)}</td>
    <td>${show(row.po_qty)}</td>
    <td>${show(row.planned_qty)}</td>
    <td>${show(row.dispatch_date)}</td>
    <td>${show(row.invoice_no)}</td>
    <td>${show(row.dispatch_qty)}</td>
    <td>${show(balance)}</td>
    <td>${show(row.remarks)}</td>
    <td>
${(Number(row.dispatch_qty) >= Number(row.po_qty))
    ? '<span style="color:green;font-weight:600;">Completed</span>'
    : '<span style="color:red;font-weight:600;">Pending</span>'}
</td>

    <td>
  <span class="view-btn"
        data-desc="${row.description}"
        data-po="${row.po_no}"
        data-customer="${row.customer}"   // ✅ ADD THIS
        style="cursor:pointer;">👁</span>
</td>
            </tr>`;
        });

        document.getElementById("detailsTable").innerHTML = rows;
    });
}
function loadDispatchDetails(description){

document.getElementById("detailsTable").innerHTML = "";
document.querySelector("#detailsSection thead").innerHTML = "";
    currentView = "dispatch";
    document.getElementById("detailsTable").innerHTML = ""; // ✅ clear before new data

    document.getElementById("detailsSection").style.display = "block";

    document.querySelector("#detailsSection thead").innerHTML = `
    <tr>
        <th>Dispatch Date</th>
        <th>Description</th>
        <th>Customer</th>
        <th>PO No</th>
        <th>Invoice</th>
        <th>Dispatch Qty</th>
    </tr>`;

    fetch("fetch_dashboard_dispatchdetails.php?description=" + encodeURIComponent(description))
    .then(res => res.json())
    .then(data => {

        let rows = "";

        data.forEach(row => {
            rows += `
            <tr>
                <td>${show(row.dispatch_date)}</td>
<td>${show(row.description)}</td>
<td>${show(row.customer)}</td>
<td>${show(row.po_no)}</td>
<td>${show(row.invoice_no)}</td>
<td>${show(row.qty_dispatch)}</td>
            </tr>`;
        });

        document.getElementById("detailsTable").innerHTML = rows;
    });
}
function loadPOBalanceDetails(description){
    document.getElementById("detailsTable").innerHTML = "";
document.querySelector("#detailsSection thead").innerHTML = "";
    currentView = "po_balance";

    document.getElementById("detailsTable").innerHTML = "";
    document.getElementById("detailsSection").style.display = "block";

    document.querySelector("#detailsSection table thead").innerHTML = `
    <tr>
        <th>Card No</th>
        <th>Description</th>
        <th>Part No</th>
        <th>Customer</th>
        <th>PO No</th>
        <th>PO Date</th>
        <th>MO No</th>
        <th>Prev MO No</th>
        <th>PO Accepted Date</th>
        <th>PO Due Date</th>
        <th>PO Qty</th>
        <th>Dispatch Qty</th>
        <th>Balance Qty</th>
    </tr>`;

    fetch("fetch_dashboard_po_balance.php?description=" + encodeURIComponent(description))
    .then(res => res.json())
    .then(data => {

        let rows = "";

        data.forEach(row => {

            rows += `
            <tr>
                <td>${show(row.card_no)}</td>
<td>${show(row.description)}</td>
<td>${show(row.part_no)}</td>
<td>${show(row.customer)}</td>
<td>${show(row.po_no)}</td>
<td>${show(row.po_date)}</td>
<td>${show(row.mo_no)}</td>
<td>${show(row.previous_mo_no)}</td>
<td>${show(row.po_accepted_date)}</td>
<td>${show(row.po_due_date)}</td>
<td>${show(row.po_qty)}</td>
<td>${show(row.dispatch_qty)}</td>
<td>${show(row.balance_qty)}</td>
            </tr>`;
        });

        document.getElementById("detailsTable").innerHTML = rows;
    });
}


function loadOtherDispatchDetails(description, po_no){

document.getElementById("detailsTable").innerHTML = "";
document.querySelector("#detailsSection thead").innerHTML = "";

    currentView = "other_dispatch";

    document.getElementById("detailsTable").innerHTML = "";
    document.getElementById("detailsSection").style.display = "block";

    document.querySelector("#detailsSection thead").innerHTML = `
    <tr>
        <th>Dispatch Date</th>
        <th>Description</th>
        <th>Customer</th>
        <th>PO No</th>
        <th>Invoice</th>
        <th>Dispatch Qty</th>

    </tr>`;

    fetch("fetch_dashboard_other_details.php?description="
        + encodeURIComponent(description)
        + "&po_no=" + encodeURIComponent(po_no))
    .then(res => res.json())
    .then(data => {

        let rows = "";

        data.forEach(row => {
            rows += `
            <tr>
                <td>${show(row.dispatch_date)}</td>
                <td>${show(row.description)}</td>
                <td>${show(row.customer)}</td>
                <td>${show(row.po_no)}</td>
                <td>${show(row.invoice_no)}</td>
                <td>${show(row.qty_dispatch)}</td>
            </tr>`;
        });

        document.getElementById("detailsTable").innerHTML = rows;
    });
}

function openPopupDetails(description, customer, po_no){

    fetch(`get_po_details.php?description=${encodeURIComponent(description)}&customer=${encodeURIComponent(customer)}&po_no=${encodeURIComponent(po_no)}`)
    .then(res => res.json())
    .then(data => {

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

        /* DISPATCH HISTORY */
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
            </tr>`;
        });

        document.getElementById("dispatchDetails").innerHTML = rows;

        document.getElementById("detailsPopup").style.display = "block";

    });
}
document.addEventListener("click", function(e){

    const otherBtn = e.target.closest(".other-dispatch-btn");
    if(otherBtn){
        e.stopPropagation();

        let desc = otherBtn.getAttribute("data-desc");
        loadOtherDispatchDetails(desc);

        return; // ✅ STOP EVERYTHING
    }

    const dispatchEl = e.target.closest(".dispatch-click");
    if(dispatchEl){
        e.stopPropagation();
        loadDispatchDetails(dispatchEl.getAttribute("data-desc"));
        return;
    }

    const po = e.target.closest(".po-click");
    if(po){
        e.stopPropagation();
        loadPOBalanceDetails(po.getAttribute("data-desc"));
        return;
    }

    const card = e.target.closest(".card");
    if(card){
        loadDetails(card.getAttribute("data-desc"));
    }
    const viewBtn = e.target.closest(".view-btn");

if(viewBtn){
    e.stopPropagation();

    let desc = viewBtn.getAttribute("data-desc");
    let po   = viewBtn.getAttribute("data-po");

    
    let customer = viewBtn.getAttribute("data-customer");

    openPopupDetails(desc, customer, po);

    return;
}

});
function closeDetails(){
    document.getElementById("detailsPopup").style.display = "none";
}
window.addEventListener("click", function(e){
    let popup = document.getElementById("detailsPopup");

    if(e.target === popup){
        popup.style.display = "none";
    }
});

function switchTab(tab){

    // remove active
    document.querySelectorAll(".tab").forEach(t => t.classList.remove("active"));
    event.target.classList.add("active");

    // hide ALL dynamic sections first (IMPORTANT)
    document.querySelector(".cards").style.display = "none";
    document.getElementById("detailsSection").style.display = "none";
    document.getElementById("componentsDropdown").style.display = "none";
    document.getElementById("customersDropdown").style.display = "none";
    document.getElementById("updatesTab").style.display = "none"; // 🔥 THIS WAS MISSING

    // now show only selected
    if(tab === "dashboard"){
        document.querySelector(".cards").style.display = "grid";
    }

    if(tab === "customers"){
        // handled by openCustomers()
    }

    if(tab === "updates"){
        // handled by openUpdates()
    }
}
function showComponentsDropdown(el){

    fetch("fetch_dashboard_components_list.php")
    .then(res => res.json())
    .then(data => {

        let box = document.getElementById("componentsDropdown");

        let rect = el.getBoundingClientRect();

        // 👇 POSITION EXACTLY BELOW TAB
        box.style.top  = (rect.bottom + window.scrollY) + "px";
        box.style.left = (rect.left + window.scrollX) + "px";
        box.style.display = "block";

        box.innerHTML = `
            <div style="
                background:white;
                border-radius:8px;
                box-shadow:0 10px 25px rgba(0,0,0,0.15);
                min-width:200px;
                overflow:hidden;
            ">
                ${data.map(item => `
                    <div class="comp-item" style="
                        padding:12px;
                        cursor:pointer;
                    ">
                        ${item.description}
                    </div>
                `).join("")}
            </div>
        `;
    });
}
function openComponents(e){

    // active tab highlight
    document.querySelectorAll(".tab").forEach(t => t.classList.remove("active"));
    e.target.classList.add("active");

    // hide dashboard content
    document.querySelector(".cards").style.display = "none";
    document.getElementById("detailsSection").style.display = "none";

    // 👉 CALL DROPDOWN PROPERLY
    showComponentsDropdown(e.target);
}

function showCustomersDropdown(el){

    fetch("fetch_dashboard_customers_list.php")
    .then(res => res.json())
    .then(data => {

        let box = document.getElementById("customersDropdown");

        let rect = el.getBoundingClientRect();

        box.style.top  = (rect.bottom + window.scrollY) + "px";
        box.style.left = (rect.left + window.scrollX) + "px";
        box.style.display = "block";

        box.innerHTML = `
            <div style="
                background:white;
                border-radius:8px;
                box-shadow:0 10px 25px rgba(0,0,0,0.15);
                min-width:200px;
                overflow:hidden;
            ">
                ${data.map(item => `
                    <div class="cust-item" style="
                        padding:12px;
                        cursor:pointer;
                    ">
                        ${item.customer}
                    </div>
                `).join("")}
            </div>
        `;
    });
}

function openCustomers(e){

    // active tab
    document.querySelectorAll(".tab").forEach(t => t.classList.remove("active"));
    e.target.classList.add("active");

    // hide dashboard
    document.getElementById("dashboardTab").style.display = "none";

    // hide components dropdown
    document.getElementById("componentsDropdown").style.display = "none";

    // show customers dropdown
    showCustomersDropdown(e.target);
}
document.addEventListener("click", function(e){

    if(!e.target.closest(".tab") && !e.target.closest("#componentsDropdown")){
        document.getElementById("componentsDropdown").style.display = "none";
    }

    if(!e.target.closest(".tab") && !e.target.closest("#customersDropdown")){
        document.getElementById("customersDropdown").style.display = "none";
    }

});

function openUpdates(e){

    // active tab
    document.querySelectorAll(".tab").forEach(t => t.classList.remove("active"));
    e.target.classList.add("active");

    // hide everything
    document.querySelector(".cards").style.display = "none";
    document.getElementById("detailsSection").style.display = "none";
    document.getElementById("componentsDropdown").style.display = "none";
    document.getElementById("customersDropdown").style.display = "none";

    // show updates section
    document.getElementById("updatesTab").style.display = "block";

    let box = document.getElementById("updatesContainer");
    box.style.display = "grid";
    box.innerHTML = "Loading...";

    fetch("fetch_dashboard_recent_updates.php")
    .then(res => res.json())
    .then(data => {

        let html = "";

        data.forEach((item, index) => {

            let emoji = "🔥";   // simple & clean
            if(index === 0) emoji = "🚀";  // top one
            if(index === 1) emoji = "⭐";
            if(index === 2) emoji = "🎯";

            html += `
            <div style="
                background:white;
                padding:20px;
                border-radius:14px;
                box-shadow:0 10px 25px rgba(0,0,0,0.08);
                text-align:center;
            ">

                <div style="font-size:26px;">${emoji}</div>

                <h3 style="margin:10px 0;">${item.description}</h3>

                <div style="color:#666;">
                    Highest Dispatch
                </div>

                <div style="
                    margin-top:10px;
                    font-size:22px;
                    font-weight:600;
                    color:#16a34a;
                ">
                    ${item.total_dispatch}
                </div>

            </div>
            `;
        });

        box.innerHTML = html;
    });
}

</script>

</body>
</html>