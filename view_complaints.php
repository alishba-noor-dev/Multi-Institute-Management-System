<?php
session_start();
include 'db.php';

// Check login
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}

$school_id = $_SESSION['school_id'] ?? 1;
$user_shift = $_SESSION['shift'] ?? 'Morning';
$user_role = strtolower(trim($_SESSION['role']));

// --- DYNAMIC COLOR LOGIC ---
if($school_id == 2) {
    $theme_color = "#32445a"; // Iqra
} elseif($school_id == 3) {
    $theme_color = "#800000"; // Presoft
} else {
    $theme_color = "#1e3c72"; // Shahzad / Default
}

// Filter Logic
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('m');
$selected_year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$selected_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : '';

// Status update logic
if(isset($_GET['action']) && $_GET['action'] == 'resolve'){
    $c_id = $_GET['id'];
    mysqli_query($conn, "UPDATE complaints SET status='Resolved' WHERE id='$c_id' AND school_id='$school_id'");
    header("Location: view_complaints.php?month=$selected_month&year=$selected_year&filter_date=$selected_date");
}

// Delete logic
if(isset($_GET['action']) && $_GET['action'] == 'delete'){
    $c_id = $_GET['id'];
    mysqli_query($conn, "DELETE FROM complaints WHERE id='$c_id' AND school_id='$school_id'");
    header("Location: view_complaints.php?month=$selected_month&year=$selected_year&filter_date=$selected_date");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>View Complaints | IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap');
        body { background:#f4f6fb; font-family: 'Poppins', sans-serif; padding: 20px; }
        
        .header-strip { 
            background: <?php echo $theme_color; ?>; 
            color: white; padding: 15px 25px; 
            border-radius: 20px 20px 0 0; 
            display: flex; justify-content: space-between; align-items: center; 
        }
        .report-box { 
            background: white; border-radius: 0 0 20px 20px; padding: 25px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid #eee; border-top: none;
        }

        .btn-resolve { background-color: <?php echo $theme_color; ?>; border: none; color: white; font-size: 11px; font-weight: 600; padding: 5px 12px; border-radius: 5px; }
        .btn-resolve:hover { color: white; opacity: 0.9; }
        .badge-urgent { background-color: #dc3545; }
        .badge-pending { background-color: #ffc107; color: #000; }
        .badge-resolved { background-color: #198754; }
        
        /* Filter Sections */
        .filter-section { display: flex; gap: 6px; align-items: center; }
        .form-control-sm, .form-select-sm { font-size: 12px; height: 32px; border-radius: 6px; }
        .search-box-custom { width: 150px !important; }
        .date-input-custom { width: 130px !important; }
        .month-select-custom { width: 100px !important; }
        .year-select-custom { width: 80px !important; }
        
        /* Table Styling */
        .table thead th { font-size: 11px; color: #666; font-weight: 600; text-transform: uppercase; }
        .info-small { font-size: 10px; color: #777; line-height: 1.2; }
    </style>
</head>
<body>

<div class="container-fluid px-md-5">
    <div class="header-strip mt-2">
        <h6 class="mb-0"><i class="fas fa-comment-dots me-2"></i> Complaints List</h6>
        
        <div class="filter-section">
            <div class="input-group input-group-sm search-box-custom">
                <span class="input-group-text bg-white border-end-0"><i class="fa fa-search text-muted" style="font-size: 10px;"></i></span>
                <input type="text" id="complaintSearch" class="form-control border-start-0" placeholder="Search Student...">
            </div>

            <form method="GET" class="d-flex gap-1 mb-0">
                <input type="date" name="filter_date" class="form-control form-control-sm date-input-custom" value="<?php echo $selected_date; ?>" onchange="this.form.submit()">
                
                <select name="month" class="form-select form-select-sm month-select-custom" onchange="this.form.submit()">
                    <?php for($m=1; $m<=12; $m++) { 
                        $monthName = date('F', mktime(0, 0, 0, $m, 1)); 
                        echo "<option value='".sprintf("%02d", $m)."' ".($selected_month==$m?'selected':'').">$monthName</option>"; 
                    } ?>
                </select>

                <select name="year" class="form-select form-select-sm year-select-custom" onchange="this.form.submit()">
                    <?php $currY = date('Y'); for($y=$currY; $y>=$currY-2; $y--) { 
                        echo "<option value='$y' ".($selected_year==$y?'selected':'').">$y</option>"; 
                    } ?>
                </select>
                
                <a href="student_dashboard.php" class="btn btn-light btn-sm" style="font-size: 11px;">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </form>
        </div>
    </div>

    <div class="report-box">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="complaintTable">
                <thead class="table-light">
                    <tr class="text-center">
                        <th>Date & Info</th>
                        <th>Student Details</th>
                        <th>Teacher/Incharge</th>
                        <th>Complaint</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $query = "SELECT * FROM complaints WHERE school_id = '$school_id'";
                    if (!empty($selected_date)) {
                        $query .= " AND DATE(created_at) = '$selected_date'";
                    } else {
                        $query .= " AND MONTH(created_at) = '$selected_month' AND YEAR(created_at) = '$selected_year'";
                    }
                    if ($user_role !== 'admin' && $user_shift !== 'Both') {
                        $query .= " AND shift = '$user_shift'";
                    }
                    $query .= " ORDER BY id DESC";
                    
                    $result = mysqli_query($conn, $query);
                    if(mysqli_num_rows($result) > 0) {
                        while($row = mysqli_fetch_assoc($result)): 
                            $p_class = ($row['priority'] == 'Urgent' || $row['priority'] == 'High') ? 'badge badge-urgent' : 'badge bg-info';
                            $s_class = ($row['status'] == 'Pending') ? 'badge badge-pending' : 'badge badge-resolved';
                    ?>
                    <tr class="text-center">
                        <td>
                            <div class="fw-bold small"><?php echo date('d-M-y', strtotime($row['created_at'])); ?></div>
                            <div class="info-small text-uppercase"><?php echo $row['shift']; ?></div>
                        </td>

                        <td class="text-start">
                            <div class="fw-bold" style="font-size: 13px;"><?php echo htmlspecialchars($row['student_name']); ?></div>
                            <div class="info-small">Roll No: <?php echo htmlspecialchars($row['roll_no']); ?></div>
                            <div class="info-small">Class: <?php echo htmlspecialchars($row['class_name']); ?></div>
                        </td>

                        <td class="text-start">
                            <div class="info-small"><b>Teacher:</b> <?php echo htmlspecialchars($row['teacher_name']); ?></div>
                            <div class="info-small"><b>Incharge:</b> <?php echo htmlspecialchars($row['class_incharge']); ?></div>
                        </td>

                        <td class="text-start">
                            <div class="small fw-bold"><?php echo htmlspecialchars($row['subject']); ?></div>
                            <div class="small text-truncate text-muted" style="max-width: 150px;" title="<?php echo htmlspecialchars($row['message']); ?>">
                                <?php echo htmlspecialchars($row['message']); ?>
                            </div>
                        </td>

                        <td><span class="<?php echo $p_class; ?>" style="font-size: 9px;"><?php echo $row['priority']; ?></span></td>
                        <td><span class="<?php echo $s_class; ?>" style="font-size: 9px;"><?php echo $row['status']; ?></span></td>
                        
                        <td>
                            <div class="d-flex align-items-center justify-content-center gap-2">
                                <?php if($row['status'] == 'Pending'): ?>
                                    <a href="view_complaints.php?action=resolve&id=<?php echo $row['id']; ?>&month=<?php echo $selected_month; ?>&year=<?php echo $selected_year; ?>&filter_date=<?php echo $selected_date; ?>" class="btn-resolve text-decoration-none" onclick="return confirm('Mark as fixed?')">
                                        Resolve
                                    </a>
                                <?php else: ?>
                                    <span class="text-success small fw-bold"><i class="fa fa-check-double me-1"></i> Fixed</span>
                                <?php endif; ?>

                                <a href="view_complaints.php?action=delete&id=<?php echo $row['id']; ?>&month=<?php echo $selected_month; ?>&year=<?php echo $selected_year; ?>&filter_date=<?php echo $selected_date; ?>" 
                                   class="text-danger" onclick="return confirm('Hamesha ke liye delete karein?')">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; 
                    } else {
                        echo "<tr><td colspan='7' class='text-center py-4 text-muted small'>No complaints found.</td></tr>";
                    } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.getElementById('complaintSearch').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('#complaintTable tbody tr');
    rows.forEach(row => {
        let name = row.cells[1].textContent.toLowerCase();
        row.style.display = name.includes(filter) ? '' : 'none';
    });
});
</script>

</body>
</html>