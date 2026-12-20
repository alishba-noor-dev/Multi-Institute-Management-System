<?php
session_start();
include 'db.php';

// 1. Session & Access Control
if (!isset($_SESSION['role']) || !isset($_SESSION['school_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$role = strtolower($_SESSION['role']);
$current_school_id = $_SESSION['school_id'];
$current_shift = $_SESSION['shift'] ?? 'Morning'; // Bank entry ke liye shift zaroori hai

// --- EXACT COLOR LOGIC ---
if($current_school_id == 2) { 
    $theme_color = "#32445a"; 
    $btn_color = "#3498db";   
    $icon_bg = "#f0f4f8";
} elseif($current_school_id == 3) { 
    $theme_color = "#4a0404"; 
    $btn_color = "#800000";
    $icon_bg = "#fdf2f2";
} else {
    $theme_color = "#1e3c72"; 
    $btn_color = "#2a5298";
    $icon_bg = "#f0f7ff";
}

if ($role === 'teacher') {
    echo "<script>alert('Access Denied!'); window.location='staff_salary.php';</script>";
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$month = isset($_GET['month']) ? intval($_GET['month']) : date('m');
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

// 2. Data Segregation
$stmt = $conn->prepare("SELECT id, staff_name, designation, salary, school_id FROM staff WHERE id = ? AND school_id = ?");
$stmt->bind_param("ii", $id, $current_school_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die("<div style='text-align:center; margin-top:50px;'><h2>Unauthorized or Record Not Found!</h2><a href='staff_salary.php'>Back</a></div>");
}

$staff_name = $data['staff_name'];

// 3. Payment Check
$check_pay_stmt = $conn->prepare("SELECT * FROM salary_payments WHERE staff_name=? AND month=? AND year=? AND school_id=?");
$check_pay_stmt->bind_param("siii", $staff_name, $month, $year, $current_school_id);
$check_pay_stmt->execute();
$pay_record = $check_pay_stmt->get_result();
$is_paid = $pay_record->num_rows > 0;
$old_paid_data = $pay_record->fetch_assoc();

// 4. Update Logic (Admin & Clerk)
if(isset($_POST['update_salary'])) {
    $new_salary = ($role === 'admin') ? mysqli_real_escape_string($conn, $_POST['salary']) : $data['salary'];
    $status = $_POST['status'];
    $today = date('Y-m-d');

    if($role === 'admin') {
        $upd_staff = $conn->prepare("UPDATE staff SET salary=? WHERE id=? AND school_id=?");
        $upd_staff->bind_param("sii", $new_salary, $id, $current_school_id);
        $upd_staff->execute();
    }

    if($status == "Pending" && $is_paid) {
        // --- MINI BANK: Agar Paid se Pending kiya, to paise Bank mein wapas dalo (Income) ---
        $return_amount = $old_paid_data['paid_amount'];
        $bank_desc = "Salary Reversed: " . $staff_name . " ($month/$year)";
        $bank_sql = "INSERT INTO bank_transactions (school_id, shift, type, amount, description, date) 
                     VALUES ('$current_school_id', '$current_shift', 'Income', '$return_amount', '$bank_desc', '$today')";
        mysqli_query($conn, $bank_sql);

        $del_pay = $conn->prepare("DELETE FROM salary_payments WHERE staff_name=? AND month=? AND year=? AND school_id=?");
        $del_pay->bind_param("siii", $staff_name, $month, $year, $current_school_id);
        $del_pay->execute();

    } else if($status == "Paid" && !$is_paid) {
        // --- MINI BANK: Agar Paid kiya, to Bank se paise minus karo (Expense) ---
        $bank_desc = "Salary Paid: " . $staff_name . " ($month/$year)";
        $bank_sql = "INSERT INTO bank_transactions (school_id, shift, type, amount, description, date) 
                     VALUES ('$current_school_id', '$current_shift', 'Expense', '$new_salary', '$bank_desc', '$today')";
        mysqli_query($conn, $bank_sql);

        $ins_pay = $conn->prepare("INSERT INTO salary_payments (staff_name, month, year, paid_amount, status, payment_date, school_id) VALUES (?, ?, ?, ?, 'Paid', ?, ?)");
        $ins_pay->bind_param("siiisi", $staff_name, $month, $year, $new_salary, $today, $current_school_id);
        $ins_pay->execute();
    }
    echo "<script>alert('Record Updated & Bank Adjusted!'); window.location='staff_salary.php?month=$month&year=$year';</script>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Salary | IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap');
        body { background: #f4f7f6; font-family: 'Poppins', sans-serif; display: flex; margin: 0; }
        .sidebar { width: 240px; position: fixed; height: 100vh; background: <?php echo $theme_color; ?> !important; }
        .main-content { margin-left: 240px; padding: 40px; width: calc(100% - 240px); display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .salary-card { background: white; border-radius: 20px; padding: 40px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); width: 100%; max-width: 480px; position: relative; border: 1px solid #eee; }
        .salary-card::after { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 5px; background: <?php echo $theme_color; ?>; border-radius: 20px 20px 0 0; }
        .profile-icon { background: <?php echo $icon_bg; ?>; color: <?php echo $theme_color; ?>; width: 80px; height: 80px; display: flex; align-items: center; justify-content: center; border-radius: 50%; font-size: 2rem; margin: 0 auto 20px; }
        .status-box { background: #fcfcfc; border-radius: 12px; padding: 15px; border: 1px solid #f1f1f1; margin-bottom: 25px; }
        .btn-save { background: <?php echo $btn_color; ?> !important; color: white !important; border: none; padding: 12px; border-radius: 10px; font-weight: 600; width: 100%; transition: 0.3s; }
        .form-control, .form-select { border-radius: 10px; padding: 10px; border: 1px solid #ddd; }
        .cancel-link { display: block; text-align: center; margin-top: 15px; color: #888; text-decoration: none; font-size: 0.85rem; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="salary-card">
        <div class="text-center">
            <div class="profile-icon"><i class="fa fa-wallet"></i></div>
            <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($data['staff_name']); ?></h4>
            <p class="text-muted small mb-4"><?php echo htmlspecialchars($data['designation']); ?></p>
        </div>

        <div class="status-box text-center">
            <small class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Payment Status</small>
            <h4 class="mb-0 fw-bold" style="color: <?php echo $is_paid ? '#2ecc71' : '#e74c3c'; ?>;">
                <?php echo $is_paid ? 'PAID' : 'PENDING'; ?>
            </h4>
        </div>
        
        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-bold">Salary Amount</label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted border-end-0">Rs.</span>
                    <input type="number" name="salary" class="form-control" value="<?php echo $data['salary']; ?>" <?php echo ($role !== 'admin') ? 'readonly' : 'required'; ?>>
                </div>
                <?php if($role === 'clerk'): ?><small class="text-muted" style="font-size: 10px;">*Only Admin can change salary amount</small><?php endif; ?>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-bold">Payment Action</label>
                <select name="status" class="form-select">
                    <option value="Paid" <?php echo $is_paid ? 'selected' : ''; ?>>Mark as Paid</option>
                    <option value="Pending" <?php echo !$is_paid ? 'selected' : ''; ?>>Keep as Pending</option>
                </select>
            </div>
            
            <button type="submit" name="update_salary" class="btn btn-save shadow-sm">
                Update Record
            </button>
            
            <a href="staff_salary.php?month=<?php echo $month; ?>&year=<?php echo $year; ?>" class="cancel-link">Back to Salary Panel</a>
        </form>
    </div>
</div>

</body>
</html>