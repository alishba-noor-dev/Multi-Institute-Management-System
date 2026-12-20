<?php
error_reporting(E_ALL);
session_start();
include 'db.php';

// Session & Role Check
if (!isset($_SESSION['school_id']) || !isset($_SESSION['role']) || !isset($_SESSION['shift'])) { 
    header("Location: login.php"); 
    exit(); 
}

$school_id = $_SESSION['school_id'];
$current_shift = $_SESSION['shift'];

// --- Theme Logic (Same as Dashboard) ---
if($school_id == 2) {
    $theme_color = "#32445a"; 
    $accent_gradient = "linear-gradient(135deg, #32445a 0%, #4b6382 100%)";
} elseif($school_id == 3) {
    $theme_color = "#4a0404"; 
    $accent_gradient = "linear-gradient(135deg, #4a0404 0%, #800000 100%)";
} else {
    $theme_color = "#1e3c72"; 
    $accent_gradient = "linear-gradient(135deg, #1e3c72 0%, #2a5298 100%)";
}

// Filter Logic
$month_filter = isset($_GET['month']) ? $_GET['month'] : date('m');
$year_filter = isset($_GET['year']) ? $_GET['year'] : date('Y');

$expenses_q = mysqli_query($conn, "SELECT * FROM expenses WHERE school_id = $school_id AND shift = '$current_shift' AND MONTH(expense_date) = '$month_filter' AND YEAR(expense_date) = '$year_filter' ORDER BY expense_date DESC");

$total_exp_q = mysqli_query($conn, "SELECT SUM(amount) as total FROM expenses WHERE school_id = $school_id AND shift = '$current_shift' AND MONTH(expense_date) = '$month_filter' AND YEAR(expense_date) = '$year_filter'");
$monthly_total = mysqli_fetch_assoc($total_exp_q)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Expenses - <?php echo ucfirst($current_shift); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary-color: <?php echo $theme_color; ?>; }
        body { background-color: #f0f2f5; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: 260px; padding: 25px; transition: 0.5s; }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .table thead { background: #f8f9fc; color: var(--primary-color); }
        .btn-primary { background: var(--primary-color); border: none; border-radius: 10px; }
        .expense-banner { 
            background: <?php echo $accent_gradient; ?>; 
            color: white; border-radius: 20px; padding: 30px; margin-bottom: 30px;
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">

        <div class="expense-banner mt-3 d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold"><i class="fas fa-wallet me-2"></i> Expense Manager</h2>
                <p class="m-0 opacity-75">Viewing expenses for <b><?php echo date('F, Y', strtotime("$year_filter-$month_filter-01")); ?></b></p>
            </div>
            <div class="text-end">
                <h3 class="fw-bold m-0">Rs. <?php echo number_format($monthly_total); ?></h3>
                <small class="opacity-75">Total Monthly Expense</small>
            </div>
        </div>

        <div class="card p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <form class="d-flex gap-2">
                    <select name="month" class="form-select form-select-sm">
                        <?php for($m=1; $m<=12; $m++): ?>
                            <option value="<?php echo sprintf("%02d", $m); ?>" <?php if($month_filter == $m) echo 'selected'; ?>>
                                <?php echo date('F', mktime(0,0,0,$m,1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary px-3">Filter</button>
                </form>
                <a href="add_expense.php" class="btn btn-sm btn-success rounded-pill px-3">
                    <i class="fas fa-plus me-1"></i> Add New Expense
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Category</th>
                            <th>Amount</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($expenses_q) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($expenses_q)): ?>
                                <tr>
                                    <td class="text-muted"><?php echo date('d M, Y', strtotime($row['expense_date'])); ?></td>
                                    <td class="fw-semibold"><?php echo htmlspecialchars($row['description']); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo $row['category'] ?? 'General'; ?></span></td>
                                    <td class="fw-bold text-danger">Rs. <?php echo number_format($row['amount']); ?></td>
                                    <td class="text-center">
                                        <a href="edit_expense.php?id=<?php echo $row['id']; ?>" class="btn btn-sm text-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="delete_expense.php?id=<?php echo $row['id']; ?>" class="btn btn-sm text-danger" onclick="return confirm('Are you sure you want to delete this expense? This will also update the bank balance.')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fas fa-folder-open fa-3x mb-3 d-block"></i>
                                    No expenses found for this month.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>