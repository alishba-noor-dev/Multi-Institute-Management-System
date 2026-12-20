<?php
error_reporting(E_ALL & ~E_NOTICE);
session_start();
include 'check_access.php';
include 'db.php';

$current_school_id = isset($_SESSION['school_id']) ? $_SESSION['school_id'] : 1;
$user_role = strtolower(trim($_SESSION['role']));
$user_shift = $_SESSION['shift'] ?? 'Morning';
$today = date('Y-m-d');

// --- DYNAMIC COLOR LOGIC ---
if($current_school_id == 2) {
    $theme_color = "#32445a"; // Iqra
} elseif($current_school_id == 3) {
    $theme_color = "#800000"; // Presoft
} else {
    $theme_color = "#6610f2"; // Shahzad / Default
}

// --- DATABASE DATA (Analytics filtered by Shift & School) ---

// Base condition for Shift
$shift_cond = "";
if($user_role !== 'admin' && $user_shift !== 'Both'){
    $shift_cond = " AND shift = '$user_shift'";
}

// 1. Staff Present Today (Shift Filtered)
$present_q = mysqli_query($conn, "SELECT id FROM staff_attendance WHERE school_id = $current_school_id AND date = '$today' AND status = 'Present' $shift_cond");
$present_count = ($present_q) ? mysqli_num_rows($present_q) : 0;

// 2. Total Staff Members (Shift Filtered)
$total_staff_q = mysqli_query($conn, "SELECT id FROM staff WHERE school_id = $current_school_id $shift_cond");
$total_staff = ($total_staff_q) ? mysqli_num_rows($total_staff_q) : 0;

// 3. This Month Total Salary (Shift Filtered)
$salary_res = mysqli_query($conn, "SELECT SUM(salary) as total FROM staff WHERE school_id = $current_school_id $shift_cond");
$monthly_payroll = 0;
if($salary_res){
    $salary_data = mysqli_fetch_assoc($salary_res);
    $monthly_payroll = $salary_data['total'] ?? 0;
}

// 4. Total Students for this School (Shift Filtered)
$student_count_q = mysqli_query($conn, "SELECT id FROM students WHERE school_id = $current_school_id $shift_cond");
$total_students = ($student_count_q) ? mysqli_num_rows($student_count_q) : 0;

// Leave Requests check
$leaves_count = 0; 
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'staff_leaves'");
if($table_check && mysqli_num_rows($table_check) > 0) {
    // Leave requests are also filtered by shift for clerks
    $leave_q_str = "SELECT id FROM staff_leaves WHERE school_id = $current_school_id AND status = 'Pending'";
    if($user_role !== 'admin' && $user_shift !== 'Both') {
        $leave_q_str .= " AND shift = '$user_shift'";
    }
    $leave_res = mysqli_query($conn, $leave_q_str);
    $leaves_count = ($leave_res) ? mysqli_num_rows($leave_res) : 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - IMS PANEL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        body { background-color: #f4f7fa; font-family: 'Segoe UI', sans-serif; margin: 0; }
        .main-content { margin-left: 240px; padding: 20px; min-height: 100vh; }

        .card-stat { 
            border: none; border-radius: 12px; color: #fff; padding: 20px; 
            text-align: center; text-decoration: none; transition: 0.3s; display: block;
        }
        .card-stat:hover { transform: translateY(-5px); color: #fff; opacity: 0.9; }
        
        .bg-staff { background: <?php echo $theme_color; ?>; } 
        .bg-present { background: #20c997; } 
        .bg-salary { background: #fd7e14; } 
        .bg-leaves { background: #6f42c1; } 

        .link-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(115px, 1fr)); gap: 12px; }
        .link-item { 
            background: #fff; padding: 18px 10px; border-radius: 12px; text-align: center;
            text-decoration: none; color: #333; border: 1px solid #e0e6ed; transition: 0.3s;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        }
        .link-item:hover { border-color: <?php echo $theme_color; ?>; background: #f8f6ff; color: <?php echo $theme_color; ?>; transform: scale(1.02); }
        .link-item i { font-size: 1.6rem; margin-bottom: 8px; display: block; }
        .link-item span { font-size: 0.78rem; font-weight: 600; line-height: 1.2; display: block; }

        .chart-container { background: #fff; padding: 20px; border-radius: 15px; border: 1px solid #e0e6ed; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .chart-title { font-weight: bold; color: <?php echo $theme_color; ?>; margin-bottom: 15px; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 0.5px; }
        
        @media (max-width: 768px) {
            .main-content { margin-left: 0; padding: 10px; }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <?php include 'header.php'; ?>

        <div class="row g-3 mb-4 mt-2">
            <div class="col-md-3 col-sm-6">
                <a href="view_staff.php" class="card-stat bg-staff shadow-sm">
                    <h3><?php echo $total_staff; ?></h3>
                    <p class="m-0">Total Staff (<?php echo $user_shift; ?>)</p>
                </a>
            </div>
            <div class="col-md-3 col-sm-6">
                <a href="reports.php" class="card-stat bg-present shadow-sm">
                    <h3><?php echo $total_students; ?></h3>
                    <p class="m-0">Total Students</p>
                </a>
            </div>
            <div class="col-md-3 col-sm-6">
                <a href="monthly_payroll.php" class="card-stat bg-salary shadow-sm">
                    <h3>Rs. <?php echo number_format($monthly_payroll); ?></h3>
                    <p class="m-0">Monthly Payroll</p>
                </a>
            </div>
            <div class="col-md-3 col-sm-6">
                <a href="staff_leave_requests.php" class="card-stat bg-leaves shadow-sm">
                    <h3><?php echo $leaves_count; ?></h3>
                    <p class="m-0">Leave Requests</p>
                </a>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="chart-container">
                    <div class="chart-title"><i class="fas fa-user-tie me-2"></i> Staff Management Services</div>
                    <div class="link-grid">
                        <?php if($user_role == 'admin' || $user_role == 'clerk'): ?>
                        <a href="add_staff.php" class="link-item"><i class="fas fa-user-plus text-primary"></i><span>Add Staff</span></a>
                        <a href="view_staff.php" class="link-item"><i class="fas fa-users text-success"></i><span>View Staff</span></a>
                        <a href="search_staff.php" class="link-item"><i class="fas fa-search text-info"></i><span>Search Staff</span></a>
                        <a href="add_staff_attendance.php" class="link-item"><i class="fas fa-calendar-check text-warning"></i><span>Mark Att.</span></a>
                        <a href="salary_manager.php" class="link-item"><i class="fas fa-money-check-alt text-success"></i><span>Manage Salary</span></a>
                        
                        <a href="staff_advances.php" class="link-item"><i class="fas fa-hand-holding-usd text-danger"></i><span>Staff Advances</span></a>
                        <a href="staff_allowances.php" class="link-item"><i class="fas fa-coins text-warning"></i><span>Allowances</span></a>
                        <a href="staff_tasks.php" class="link-item"><i class="fas fa-tasks text-primary"></i><span>Assign Tasks</span></a>
                        <a href="staff_notices.php" class="link-item"><i class="fas fa-bullhorn text-info"></i><span>Notice Board</span></a>
                        <a href="staff_complaints.php" class="link-item"><i class="fas fa-exclamation-circle text-danger"></i><span>Complaints</span></a>
                        <?php endif; ?>

                        <a href="staff_children.php" class="link-item"><i class="fas fa-user-graduate text-info"></i><span>My Students</span></a>
                        <a href="inventory_dashboard.php" class="link-item"><i class="fas fa-boxes-stacked text-danger"></i><span>Manage Inventory</span></a>
                        <a href="staff_attendance_report.php" class="link-item"><i class="fas fa-file-invoice text-danger"></i><span>Att. Report</span></a>
                        <a href="staff_attendance_logs.php" class="link-item"><i class="fas fa-clock text-primary"></i><span>Att. Logs</span></a>
                        <a href="staff_salary.php" class="link-item"><i class="fas fa-history text-secondary"></i><span>Salary Hist.</span></a>
                        <a href="staff_id_cards.php" class="link-item"><i class="fas fa-id-card text-success"></i><span>ID Cards</span></a>
                        <a href="staff_qr_codes.php" class="link-item"><i class="fas fa-qrcode text-dark"></i><span>QR Codes</span></a>
                        <a href="staff_appointment_letter.php" class="link-item"><i class="fas fa-file-signature text-warning"></i><span>Appoint. Letter</span></a>
                        <a href="staff_experience_letter.php" class="link-item"><i class="fas fa-file-contract text-warning"></i><span>Exp. Letter</span></a>
                        <a href="add_staff_leave.php" class="link-item"><i class="fas fa-calendar-plus text-danger"></i><span>Apply Leave</span></a>
                        <a href="staff_performance.php" class="link-item"><i class="fas fa-chart-line text-primary"></i><span>Performance</span></a>
                        <a href="staff_documents.php" class="link-item"><i class="fas fa-folder-open text-info"></i><span>Documents</span></a>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="chart-container">
                    <div class="chart-title"><i class="fas fa-chart-pie me-2"></i> Attendance Ratio (<?php echo $user_shift; ?>)</div>
                    <canvas id="staffChart" height="150"></canvas>
                </div>

                <div class="chart-container">
                    <div class="chart-title"><i class="fas fa-wallet me-2"></i> Payroll Overview</div>
                    <canvas id="salaryChart" height="150"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
        const ctxStaff = document.getElementById('staffChart').getContext('2d');
        new Chart(ctxStaff, {
            type: 'doughnut',
            data: {
                labels: ['Present', 'Absent'],
                datasets: [{
                    data: [<?php echo $present_count; ?>, <?php echo max(0, $total_staff - $present_count); ?>],
                    backgroundColor: ['#20c997', '#e74c3c'],
                    borderWidth: 0
                }]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });

        const ctxSal = document.getElementById('salaryChart').getContext('2d');
        new Chart(ctxSal, {
            type: 'bar',
            data: {
                labels: ['Monthly Budget'],
                datasets: [{
                    label: 'Total Salary',
                    data: [<?php echo $monthly_payroll; ?>],
                    backgroundColor: '#fd7e14',
                    borderRadius: 5
                }]
            },
            options: { 
                responsive: true, 
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    </script>
</body>
</html>