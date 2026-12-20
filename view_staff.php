<?php
session_start();
include 'check_access.php';
checkRole(['admin', 'clerk', 'teacher']);
include 'db.php'; 

$current_school_id = $_SESSION['school_id'];
$user_shift = $_SESSION['shift'] ?? '';
$user_role = $_SESSION['role'];

// Current Month/Year for Status Check
$current_m = date('n');
$current_y = date('Y');

if($current_school_id == 2) { 
    $sidebar_bg = "#243b55"; 
    $btn_accent = "#3498db";
    $text_accent = "#243b55";
} elseif($current_school_id == 3) { 
    $sidebar_bg = "#4a0404"; 
    $btn_accent = "#800000";
    $text_accent = "#4a0404";
} else {
    $sidebar_bg = "#1e3c72"; 
    $btn_accent = "#6f42c1";
    $text_accent = "#1e3c72";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Directory | IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap');
        body { background: #f0f2f5; font-family: 'Poppins', sans-serif; display: flex; margin: 0; }
        .sidebar { background: <?php echo $sidebar_bg; ?> !important; width: 240px; position: fixed; height: 100vh; }
        .main-content { margin-left: 240px; padding: 30px; width: calc(100% - 240px); min-height: 100vh; }
        .table-card { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        .staff-name { font-weight: 600; color: <?php echo $text_accent; ?>; }
        .badge-designation { background: #f8fafc; color: <?php echo $text_accent; ?>; font-weight: 500; padding: 6px 12px; border-radius: 8px; border: 1px solid rgba(0,0,0,0.05); }
        .table thead th { background: <?php echo $sidebar_bg; ?> !important; color: #ffffff !important; font-size: 0.75rem; letter-spacing: 0.5px; padding: 15px; }
        .btn-add { background: <?php echo $btn_accent; ?> !important; border: none; padding: 10px 20px; border-radius: 12px; font-weight: 600; color: white; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .btn-edit { background: #00bae7; color: white; }
        .btn-delete { background: #ff5b5c; color: white; }
        .salary-text { font-weight: 600; color: #10b981; }
        
        /* Teacher Photo Styling */
        .staff-img { width: 45px; height: 45px; border-radius: 10px; object-fit: cover; border: 2px solid #eee; }
        
        /* Status Badge */
        .status-badge { font-size: 0.7rem; padding: 4px 8px; border-radius: 6px; font-weight: 600; text-transform: uppercase; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="table-card">
        <div class="row align-items-center mb-4">
            <div class="col-md-4">
                <h4 class="m-0 text-dark fw-bold"><i class="fa fa-address-book me-2" style="color: <?php echo $btn_accent; ?>;"></i> Staff Directory</h4>
                <small class="text-muted"><?php echo ucfirst($user_shift); ?> Shift Records Only</small>
            </div>
            <div class="col-md-5">
                <input type="text" id="staffSearch" class="form-control" style="border-radius:12px;" placeholder="Search teacher by name...">
            </div>
            <?php if($user_role == 'admin'): ?>
            <div class="col-md-3 text-end">
                <a href="add_staff.php" class="btn btn-add"><i class="fa fa-plus-circle me-2"></i>Add Staff</a>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="staffTable">
                <thead>
                    <tr>
                        <th>Photo</th> <th>Full Name</th>
                        <th>Qualification</th>
                        <th>Designation</th>
                        <?php if($user_role == 'admin'): ?><th>Salary</th><?php endif; ?>
                        <th>Salary Status</th> <th>Phone</th>
                        <?php if($user_role == 'admin'): ?><th class="text-center">Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT * FROM staff WHERE school_id = '$current_school_id'";
                    if(!empty($user_shift)) { 
                        $sql .= " AND shift = '$user_shift'"; 
                    }
                    $sql .= " ORDER BY staff_name ASC";
                    
                    $res = mysqli_query($conn, $sql);
                    if(mysqli_num_rows($res) > 0) {
                        while($row = mysqli_fetch_assoc($res)) {
                            $staff_id = $row['id'];
                            $staff_name = $row['staff_name'];
                            
                            // 1. Photo logic
                            $pic = !empty($row['image']) ? "uploads/".$row['image'] : "https://ui-avatars.com/api/?name=".urlencode($staff_name)."&background=random";
                            
                            // 2. SALARY STATUS LOGIC (Current Month Only)
                            $pay_query = mysqli_query($conn, "SELECT id FROM salary_payments WHERE staff_name='".mysqli_real_escape_string($conn, $staff_name)."' AND school_id='$current_school_id' AND month='$current_m' AND year='$current_y'");
                            $is_paid = mysqli_num_rows($pay_query) > 0;
                            $status_html = $is_paid ? '<span class="status-badge bg-success text-white"><i class="fa fa-check-circle"></i> Paid</span>' : '<span class="status-badge bg-warning text-dark"><i class="fa fa-clock"></i> Pending</span>';

                            echo "<tr>
                                <td><img src='$pic' class='staff-img shadow-sm' alt='staff'></td>
                                <td>
                                    <div class='staff-name'>".htmlspecialchars($staff_name)."</div>
                                    <small class='badge bg-light text-dark border'>Shift: {$row['shift']}</small>
                                </td>
                                <td>".htmlspecialchars($row['qualification'])."</td>
                                <td><span class='badge-designation'>".htmlspecialchars($row['designation'])."</span></td>";
                            
                            if($user_role == 'admin') {
                                echo "<td><span class='salary-text'>Rs. ".number_format($row['salary'])."</span></td>";
                            }

                            // Output Salary Status
                            echo "<td>$status_html</td>";
                            
                            echo "<td>".htmlspecialchars($row['phone'])."</td>";
                            
                            if($user_role == 'admin') {
                                echo "<td class='text-center'>
                                    <div class='d-flex justify-content-center gap-1'>
                                        <a href='edit_staff.php?id={$row['id']}' class='btn-action btn-edit btn btn-sm'><i class='fa fa-edit'></i></a>
                                        <a href='delete_staff.php?id={$row['id']}' class='btn-action btn-delete btn btn-sm' onclick=\"return confirm('Are you sure?')\"><i class='fa fa-trash'></i></a>
                                    </div>
                                </td>";
                            }
                            echo "</tr>";
                        }
                    } else {
                        $colspan = ($user_role == 'admin') ? 8 : 6;
                        echo "<tr><td colspan='$colspan' class='text-center py-4 text-muted'>Aapki shift (<strong>$user_shift</strong>) mein koi staff nahi mila.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.getElementById('staffSearch').addEventListener('keyup', function() {
    let filter = this.value.toUpperCase();
    let rows = document.querySelector("#staffTable tbody").rows;
    for (let i = 0; i < rows.length; i++) {
        let nameCol = rows[i].cells[1].textContent.toUpperCase(); 
        if(rows[i].cells.length > 1) {
            rows[i].style.display = nameCol.indexOf(filter) > -1 ? "" : "none";
        }
    }
});
</script>

</body>
</html>