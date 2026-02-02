<?php
// estimate.php

// Connect to database
$conn = new mysqli("localhost", "root", "", "telecom_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get customer ID from URL
$customer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch customer info
$stmt = $conn->prepare("SELECT * FROM applications WHERE id=?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Nepal Telecom Billing Statement</title>
<style>
body {font-family: Arial, sans-serif; font-size:12pt; margin:40px 60px;}
.header {display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:20px;}
.header img {width:120px; height:auto;}
.header-text {display:flex; flex-direction:column; align-items:flex-end; text-align:right; margin-right:40px;}
.header-text h1,p {margin:2px 0;}
.header-text h1 {font-size:18pt;}
.billing {font-weight:bold; margin-top:5px; margin-bottom:5px;}
table {border-collapse: collapse; border:1px solid black; margin-bottom:40px;}
table, th, td {border:1px solid black;}
th, td {padding:6px; text-align:center;}
.table-large {width:75%;}
.table-small {width:40%;}
.remarks {font-size:11pt; margin-top:20px; margin-bottom:20px; padding-left:5px;}
.btn-container {margin-top:30px; text-align:left;}
button {padding:8px 16px; margin-right:10px; font-size:12pt; cursor:pointer;}
@media print {
  @page {size:A4; margin:12mm;}
  body {font-size:11pt; margin:0;}
  .btn-container {display:none;}
  .header img {width:100px;}
  table, th, td {font-size:10pt; padding:4px;}
  .remarks {font-size:10pt;}
  html, body {height:100%; overflow:hidden;}
}
</style>
</head>
<body>

<div id="billing-content">
  <!-- Header -->
  <div class="header">
    <img src="NTC_Logo.jpg" alt="Nepal Telecom Logo">
    <div class="header-text">
      <h1>NEPAL TELECOM</h1>
      <p>(NEPAL DOORSANCHAR COMPANY LTD.)</p>
      <p>VAT No. 300044614</p>
      <p class="billing">Billing Statement</p>
      <p>Date: <?php echo date('Y/m/d'); ?></p>
    </div>
  </div>

  <!-- Non-Recurring Charge Section -->
  <h3><u>Non-Recurring Charge<br>(One Time Charge)</u></h3>
  <p style="margin-top:10px; margin-bottom:15px;">
    Name : &nbsp;&nbsp;&nbsp;&nbsp;<?php echo htmlspecialchars($customer['customer_name']); ?><br><br>
    Address: &nbsp;&nbsp;&nbsp;&nbsp;<?php echo htmlspecialchars($customer['municipality_perm']); ?><br><br>
    Customer ID: &nbsp;&nbsp;&nbsp;&nbsp;<?php echo $customer['id']; ?><br><br>
    Service/Tel No.: &nbsp;&nbsp;&nbsp;&nbsp;<?php echo htmlspecialchars($customer['mobile']); ?>
  </p>

  <!-- Main Non-Recurring Charges Table -->
  <table class="table-large">
    <tr><th>Particular</th><th>Amount</th><th>VAT 13%</th><th>Local</th></tr>
    <tr><td>Advance</td><td>25000.00</td><td>-</td><td>25000.00</td></tr>
    <tr><td>Registration</td><td>500.00</td><td>-</td><td>500.00</td></tr>
    <tr><td>Installation</td><td>6000.00</td><td>-</td><td>6000.00</td></tr>
    <tr><td>Ownership @ 500 per DN</td><td>500.00</td><td>65.00</td><td>565.00</td></tr>
    <tr><td>Optical Fiber</td><td>-</td><td>-</td><td>-</td></tr>
    <tr><td><b>Grand Total</b></td><td colspan="3"><b>32065.00</b></td></tr>
  </table>

  <!-- Remarks -->
  <p class="remarks">Remarks: SIP PBX Type 1, <?php echo $customer['sessions']; ?> session(s) / Existing NTFTTH CPE / OLT Sundhara</p>

  <!-- Small Table -->
  <table class="table-small">
    <tr><th>Description</th><th>Value</th></tr>
    <tr><td>Estimated OFC Length</td><td>0</td></tr>
    <tr><td>NT Free Provided</td><td>0</td></tr>
    <tr><td>Chargeable Fiber length</td><td>0</td></tr>
  </table>

  <!-- Recurring Rental Charge Section -->
  <h3><u>Recurring Rental Charge<br>Monthly Charges</u></h3>
  <?php 
    $sessions = intval($customer['sessions']);
    $rental = 200;
    $tsc = 20;
    $total_per_session = $rental + $tsc;
    $total_sessions = $total_per_session * $sessions;
    $vat_total = round($total_sessions * 0.13);
    $grand_total = $total_sessions + $vat_total;
  ?>
  <table class="table-large">
    <tr><th>Particular</th><th>Amount (Per session)</th><th>Amount (<?php echo $sessions; ?> session)</th><th>Remarks</th></tr>
    <tr><td>Rental Charge</td><td><?php echo $rental; ?></td><td><?php echo $rental * $sessions; ?></td><td></td></tr>
    <tr><td>TSC 10%</td><td><?php echo $tsc; ?></td><td><?php echo $tsc * $sessions; ?></td><td></td></tr>
    <tr><td>Total</td><td><?php echo $total_per_session; ?></td><td><?php echo $total_sessions; ?></td><td></td></tr>
    <tr><td>VAT 13%</td><td><?php echo round($total_per_session * 0.13, 1); ?></td><td><?php echo $vat_total; ?></td><td></td></tr>
    <tr><td><b>Total</b></td><td><b><?php echo round($total_per_session * 1.13, 1); ?></b></td><td><b><?php echo $grand_total; ?></b></td><td></td></tr>
  </table>

  <p class="remarks">PSTN Rates shall be applied for voice calls.</p>
</div>

<!-- Buttons -->
<div class="btn-container">
  <button onclick="window.print()">Print / Download PDF</button>
  <button onclick="sendViaOutlook()">Send via Outlook</button>
  <button onclick="window.location.href='admin.php'">Go Back to Admin Page</button>
</div>

<script>
// Outlook mail button
function sendViaOutlook() {
  const email = "<?php echo $customer['email']; ?>";
  const subject = encodeURIComponent("Your Billing Estimate from Nepal Telecom");
  const body = encodeURIComponent("Dear <?php echo $customer['customer_name']; ?>,\n\nPlease find your billing estimate attached.\n\nDownload your PDF and attach before sending.\n\nThank you,\nNepal Telecom");
  window.location.href = `mailto:${email}?subject=${subject}&body=${body}`;
}
</script>

</body>
</html>
 