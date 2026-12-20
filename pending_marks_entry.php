<?php
session_start();
include 'check_access.php';
checkRole(['admin', 'clerk', 'teacher']);
include 'db.php';

$current_school_id = $_SESSION['school_id'] ?? 1;
$user_shift = $_SESSION['shift'] ?? 'Morning';

// --- SCHOOL COLOR LOGIC (Wahi jo staff directory mein hai) ---
if($current_school_id == 2) { 
    $sidebar_bg = "#243b55"; $btn_accent = "#3498db"; $text_accent = "#243b55";
} elseif($current_school_id == 3) { 
    $sidebar_bg = "#4a0404"; $btn_accent = "#800000"; $text_accent = "#4a0404";
} else {
    $sidebar_bg = "#1e3c72"; $btn_accent = "#6f42c1"; $text_accent = "#1e3c72";
}

// Filter Logic: Date aur Month dono ke liye
$filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : date('Y-m-d');
$filter_month = isset($_GET['filter_month']) ? $_GET['filter_month'] : date('F');

// Query: Data isolation ke sath pending students uthana
$query = "SELECT s.* FROM students s 
          LEFT JOIN results r ON s.id = r.student_id AND r.result_date = '$filter_date'
          WHERE s.school_id = '$current_school_id' 
          AND s.shift = '$user_shift'
          AND r.id IS NULL 
          ORDER BY s.name ASC";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pending Results | IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap');
        body { background: #f0f2f5; font-family: 'Poppins', sans-serif; display: flex; margin: 0; }
        .sidebar { background: <?php echo $sidebar_bg; ?> !important; width: 240px; position: fixed; height: 100vh; }
        .main-content { margin-left: 240px; padding: 30px; width: calc(100% - 240px); min-height: 100vh; }
        .table-card { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        .table thead th { background: <?php echo $sidebar_bg; ?> !important; color: #ffffff !important; font-size: 0.85rem; padding: 15px; }
        .filter-section { background: #fff; border-radius: 15px; padding: 20px; margin-bottom: 25px; border: 1px solid rgba(0,0,0,0.05); }
        .btn-filter { background: <?php echo $btn_accent; ?>; color: white; border-radius: 10px; font-weight: 500; border: none; }
        .btn-filter:hover { background: <?php echo $sidebar_bg; ?>; color: white; }
        .student-name { font-weight: 600; color: <?php echo $text_accent; ?>; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="table-card">
        <div class="row align-items-center mb-4">
            <div class="col-md-6">
                <h4 class="m-0 text-dark fw-bold"><i class="fa fa-clock me-2" style="color: <?php echo $btn_accent; ?>;"></i> Pending Results</h4>
                <small class="text-muted"><?php echo ucfirst($user_shift); ?> Shift | <?php echo date('d-M-Y', strtotime($filter_date)); ?></small>
            </div>
            <div class="col-md-6">
                <input type="text" id="studentSearch" class="form-control" style="border-radius:12px;" placeholder="Search student by name...">
            </div>
        </div>

        <div class="filter-section">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold small text-muted">Select Date</label>
                    <input type="date" name="filter_date" class="form-control" value="<?php echo $filter_date; ?>" style="border-radius:10px;">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold small text-muted">Filter by Month</label>
                    <select name="filter_month" class="form-select" style="border-radius:10px;">
                        <?php
                        $months = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
                        foreach ($months as $m) {
                            $selected = ($filter_month == $m) ? "selected" : "";
                            echo "<option value='$m' $selected>$m</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-filter w-100 py-2"><i class="fa fa-filter me-2"></i> Apply Filters</button>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle" id="pendingTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student Name</th>
                        <th>Class</th>
                        <th>Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($result) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td class="text-muted fw-bold">#<?php echo $row['id']; ?></td>
                            <td class="student-name"><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><span class="badge bg-light text-dark border"><?php echo $row['class']; ?></span></td>
                            <td><span class="badge bg-warning-subtle text-warning border border-warning-subtle px-3">Pending</span></td>
                            <td class="text-center">
                                <a href="add_result.php?student_id=<?php echo $row['id']; ?>&date=<?php echo $filter_date; ?>&month=<?php echo $filter_month; ?>" 
                                   class="btn btn-sm text-white" style="background: <?php echo $btn_accent; ?>; border-radius: 8px;">
                                   <i class="fa fa-plus-circle me-1"></i> Add Result
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="fa fa-check-circle fa-3x mb-3 text-success opacity-50"></i><br>
                                Is date aur shift ke sab results complete hain!
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Search Logic
document.getElementById('studentSearch').addEventListener('keyup', function() {
    let filter = this.value.toUpperCase();
    let rows = document.querySelector("#pendingTable tbody").rows;
    for (let i = 0; i < rows.length; i++) {
        let nameCol = rows[i].cells[1] ? rows[i].cells[1].textContent.toUpperCase() : "";
        if(rows[i].cells.length > 1) { 
            rows[i].style.display = nameCol.indexOf(filter) > -1 ? "" : "none";
        }
    }
});
</script>

</body>
</html>