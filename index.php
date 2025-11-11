<?php include('db.php'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Restaurant Billing System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
  background: linear-gradient(120deg, #fff7e6, #ffe6cc);
  font-family: 'Poppins', sans-serif;
}
.header {
  background-color: #ff6600;
  color: white;
  padding: 20px;
  border-radius: 12px;
  text-align: center;
  box-shadow: 0 4px 10px rgba(0,0,0,0.2);
}
.menu-item {
  border-radius: 15px;
  overflow: hidden;
  background: #fff;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  transition: transform 0.2s;
}
.menu-item:hover { transform: scale(1.05); }
.menu-item img { width: 100%; height: 150px; object-fit: cover; }
.order-box, .bill-box {
  background: #fff;
  padding: 20px;
  border-radius: 15px;
  box-shadow: 0 0 12px rgba(0,0,0,0.1);
}
.btn-custom {
  border-radius: 25px;
  padding: 8px 20px;
}
.category-btn {
  border-radius: 20px;
}
.bill-box {
  display: none;
  margin-top: 25px;
}
input[type="text"], select {
  border-radius: 20px;
  border: 1px solid #ccc;
  padding: 8px 15px;
}
</style>
</head>

<body>
<div class="container-fluid mt-3">

  <!-- Header -->
  <div class="header mb-4">
    <h2>🍴 Restaurant Billing System</h2>
    <p class="m-0">Select Table • Add Orders • Generate Bills</p>
  </div>

  <!-- Customer Info + Table Counter -->
  <div class="row justify-content-center mb-4">
    <div class="col-md-4 text-center">
      <input type="text" id="customer-name" placeholder="Enter Customer Name" class="form-control text-center shadow-sm mb-2">
    </div>
    <div class="col-md-3 text-center">
      <select id="table-number" class="form-select text-center shadow-sm">
        <option value="">Select Table</option>
        <option>Table 1</option>
        <option>Table 2</option>
        <option>Table 3</option>
        <option>Table 4</option>
        <option>Table 5</option>
        <option>Takeaway</option>
      </select>
    </div>
  </div>

  <!-- Category Buttons -->
  <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
    <?php
      $categories = $conn->query("SELECT DISTINCT category FROM menu_items");
      while ($cat = $categories->fetch_assoc()) {
        echo '<button class="btn btn-outline-dark category-btn btn-sm" data-category="'.$cat['category'].'">'.$cat['category'].'</button>';
      }
    ?>
    <button class="btn btn-dark category-btn btn-sm" data-category="all">All</button>
  </div>

  <!-- Menu Grid -->
  <div class="row" id="menu-container">
    <?php
    $result = $conn->query("SELECT * FROM menu_items");
    while ($row = $result->fetch_assoc()) {
        echo '
        <div class="col-md-3 mb-4 menu-item" data-category="'.$row['category'].'">
          <div class="card">
            <img src="'.$row['image'].'" class="card-img-top" alt="'.$row['name'].'">
            <div class="card-body text-center">
              <h5 class="fw-bold">'.$row['name'].'</h5>
              <p class="text-muted">₹ '.$row['price'].'</p>
              <button class="btn btn-success btn-sm add-to-cart btn-custom" 
                      data-name="'.$row['name'].'" 
                      data-price="'.$row['price'].'">Add</button>
            </div>
          </div>
        </div>';
    }
    ?>
  </div>

  <!-- Order Section -->
  <div class="order-box mt-5">
    <h4>🧾 Current Order</h4>
    <table class="table table-bordered text-center align-middle" id="cart-table">
      <thead class="table-warning">
        <tr><th>Dish</th><th>Qty</th><th>Price</th><th>Total</th><th></th></tr>
      </thead>
      <tbody></tbody>
    </table>

    <div class="text-end">
      <h5>Subtotal: ₹ <span id="subtotal">0</span></h5>
      <h6>GST (5%): ₹ <span id="gst">0</span></h6>
      <h4 class="fw-bold text-success">Grand Total: ₹ <span id="grand-total">0</span></h4>
      <button class="btn btn-primary btn-custom mt-2" onclick="generateBill()">Generate Bill</button>
    </div>
  </div>

  <!-- Bill Section -->
  <div class="bill-box" id="bill-box">
    <div id="bill-content">
      <h4 class="text-center fw-bold mb-2">🧾 Restaurant Bill</h4>
      <hr>
      <p><strong>Customer:</strong> <span id="bill-customer"></span></p>
      <p><strong>Table:</strong> <span id="bill-table"></span></p>
      <p><strong>Date:</strong> <span id="bill-date"></span></p>
      <table class="table table-sm">
        <thead><tr><th>Dish</th><th>Qty</th><th>Rate</th><th>Total</th></tr></thead>
        <tbody id="bill-items"></tbody>
      </table>
      <hr>
      <h6>Subtotal: ₹ <span id="bill-subtotal"></span></h6>
      <h6>GST (5%): ₹ <span id="bill-gst"></span></h6>
      <h4 class="fw-bold text-success">Grand Total: ₹ <span id="bill-grand"></span></h4>
      <p class="text-center mt-3 text-muted">Thank you for dining with us! 😊</p>
    </div>

    <div class="text-center mt-3">
      <button class="btn btn-success btn-custom" onclick="printBill()">🖨️ Print Bill</button>
    </div>
  </div>

</div>

<script>
let cart = [];

document.querySelectorAll('.add-to-cart').forEach(btn => {
  btn.addEventListener('click', () => {
    let name = btn.dataset.name;
    let price = parseFloat(btn.dataset.price);
    let item = cart.find(i => i.name === name);
    if (item) { item.qty++; } 
    else { cart.push({name, price, qty: 1}); }
    renderCart();
  });
});

function renderCart() {
  let tbody = document.querySelector('#cart-table tbody');
  tbody.innerHTML = '';
  let subtotal = 0;
  cart.forEach((i, index) => {
    let total = i.price * i.qty;
    subtotal += total;
    tbody.innerHTML += `<tr>
      <td>${i.name}</td>
      <td>${i.qty}</td>
      <td>₹${i.price}</td>
      <td>₹${total}</td>
      <td><button class="btn btn-danger btn-sm" onclick="removeItem(${index})">x</button></td>
    </tr>`;
  });
  let gst = subtotal * 0.05;
  let grand = subtotal + gst;
  document.getElementById('subtotal').innerText = subtotal.toFixed(2);
  document.getElementById('gst').innerText = gst.toFixed(2);
  document.getElementById('grand-total').innerText = grand.toFixed(2);
}

function removeItem(index) {
  cart.splice(index, 1);
  renderCart();
}

function generateBill() {
  if (cart.length === 0) { alert("No items in cart!"); return; }

  let name = document.getElementById('customer-name').value.trim();
  let table = document.getElementById('table-number').value;
  if (name === "") { alert("Please enter customer name!"); return; }
  if (table === "") { alert("Please select table number!"); return; }

  let billBox = document.getElementById('bill-box');
  let tbody = document.getElementById('bill-items');
  tbody.innerHTML = '';
  let subtotal = 0;

  cart.forEach(i => {
    let total = i.price * i.qty;
    subtotal += total;
    tbody.innerHTML += `<tr><td>${i.name}</td><td>${i.qty}</td><td>₹${i.price}</td><td>₹${total}</td></tr>`;
  });

  let gst = subtotal * 0.05;
  let grand = subtotal + gst;

  document.getElementById('bill-customer').innerText = name;
  document.getElementById('bill-table').innerText = table;
  document.getElementById('bill-date').innerText = new Date().toLocaleString();
  document.getElementById('bill-subtotal').innerText = subtotal.toFixed(2);
  document.getElementById('bill-gst').innerText = gst.toFixed(2);
  document.getElementById('bill-grand').innerText = grand.toFixed(2);

  billBox.style.display = 'block';
}

function printBill() {
  let billContent = document.getElementById('bill-content').innerHTML;
  let printWin = window.open('', '', 'width=800,height=600');
  printWin.document.write('<html><head><title>Bill</title>');
  printWin.document.write('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">');
  printWin.document.write('</head><body>');
  printWin.document.write(billContent);
  printWin.document.write('</body></html>');
  printWin.document.close();
  printWin.print();
}

// Category filtering
document.querySelectorAll('.category-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    let category = btn.dataset.category;
    document.querySelectorAll('.menu-item').forEach(item => {
      item.style.display = (category === 'all' || item.dataset.category === category) ? 'block' : 'none';
    });
  });
});
</script>
</body>
</html>
