<?php
include "db.php";

if($_SERVER["REQUEST_METHOD"] == "POST"){

    $edit_id = $_POST['edit_id'] ?? '';

    $editCustomerId = $_POST['edit_customer_id'] ?? '';
    $editCustomerType = $_POST['edit_customer_type'] ?? '';

    $description = $_POST['description'] ?? '';
    $part_no = $_POST['part_no'] ?? '';
    $customer = trim($_POST['customer'] ?? '');
    $newCustomer = trim($_POST['new_customer'] ?? '');

    // ✅ NEW CUSTOMER SAVE
$finalCustomer = "";

// 🔥 1. Decide customer
if(!empty($newCustomer)){
    $finalCustomer = $newCustomer;
}else if(!empty($customer)){
    $finalCustomer = $customer;
}

// 🔥 2. Insert into customers table (avoid duplicate)
if(!empty($finalCustomer)){

    // check already exists
    $check = $conn->prepare("SELECT id FROM customers WHERE customer=?");
    $check->bind_param("s", $finalCustomer);
    $check->execute();
    $result = $check->get_result();

    if($result->num_rows == 0){
        // insert only if not exists
        $stmt = $conn->prepare("INSERT INTO customers (customer) VALUES (?)");
        $stmt->bind_param("s", $finalCustomer);
        $stmt->execute();
    }
}

// 🔥 CUSTOMER UPDATE
if(!empty($editCustomerId)){

    $finalName = !empty($newCustomer) ? $newCustomer : $customer;

    $stmt = $conn->prepare("UPDATE customers SET customer=? WHERE id=?");

    if(!$stmt){
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("si", $finalName, $editCustomerId);
    $stmt->execute();

    header("Location: production_report.php?success=1");
    exit();
}
    

    // 🔥 2. PRODUCT UPDATE / INSERT
    if(!empty($description) || !empty($part_no)){

        // validation
        if(empty($description) || empty($part_no)){
            die("Description & Part No both required");
        }

        if(!empty($edit_id)){
            // UPDATE
            $stmt = $conn->prepare("
                UPDATE production_reports 
                SET description=?, part_no=? 
                WHERE id=?
            ");
            $stmt->bind_param("ssi", $description, $part_no, $edit_id);
            $stmt->execute();
        }else{
            // INSERT
            $stmt = $conn->prepare("
                INSERT INTO production_reports (description, part_no)
                VALUES (?,?)
            ");
            $stmt->bind_param("ss", $description, $part_no);
            $stmt->execute();
        }

        header("Location: production_report.php?success=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Production Report</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
body{
    font-family:Poppins;
background-color:  #eef1f5;
margin:0;
}

.header{
    display:flex;
    align-items:center;
    background:white;
    padding:15px 40px;
    border-bottom:1px solid #e5e5e5;
}

.header-left{
    display:flex;
    align-items:center;
    gap:10px;
    font-weight:600;
}

.header-icon{
    width:32px;height:32px;background:black;border-radius:8px;
    display:flex;align-items:center;justify-content:center;color:white;
}

.page-title{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    padding:20px 40px;
    flex-wrap:wrap;
        margin-right:160px;

}

/* LEFT SIDE TEXT BLOCK */
.title-block{
    display:flex;
    flex-direction:column;
    gap:6px;
    margin-right: 10px;
}

/* BIG TITLE */
.main-title{
    font-size:28px;
    font-weight:600;
    margin:0;
    color:#111;
    
}

/* SUB TITLE */
.sub-title{
    font-size:14px;
    color:#000;
    margin:0;
}

/* RIGHT BUTTON */
.info-btn{
    background: #0e0d0d;;
    color:white;
    border:none;
    padding:15px 36px;   /* 🔥 bigger button */
    border-radius:12px;
    cursor:pointer;
    font-weight:900;
    font-size:14px;
    transition:0.2s;
    margin-right:60px;
    margin-top: 5px; 
    box-shadow: #333334;
    


}

.info-btn:hover{
    transform:translateY(-2px);
    background: #111;
}

.container{
    width:75%;
    margin:30px auto;

    background:#ffffff;
    padding:30px;
    border-radius:18px;

    border:2px solid #000;   /* 🔥 BLACK LINE */
    margin-top: 1%; 
    box-shadow:0 10px 35px rgba(0,0,0,0.05);
}


.container{width:75%;
margin:20px auto;
margin-top: 0px;
}

.card{
    background:white;
    padding:40px;
    border-radius:14px;
    box-shadow:0 5px 25px rgba(0,0,0,0.08);
    border:2px solid #4f76b5;   /* 🔥 BLACK LINE */
}
.row{
    display:flex;
    gap:20px;
}

.col{
    flex:1;
}

.vertical{
    display:flex;
    flex-direction:column;
    gap:20px;
}

.grid{
    display:grid;
    grid-template-columns:repeat(2,1fr);gap:25px 40px;
}
.full{
    grid-column:span 2;
}

.label{display:flex;align-items:center;gap:8px;font-size:14px;margin-bottom:6px;font-weight:500;}

input{
    width:100%;
    padding:12px;
    border-radius:10px;
    border:1px solid #ddd;
    outline:none;
    box-shadow:none;
}

.center{display:flex;justify-content:center;}

button{
    margin-top:25px;background:black;color:white;border:none;
    padding:12px 40px;border-radius:10px;cursor:pointer;
}

.suggestions{
    position:absolute;
    width:100%;
    background:white;
    border:1px solid #ddd;
    border-radius:8px;
    margin-top:5px;
    z-index:100;
}

.suggestions div{
    padding:10px;
    cursor:pointer;
}

.suggestions div:hover{
    background:#f1f1f1;
}

.add-btn{
    display:block;
    margin-top:6px;
    background:black;
    color:white;
    padding:6px 10px;
    border:none;
    border-radius:6px;
    cursor:pointer;
}

/* ✅ NEW: tags */
.tag{
    background:black;
    color:white;
    padding:5px 10px;
    border-radius:20px;
    font-size:12px;
    display:inline-flex;
    align-items:center;
    gap:6px;
    margin:4px;
}
.tag span{
    cursor:pointer;
}

/* modal */
.modal{
    display:none;
    position:fixed;
    top:0;left:0;
    width:100%;height:100%;
    background:rgba(0,0,0,0.5);
    justify-content:center;
    align-items:center;
    z-index:1000;
}

.modal-content{
    background:white;
    padding:25px;
    border-radius:10px;
    width:300px;
    text-align:center;
}

/* success popup */
.success-box{
    position:fixed;
    top:50%;
    left:50%;
    transform:translate(-50%,-50%);
    background:#e9eef6;
    border:2px solid #9db7df;
    padding:25px 40px;
    border-radius:15px;
    display:none;
    align-items:center;
    gap:15px;
    z-index:2000;
}

.entity-card{
    background:#fff;
    border-radius:10px;
    width:75%; 
    padding:10px;
    margin:20px auto; 
    border:2px solid #ebe9ea;   /* 🔥 BLACK LINE */
}

.entity-content{
    display:none;
    margin-top:0 !important;
}

.entity-btn{
    width:50%;
    padding:10px;
    background:#4f76b5;
    color:white;
    border:none;
    border-radius:12px;
    font-size:15px;
    cursor:pointer;
    text-align:center;
    font-weight:100;
    
}
#entityResult{
    margin-top:0px;
    width:100%;
}

#entityResult table{
    width:100%;
    text-align:center;
}
.entity-actions{
    display:flex;
    justify-content:center;   /* 🔥 center ge barutte */
    align-items:center;
    gap:20px;
    margin-top:20px;
}

.entity-btn{
    width:180px;
    padding:12px;
    background:#000;
    color:white;
    border:none;
    border-radius:12px;
    font-size:14px;
    cursor:pointer;
    text-align:center;
    transition:0.2s;
}

.entity-btn:hover{
    transform:translateY(-2px);
}

/* NEW TABLE UI */
.new-table{
    margin-top:10px; /* 🔥 reduce space */
}

/* HEADER */
.new-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:3px; /* 🔥 less gap */
}

/* LEFT SIDE */
.left-head{
    display:flex;
    align-items:center;
    gap:8px;
    font-weight:600;
}

/* 🔥 DOT + 3 LINES ICON */
.menu-icon{
    display:flex;
    flex-direction:column;
    gap:2px;
    justify-content:center;
    margin-top:-2px; /* 🔥 move up */
}

/* DOT */
.menu-icon::before{
    content:"";
    width:6px;
    height:6px;
    background:orange;
    border-radius:50%;
}

/* MAIN LINE */
.menu-icon span{
    width:16px;
    height:2px;
    background:orange;
    position:relative;
}

/* TOP + BOTTOM LINE */
.menu-icon span::before,
.menu-icon span::after{
    content:"";
    position:absolute;
    left:0;
    width:16px;
    height:2px;
    background:orange;
}

.menu-icon span::before{ top:-5px; }
.menu-icon span::after{ top:5px; }

/* RIGHT SIDE */
.right-head{
    font-size:13px;
    color:#666;
}

/* COLUMN HEADER */
.new-head-row{
    display:grid;
    grid-template-columns:60px 1fr 150px 120px;
    background:#f1f1f1;
    padding:10px;
    border-radius:8px;
    font-weight:600;
    margin-top:2px; /* 🔥 fix spacing */
}

/* ROW */
.new-row{
    display:grid;
    grid-template-columns:60px 1fr 150px 120px;
    padding:3px 3px;          /* 🔥 reduce height */
    border-bottom:1px solid #eee;
    align-items:center;
    line-height:0;           /* 🔥 compact text */
}
/* 🔥 HOVER EFFECT */
.new-row:hover{
    background:#f9f9f9;
    transition:0.2s;
}
.new-header{
    margin-top:0 !important;
    margin-bottom:3px !important;
    padding:0 !important;
}

.new-table{
    margin-top:0 !important;
}
.search-wrapper{
    position:relative;
    width:100%;
    margin:10px 0;
}

.search-wrapper i{
    position:absolute;
    left:12px;
    top:50%;
    transform:translateY(-50%);
    color:#777;
    font-size:14px;
    pointer-events:none; /* 🔥 important */
}

.search-wrapper input{
    width:80%;
    padding:10px 12px 10px 38px; /* 🔥 space for icon */
    border-radius:8px;
    border:1px solid #ccc;
    outline:none;
    transition:0.2s;
}

.search-wrapper input:focus{
    border-color:#4f76b5;
    box-shadow:0 0 0 2px rgba(79,118,181,0.1);
}
</style>
</head>

<body>

<div class="header">
    <div class="header-left">
        <div class="header-icon">📊</div>
        Production Report
    </div>
</div>

<div class="page-title">

    <div class="title-block">
        <div class="main-title">Order Specification</div>
        <div class="sub-title">Enter your Product-Part No-& Customer Details</div>
    </div>

    <button type="button" class="info-btn" onclick="goToInfo()">
        <i class="fa-solid fa-circle-info"></i>
        
     Info
    </button>

</div>

<div class="container">

<form method="POST" onsubmit="return validateCustomer()">

<div class="main-card">

    <div class="row">

        <!-- LEFT -->
        <div class="col">
            <div class="card">
                <div class="main-title" style="margin-bottom:20px;">Product Details</div>

                <div class="vertical">
                    <div>
                        <div class="label">Description <i class="fa-regular fa-file-lines"></i> </div>
                        
                        <input type="text" name="description" placeholder="Enter description name">
                    </div>

                    <div>
                        <div class="label">Part No <i class="fa-solid fa-barcode"></i></div>
                        <input type="text" name="part_no"placeholder="Enter Part no">
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT -->
        <div class="col">
            <div class="card">
                <div class="main-title" style="margin-bottom:20px;">Customer Selection</div>

                <div class="vertical">

                    <div style="position:relative;">
                        <div class="label">Customer <i class="fa-regular fa-user"></i></div>

                        <div id="selectedCustomers"></div>

                        <input type="text" id="customer" placeholder="Select customer..." autocomplete="off">
                        <div id="suggestions" class="suggestions"></div>
                    </div>

                    <div style="position:relative;">
                        <div class="label">New Customer <i class="fa-regular fa-user"></i><i class="fa-regular fa-user"></i></div>

                        <input type="text" id="newCustomerInput" name="new_customer" placeholder="Enter new customer">
                        <div id="newCustomerSuggestions" class="suggestions"></div>
                    </div>

                    <input type="hidden" name="customer" id="customerHidden">

                </div>
            </div>
        </div>

    </div>

    <!-- Submit inside same container -->
    <div class="center">
        <button type="submit">Submit</button>
    </div>

</div>
</form>

</div>

<div class="entity-container" id="entitySection"></div>

    <div class="entity-card">
        

    <div style="display:flex; justify-content:center; gap:20px; margin-top:0;"></div>
    <div class="entity-actions">

    <div class="entity-btn" onclick="toggleEntity()">
         Entity Details
    </div>

    <div class="entity-btn" onclick="loadCustomers()">
        Customer
    </div>
    <!-- 🔥 ADD THIS SEARCH BOX -->
<div class="search-wrapper">
    
    <i class="fa-solid fa-magnifying-glass"></i>
    <input 
        type="text" 
        id="searchBox" 
        placeholder="Search Description or Part No..."
        onkeyup="searchProducts(this.value)"
    >
</div>
    

</div>
        <div id="entityContent" class="entity-content">
            
            <div id="entityResult"></div>
        </div>

    </div>

</div>



<!-- MODAL -->
<div class="modal" id="modal">
    <div class="modal-content">
        <h3>Add Customer</h3>
        <input type="text" id="newCustomer">
        <br><br>
        <button type="button" onclick="addCustomerFromModal()">Add</button>
    </div>
</div>

<!-- SUCCESS -->
<div class="success-box" id="successBox">
    ✔ Saved Successfully
</div>

<script>
const input = document.getElementById("customer");
const box = document.getElementById("suggestions");

const selectedBox = document.getElementById("selectedCustomers");
const hiddenInput = document.getElementById("customerHidden");

let selectedCustomer = "";

function addCustomerFromModal(){
    let name = document.getElementById("newCustomer").value.trim();

    if(name === ""){
        alert("Enter customer name");
        return;
    }

    fetch("add_customer.php",{
        method:"POST",
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:"name=" + encodeURIComponent(name)
    })
    .then(res => res.text())
    .then(()=>{
        document.getElementById("modal").style.display="none";
        addCustomer(name);
    });
}

function removeCustomer(){
    selectedCustomer = "";
    selectedBox.innerHTML = "";
    document.getElementById("customerHidden").value = "";

    input.disabled = false; // ✅ allow again
}

function loadSuggestions(value){
    fetch("fetch_customers.php?search="+value)
    .then(res => res.json())
    .then(data => {

        box.innerHTML = "";

        if(data.length === 0){
            box.innerHTML = `
                <div>
                    Customer not found
                    <button class="add-btn" onclick="openModal('${value}')">+ Add</button>
                </div>
            `;
        }else{
            data.forEach(name=>{
                let div = document.createElement("div");
                div.innerText = name;

                div.onclick = ()=>{

    //  already selected → block
    if(selectedCustomer !== ""){
        alert("Only one customer allowed");
        return;
    }

    addCustomer(name);
}

                box.appendChild(div);
            });
        }
    });
}

input.addEventListener("keyup", function(){

    if(selectedCustomer !== ""){
        return;
    }

    let value = this.value.trim();

    if(value === ""){
        box.innerHTML = "";
        return;
    }

    loadSuggestions(value); // ✅ VERY IMPORTANT
});
function openModal(name=""){
    document.getElementById("modal").style.display="flex";
    document.getElementById("newCustomer").value = name;
    box.innerHTML = "";
}

function saveCustomer(){
    let name = document.getElementById("newCustomer").value.trim();
    if(name === "") return;

    fetch("add_customer.php",{
        method:"POST",
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:"name=" + encodeURIComponent(name) + "&type=new"
    })
    .then(res => res.text())
    .then(()=>{
        document.getElementById("modal").style.display="none";
        addCustomer(name);
    });
}
function validateCustomer(){

    let desc = document.querySelector('[name="description"]').value.trim();
    let part = document.querySelector('[name="part_no"]').value.trim();

    let editProductId = document.getElementById("editId");
    let editCustomerId = document.getElementById("editCustomerId");

    // 🔥 EDIT MODE → allow directly
    if((editProductId && editProductId.value !== "") || 
       (editCustomerId && editCustomerId.value !== "")){
        return true;
    }

    // 🔥 CONDITION 1: only one filled
    if(desc !== "" && part === ""){
        alert("Part No compulsory if Description entered");
        return false;
    }

    if(part !== "" && desc === ""){
        alert("Description compulsory if Part No entered");
        return false;
    }

    // 🔥 CUSTOMER → no restriction
    return true;
}
<?php if(isset($_GET['success'])): ?>

document.getElementById("successBox").style.display="flex";

document.querySelector('[name="description"]').value = "";
document.querySelector('[name="part_no"]').value = "";
document.getElementById("newCustomerInput").value = "";
removeCustomer();

// ✅ remove ?success=1
window.history.replaceState({}, document.title, window.location.pathname);

setTimeout(()=>{
    document.getElementById("successBox").style.display="none";
},2000);

<?php endif; ?>
const newInput = document.getElementById("newCustomerInput");
const newBox = document.getElementById("newCustomerSuggestions");

newInput.addEventListener("keyup", function(){

    if(selectedCustomer !== "" && this.value.trim() !== ""){
    removeCustomer();
}
    let value = this.value.trim();

    if(value === ""){
        newBox.innerHTML = "";
        return;
    }
    fetch("fetch_customers.php?search="+value)
    .then(res => res.json())
    .then(data => {
    console.log(data); 

        newBox.innerHTML = "";

        if(data.length === 0){
            newBox.innerHTML = `
                <div>
                    No customer found 
                    <button class="add-btn" onclick="addNewCustomerInline('${value}')">+ Add</button>
                </div>
            `;
        }else{
            data.forEach(name => {
                let div = document.createElement("div");
                div.innerText = name;

                div.onclick = () => {
                    newInput.value = name;
                    newBox.innerHTML = "";
                }

                newBox.appendChild(div);
            });
        }
    });
});
function addNewCustomerInline(name){

    fetch("add_customer.php",{
        method:"POST",
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:"name=" + encodeURIComponent(name) + "&type=new"
    })
    .then(res => res.text())
    .then(()=>{
        newInput.value = name;
        newBox.innerHTML = "";

        document.getElementById("customerHidden").value = "";

        input.disabled = false; // ✅ FIX
    });
}

function loadProducts(){

    fetch("fetch_products.php")
    .then(res => res.json())
    .then(data => {

        let totalParts = data.length;
let html = `
<div class="new-table">

    <div class="new-header">
        <div class="left-head">
            <div class="menu-icon"><span></span></div>
            <span>Entity Details</span>
        </div>

        <div class="right-head">
            Total Parts: <b>${totalParts}</b>
        </div>
    </div>

    <div class="new-head-row">
        <div>SL</div>
        <div>Description</div>
        <div>Part No</div>
        <div>Action</div>
    </div>
`;
        data.forEach((row,index) => {
            html += `
            <div class="new-row">
                <div>${index+1}</div>
                <div>${row.description}</div>
                <div>${row.part_no}</div>
                <div>
                    <button onclick="editProduct(${row.id}, '${row.description}', '${row.part_no}')">Edit</button>
                </div>
            </div>`;
        });

        html += `</div>`;

        document.getElementById("entityResult").innerHTML = html;
    });
}

function searchProducts(query){

    fetch("fetch_products.php?search=" + encodeURIComponent(query))
    .then(res => res.json())
    .then(data => {

        let html = `
        <div class="new-table">

            <div class="new-head-row">
                <div>SL</div>
                <div>Description</div>
                <div>Part No</div>
                <div>Action</div>
            </div>
        `;

        if(data.length === 0){
            html += `<div style="padding:10px;">No results found</div>`;
        }

        data.forEach((row,index) => {
            html += `
            <div class="new-row">
                <div>${index+1}</div>
                <div>${row.description}</div>
                <div>${row.part_no}</div>
                <div>
                    <button onclick="editProduct(${row.id}, '${row.description}', '${row.part_no}')">Edit</button>
                </div>
            </div>`;
        });

        html += `</div>`;

        document.getElementById("entityResult").innerHTML = html;
    });
}
function toggleEntity(){
    let box = document.getElementById("entityContent");

    let isHidden = window.getComputedStyle(box).display === "none";

    if(isHidden){
        box.style.display = "block";
        loadProducts();
    }else{
        box.style.display = "none";
    }
}

function editCustomer(id, name){

    window.scrollTo({ top: 0, behavior: 'smooth' });

    let idInput = document.getElementById("editCustomerId");

    if(!idInput){
        idInput = document.createElement("input");
        idInput.type = "hidden";
        idInput.name = "edit_customer_id";
        idInput.id = "editCustomerId";
        document.querySelector("form").appendChild(idInput);
    }

    idInput.value = id;

    // fill in input
    document.getElementById("newCustomerInput").value = name;
    removeCustomer();
}
function loadCustomers(){

    fetch("fetch_all_customers.php")
    .then(res => res.json())
    .then(data => {

        let totalCustomers = data.length;

        let html = `
<div class="new-table">

    <div class="new-header">
        <div class="left-head">
            <div class="menu-icon"><span></span></div>
            <span>Customer Details</span>
        </div>

        <div class="right-head">
            Total Customers: <b>${totalCustomers}</b>
        </div>
    </div>

    <div class="new-head-row">
        <div>SL</div>
        <div>Name</div>

        <div>Action</div>
    </div>
`;

        data.forEach((row,index) => {
            html += `
            <div class="new-row">
                <div>${index+1}</div>
                <div>${row.name}</div>
                
                <div>
                    <button onclick="editCustomer(${row.id}, '${row.name}')">Edit</button>
                </div>
            </div>`;
        });

        html += `</div>`;

        document.getElementById("entityContent").style.display = "block";
        document.getElementById("entityResult").innerHTML = html;
    });
}

function goToInfo(){
    document.getElementById("entitySection").scrollIntoView({
        behavior: "smooth"
    });
}

function editCustomer(id, name, type){

    // scroll top
    window.scrollTo({ top: 0, behavior: 'smooth' });

    // create hidden inputs if not exists
    let idInput = document.getElementById("editCustomerId");
    let typeInput = document.getElementById("editCustomerType");

    if(!idInput){
        idInput = document.createElement("input");
        idInput.type = "hidden";
        idInput.name = "edit_customer_id";
        idInput.id = "editCustomerId";
        document.querySelector("form").appendChild(idInput);
    }

    if(!typeInput){
        typeInput = document.createElement("input");
        typeInput.type = "hidden";
        typeInput.name = "edit_customer_type";
        document.querySelector("form").appendChild(typeInput);
    }

    idInput.value = id;

    // fill values based on type
    if(type === "existing"){
        addCustomer(name, true); // edit mode // already function ide 👍
    }else{
        document.getElementById("newCustomerInput").value = name;
        removeCustomer(); // clear existing selection
    }
}
</script>

</body>
</html>