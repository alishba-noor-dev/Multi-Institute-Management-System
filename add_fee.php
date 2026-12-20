<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || !isset($_SESSION['shift'])) {
    header("Location: login.php");
    exit();
}

// --- AJAX: Pending Record Fetching ---
if (isset($_GET['get_pending'])) {
    $name = mysqli_real_escape_string($conn, $_GET['get_pending']);
    $school_id = $_SESSION['school_id'];
    $shift = $_SESSION['shift'];
    
    $p_query = "SELECT id, fee_month, remaining_fee FROM fees 
                WHERE student_name = '$name' 
                AND school_id = '$school_id' 
                AND shift = '$shift' 
                AND remaining_fee > 0 ORDER BY id ASC LIMIT 1";
    
    $p_res = mysqli_query($conn, $p_query);
    $response = ['has_pending' => false, 'month' => '', 'amount' => 0, 'pending_id' => 0, 'all_months' => [], 'total_arrears' => 0];
    
    $all_p = mysqli_query($conn, "SELECT fee_month, remaining_fee FROM fees WHERE student_name = '$name' AND remaining_fee > 0 AND school_id = '$school_id'");
    while($r = mysqli_fetch_assoc($all_p)){
        $response['all_months'][] = $r['fee_month'];
        $response['total_arrears'] += $r['remaining_fee'];
    }

    if($row = mysqli_fetch_assoc($p_res)) {
        $response['has_pending'] = true;
        $response['month'] = $row['fee_month'];
        $response['amount'] = $row['remaining_fee'];
        $response['pending_id'] = $row['id'];
    }
    echo json_encode($response);
    exit;
}

$current_school_id = $_SESSION['school_id'];
$current_shift = $_SESSION['shift'];
$user_role = $_SESSION['role'];
$sidebar_bg = ($current_school_id == 2) ? "#243b55" : (($current_school_id == 3) ? "#4a0404" : "#1e3c72");

$message = "";

// Form Submission Logic
if (isset($_POST['submit_fee'])) {
    $student_name = mysqli_real_escape_string($conn, $_POST['student_name']);
    $paid_amount = mysqli_real_escape_string($conn, $_POST['paid_amount']);
    $remaining_fee = mysqli_real_escape_string($conn, $_POST['remaining_fee']); 
    $month = mysqli_real_escape_string($conn, $_POST['fee_month']);
    $total_fee = mysqli_real_escape_string($conn, $_POST['total_fee']);
    
    // YAHAN FIX HAI: isset check taake error na aye
    $pending_id = isset($_POST['pending_id']) ? mysqli_real_escape_string($conn, $_POST['pending_id']) : 0;
    
    $status = ($remaining_fee <= 0) ? 'Paid' : 'Pending';
    $today = date('Y-m-d');

    if ($pending_id > 0) {
        // Purani pending entry update karo
        $sql = "UPDATE fees SET paid_amount = paid_amount + '$paid_amount', remaining_fee = '$remaining_fee', status = '$status', payment_date = '$today' WHERE id = '$pending_id'";
    } else {
        // Naya mahina insert karo
        $sql = "INSERT INTO fees (student_name, total_fee, paid_amount, remaining_fee, fee_month, status, school_id, shift, payment_date) 
                VALUES ('$student_name', '$total_fee', '$paid_amount', '$remaining_fee', '$month', '$status', '$current_school_id', '$current_shift', '$today')";
    }
    
    if (mysqli_query($conn, $sql)) {
        $message = "<div class='alert alert-success border-0 shadow-sm'>✅ Fee Updated Successfully!</div>";
    }
}

$students_query = mysqli_query($conn, "SELECT name, fee_amount FROM students WHERE school_id = '$current_school_id' AND shift = '$current_shift' ORDER BY name ASC");
$student_fees = [];
while($row = mysqli_fetch_assoc($students_query)) { $student_fees[$row['name']] = $row['fee_amount']; }
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fee Management | IMS Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600&display=swap');
        body { font-family: 'Outfit', sans-serif; background: #f0f2f5; display: flex; margin: 0; }
        .sidebar { height: 100vh; width: 250px; position: fixed; background: <?php echo $sidebar_bg; ?>; color: white; padding-top: 20px; }
        .sidebar a { padding: 12px 25px; text-decoration: none; color: white; display: block; }
        .main-content { margin-left: 250px; width: calc(100% - 250px); padding: 40px; }
        .fee-card { border: none; border-radius: 20px; background: #fff; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .header-blue { background: <?php echo $sidebar_bg; ?>; color: white; padding: 30px; border-radius: 20px 20px 0 0; }
        #pendingInfo { background: #fff9e6; border-left: 5px solid #ffc107; padding: 15px; border-radius: 10px; margin-bottom: 20px; display: none; }
        .pending-lock { background-color: #ffebeb !important; border: 1px solid #ff4d4d !important; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="text-center mb-4"><h4>IMS SYSTEM</h4><hr></div>
    <a href="index.php"><i class="fa fa-house me-2"></i> Dashboard</a>
    <a href="add_fee.php"><i class="fa fa-money-bill me-2"></i> Fee Management</a>
</div>

<div class="main-content">
    <div class="card fee-card">
        <div class="header-blue d-flex justify-content-between align-items-center">
            <h3 class="mb-0">Add Student Fee</h3>
            <a href="fee_history.php" class="btn btn-warning btn-sm fw-bold"><i class="fa fa-history me-1"></i> View History</a>
        </div>

        <div class="card-body p-5">
            <?php echo $message; ?>
            <div id="pendingInfo">
                <h6 class="fw-bold text-danger"><i class="fa fa-warning"></i> CLEAR PENDING FIRST</h6>
                <p class="mb-1"><strong>Unpaid:</strong> <span id="unpaidMonths"></span></p>
                <p class="mb-0"><strong>Arrears:</strong> Rs. <span id="totalArrears"></span></p>
            </div>
            
            <form method="POST">
                <input type="hidden" name="pending_id" id="pending_id" value="0">
                <div class="row g-4">
                    <div class="col-md-12">
                        <label class="form-label fw-bold">Select Student</label>
                        <input list="studentList" name="student_name" id="studentInput" class="form-control" placeholder="Type name..." required oninput="fillFee()">
                        <datalist id="studentList">
                            <?php foreach($student_fees as $name => $fee) { echo "<option value='".htmlspecialchars($name)."'>"; } ?>
                        </datalist>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Total Payable</label>
                        <input type="number" name="total_fee" class="form-control bg-light" id="total" readonly>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Paid Amount</label>
                        <input type="number" name="paid_amount" class="form-control border-primary" id="paid" oninput="calcRemaining()" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Remaining</label>
                        <input type="number" name="remaining_fee" class="form-control" id="remaining" readonly>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">For Month</label>
                        <select name="fee_month" id="monthSelect" class="form-select">
                            <?php 
                            $ms = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
                            foreach($ms as $m) { echo "<option value='$m ".date('Y')."'>$m ".date('Y')."</option>"; }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="text-center mt-5">
                    <button type="submit" name="submit_fee" class="btn btn-primary px-5 py-3 rounded-pill fw-bold">SAVE RECORD</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const studentData = <?php echo json_encode($student_fees); ?>;

async function fillFee() {
    let name = document.getElementById('studentInput').value;
    let totalField = document.getElementById('total');
    let monthDrop = document.getElementById('monthSelect');
    let pendingBox = document.getElementById('pendingInfo');
    let hiddenId = document.getElementById('pending_id');
    
    if (studentData[name] !== undefined) {
        try {
            let res = await fetch(`add_fee.php?get_pending=${encodeURIComponent(name)}`);
            let data = await res.json();
            
            if (data.has_pending) {
                pendingBox.style.display = 'block';
                document.getElementById('unpaidMonths').innerText = data.all_months.join(', ');
                document.getElementById('totalArrears').innerText = data.total_arrears;
                
                totalField.value = data.amount;
                monthDrop.value = data.month;
                hiddenId.value = data.pending_id;
                
                monthDrop.classList.add('pending-lock');
                monthDrop.style.pointerEvents = "none";
            } else {
                pendingBox.style.display = 'none';
                totalField.value = studentData[name];
                hiddenId.value = "0";
                monthDrop.classList.remove('pending-lock');
                monthDrop.style.pointerEvents = "auto";
                monthDrop.value = "<?php echo date('F Y'); ?>";
            }
        } catch (e) { console.log("Error fetching data"); }
    } else {
        totalField.value = "";
        pendingBox.style.display = 'none';
        hiddenId.value = "0";
    }
    calcRemaining();
}

function calcRemaining() {
    let t = parseFloat(document.getElementById('total').value) || 0;
    let p = parseFloat(document.getElementById('paid').value) || 0;
    document.getElementById('remaining').value = (t - p).toFixed(0);
}
</script>
</body>
</html>