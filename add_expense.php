<?php
session_start();
include 'db.php';

// 1. Access Control & School ID/Shift Logic
if (!isset($_SESSION['school_id']) || !isset($_SESSION['shift'])) { 
    header("Location: login.php"); 
    exit(); 
}

$school_id = $_SESSION['school_id'];
$current_shift = $_SESSION['shift'];
$user_role = $_SESSION['role'];

// --- DYNAMIC COLORS ---
if ($school_id == 2) { 
    $primary_color = "#243b55"; 
    $btn_color = "#3498db"; 
} elseif ($school_id == 3) { 
    $primary_color = "#4a0404"; 
    $btn_color = "#800000"; 
} else { 
    $primary_color = "#1e3c72"; 
    $btn_color = "#1e3c72"; 
}

$msg = "";

// Save Logic: Sirf ADMIN aur CLERK hi expense add kar sakte hain
if (isset($_POST['submit_expense'])) {
    if ($user_role == 'admin' || $user_role == 'clerk') {
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $amount = mysqli_real_escape_string($conn, $_POST['amount']);
        $expense_date = $_POST['expense_date'];

        // DATA SEGREGATION
        $insert_query = "INSERT INTO expenses (description, amount, expense_date, school_id, shift) 
                         VALUES ('$description', '$amount', '$expense_date', '$school_id', '$current_shift')";
        
        if (mysqli_query($conn, $insert_query)) {
            $last_expense_id = mysqli_insert_id($conn);

            // --- MINI BANK INTEGRATION (Sirf ye hissa add kiya hai) ---
            // Expense ka matlab hai Bank se paisa nikalna (Withdrawal)
            $bank_sql = "INSERT INTO school_bank_transactions (school_id, shift, type, category, amount, reference_id, description, date) 
                         VALUES ('$school_id', '$current_shift', 'Withdrawal', 'Expense', '$amount', '$last_expense_id', '$description', '$expense_date')";
            mysqli_query($conn, $bank_sql);
            // -------------------------------------------------------

            $msg = "<div class='alert alert-success border-0 shadow-sm'>✅ Expense recorded & Bank Balance Updated!</div>";
        } else {
            $msg = "<div class='alert alert-danger border-0 shadow-sm'>Error: " . mysqli_error($conn) . "</div>";
        }
    } else {
        $msg = "<div class='alert alert-warning border-0 shadow-sm'>⚠️ Teachers are not allowed to add expenses.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Expense - IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f0f2f5; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: 260px; padding: 25px; }
        .card { border-radius: 15px; border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .border-school { border-top: 5px solid <?php echo $primary_color; ?> !important; }
        .text-school { color: <?php echo $primary_color; ?> !important; }
        .btn-expense { background: <?php echo $btn_color; ?>; border: none; border-radius: 10px; padding: 10px 25px; transition: 0.3s; color: white !important; }
        .btn-expense:hover { opacity: 0.9; transform: translateY(-1px); }
        .btn-view { border: 2px solid <?php echo $btn_color; ?>; color: <?php echo $btn_color; ?>; border-radius: 10px; padding: 10px 25px; text-decoration: none; font-weight: 600; text-align: center; transition: 0.3s; }
        .btn-view:hover { background: <?php echo $btn_color; ?>; color: white !important; }
        .sidebar-space { width: 260px; }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="container-fluid mt-4">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card p-4 border-school">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h4 class="fw-bold text-school m-0">
                                <i class="fas fa-minus-circle me-2"></i> Record New Expense
                            </h4>
                            <a href="view_expenses.php" class="btn btn-sm btn-outline-secondary rounded-pill">
                                <i class="fas fa-list me-1"></i> View All
                            </a>
                        </div>
                        <p class="text-muted small mb-4">Adding expense for: <b><?php echo $current_shift; ?> Shift</b></p>
                        
                        <?php echo $msg; ?>

                        <form method="POST">
                            <fieldset <?php echo ($user_role == 'teacher') ? 'disabled' : ''; ?>>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Expense Description</label>
                                    <input type="text" name="description" class="form-control" placeholder="e.g. Electricity Bill, Rent, Chalks" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Amount Spent (Rs.)</label>
                                    <input type="number" name="amount" class="form-control" placeholder="0.00" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Date of Expense</label>
                                    <input type="date" name="expense_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>

                                <div class="row g-2 mt-4">
                                    <?php if($user_role !== 'teacher'): ?>
                                        <div class="col-8 d-grid">
                                            <button type="submit" name="submit_expense" class="btn btn-expense">Save Expense Record</button>
                                        </div>
                                        <div class="col-4 d-grid">
                                            <a href="view_expenses.php" class="btn-view">View List</a>
                                        </div>
                                    <?php else: ?>
                                        <div class="col-12 d-grid">
                                            <div class="alert alert-info py-2 text-center" style="font-size: 0.85rem;">
                                                <i class="fa fa-info-circle me-1"></i> Only Admins or Clerks can record expenses.
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </fieldset>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>