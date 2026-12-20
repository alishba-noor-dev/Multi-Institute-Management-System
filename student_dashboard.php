<?php
error_reporting(E_ALL & ~E_NOTICE);
session_start();
include 'check_access.php';
include 'db.php';

$current_school_id = isset($_SESSION['school_id']) ? $_SESSION['school_id'] : 1;
$user_role = strtolower(trim($_SESSION['role']));
$user_shift = $_SESSION['shift'] ?? 'Morning';
$today = date('Y-m-d');

// --- DYNAMIC GRADIENTS LOGIC ---
if ($current_school_id == 2) { 
    $primary_color = "#006400"; 
    $body_bg = "#e8f5e9";
    $c1 = "linear-gradient(135deg, #11998e 0%, #38ef7d 100%)"; 
    $c2 = "linear-gradient(135deg, #134e5e 0%, #71b280 100%)"; 
    $c3 = "linear-gradient(135deg, #f7971e 0%, #ffd200 100%)"; 
    $c4 = "linear-gradient(135deg, #2c3e50 0%, #4ca1af 100%)"; 
} elseif ($current_school_id == 3) { 
    $primary_color = "#111827"; 
    $body_bg = "#f3f4f6";
    $c1 = "linear-gradient(135deg, #434343 0%, #000000 100%)"; 
    $c2 = "linear-gradient(135deg, #8e2de2 0%, #4a00e0 100%)"; 
    $c3 = "linear-gradient(135deg, #ed213a 0%, #93291e 100%)"; 
    $c4 = "linear-gradient(135deg, #00b4db 0%, #0083b0 100%)"; 
} else {
    $primary_color = "#6610f2"; 
    $body_bg = "#f4f7fa";
    $c1 = "linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)"; 
    $c2 = "linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)"; 
    $c3 = "linear-gradient(135deg, #fa709a 0%, #fee140 100%)"; 
    $c4 = "linear-gradient(135deg, #667eea 0%, #764ba2 100%)"; 
}

// --- ATTENDANCE COUNTS (Daily Summary) ---
$present_count = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM attendance WHERE school_id = $current_school_id AND date = '$today' AND status = 'Present' AND shift = '$user_shift'"));
$absent_count = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM attendance WHERE school_id = $current_school_id AND date = '$today' AND status = 'Absent' AND shift = '$user_shift'"));
$leave_count = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM attendance WHERE school_id = $current_school_id AND date = '$today' AND (status = 'Leave' OR status = 'Half Leave') AND shift = '$user_shift'"));
$late_count = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM attendance WHERE school_id = $current_school_id AND date = '$today' AND status = 'Late' AND shift = '$user_shift'"));

// --- FINANCIAL QUERIES ---
$total_fee_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_fee) as total FROM fees WHERE school_id = $current_school_id AND shift = '$user_shift'"));
$grand_total_fee = $total_fee_res['total'] ?? 0;

$paid_fee_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(paid_amount) as total FROM fees WHERE school_id = $current_school_id AND shift = '$user_shift'"));
$total_paid = $paid_fee_res['total'] ?? 0;

$total_pending = $grand_total_fee - $total_paid;

$new_adm_q = mysqli_query($conn, "SELECT id FROM students WHERE school_id = $current_school_id AND admission_date >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND shift = '$user_shift'");
$new_admissions = mysqli_num_rows($new_adm_q);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - IMS PANEL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        body { background-color: <?php echo $body_bg; ?>; font-family: 'Segoe UI', sans-serif; margin: 0; }
        .main-content { margin-left: 240px; padding: 20px; min-height: 100vh; }

        .card-stat { 
            border: none !important; border-radius: 20px !important; padding: 25px; height: 135px; 
            display: flex; flex-direction: column; justify-content: center; align-items: center; 
            text-align: center; text-decoration: none !important; transition: all 0.4s ease;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1); position: relative; overflow: hidden;
        }
        .card-stat:before {
            content: ""; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%;
            background: rgba(255,255,255,0.15); transform: rotate(45deg); pointer-events: none;
        }
        .card-stat h3 { font-size: 1.6rem; font-weight: 800; margin: 0; color: #ffffff !important; z-index: 1; }
        .card-stat p { font-size: 0.75rem; font-weight: 600; text-transform: uppercase; margin: 8px 0 0 0; color: #ffffff !important; letter-spacing: 1.2px; z-index: 1; opacity: 0.9; }
        .card-stat:hover { transform: translateY(-8px); box-shadow: 0 15px 30px rgba(0,0,0,0.2); }
        
        .bg-total { background: <?php echo $c1; ?> !important; }
        .bg-paid { background: <?php echo $c2; ?> !important; }
        .bg-pending { background: <?php echo $c3; ?> !important; }
        .bg-admission { background: <?php echo $c4; ?> !important; }

        /* Attendance Mini Cards Style */
        .att-mini-card {
            background: white; border-radius: 15px; padding: 15px; border-left: 5px solid;
            display: flex; justify-content: space-between; align-items: center;
            text-decoration: none; color: #333; transition: 0.3s; box-shadow: 0 4px 10px rgba(0,0,0,0.03);
        }
        .att-mini-card:hover { transform: scale(1.03); box-shadow: 0 6px 15px rgba(0,0,0,0.08); }
        .att-mini-card h4 { margin: 0; font-weight: 800; font-size: 1.2rem; }
        .att-mini-card span { font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #666; }

        .link-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(115px, 1fr)); gap: 12px; }
        .link-item { 
            background: #fff; padding: 18px 10px; border-radius: 12px; text-align: center;
            text-decoration: none; color: #333; border: 1px solid #e0e6ed; transition: 0.3s;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        }
        .link-item:hover { border-color: <?php echo $primary_color; ?>; background: #f0f4ff; color: <?php echo $primary_color; ?>; transform: scale(1.02); }
        .link-item i { font-size: 1.6rem; margin-bottom: 8px; display: block; }
        .link-item span { font-size: 0.78rem; font-weight: 600; line-height: 1.2; display: block; }

        .chart-container { background: #fff; padding: 25px; border-radius: 20px; border: 1px solid #e0e6ed; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .chart-title { font-weight: bold; color: #2c3e50; margin-bottom: 20px; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 0.8px; border-bottom: 2px solid #f4f7fa; padding-bottom: 10px; }
        
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <?php include 'header.php'; ?>

        <div class="row g-3 mb-4 mt-2">
            <div class="col-md-3 col-sm-6">
                <div class="card-stat bg-total">
                    <h3>Rs. <?php echo number_format($grand_total_fee); ?></h3>
                    <p>Total Receivable</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <a href="view_fee.php" class="card-stat bg-paid">
                    <h3>Rs. <?php echo number_format($total_paid); ?></h3>
                    <p>Total Collected</p>
                </a>
            </div>
            <div class="col-md-3 col-sm-6">
                <a href="fee_history.php" class="card-stat bg-pending">
                    <h3>Rs. <?php echo number_format($total_pending); ?></h3>
                    <p>Fees Pending</p>
                </a>
            </div>
            <div class="col-md-3 col-sm-6">
                <a href="view_new_admissions.php" class="card-stat bg-admission">
                    <h3><?php echo $new_admissions; ?></h3>
                    <p>New Admissions</p>
                </a>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <a href="present_students.php" class="att-mini-card" style="border-color: #2ecc71;">
                    <div><span>Present Today</span><h4><?php echo $present_count; ?></h4></div>
                    <i class="fas fa-check-circle text-success fs-4"></i>
                </a>
            </div>
            <div class="col-md-3 col-6">
                <a href="absent_students.php" class="att-mini-card" style="border-color: #e74c3c;">
                    <div><span>Absent Today</span><h4><?php echo $absent_count; ?></h4></div>
                    <i class="fas fa-times-circle text-danger fs-4"></i>
                </a>
            </div>
            <div class="col-md-3 col-6">
                <a href="leave_students.php" class="att-mini-card" style="border-color: #3498db;">
                    <div><span>On Leave</span><h4><?php echo $leave_count; ?></h4></div>
                    <i class="fas fa-envelope-open text-primary fs-4"></i>
                </a>
            </div>
            <div class="col-md-3 col-6">
                <a href="late_students.php" class="att-mini-card" style="border-color: #f1c40f;">
                    <div><span>Late Arrival</span><h4><?php echo $late_count; ?></h4></div>
                    <i class="fas fa-clock text-warning fs-4"></i>
                </a>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="chart-container">
                    <div class="chart-title"><i class="fas fa-th-large me-2 text-primary"></i> Quick Management Access</div>
                    <div class="link-grid">
                        <a href="add_student.php" class="link-item"><i class="fas fa-user-plus text-success"></i><span>Add Student</span></a>
                        <a href="view_students.php" class="link-item"><i class="fas fa-users text-primary"></i><span>View Students</span></a>
                        <a href="submit_complaint.php" class="link-item"><i class="fas fa-bullhorn text-danger"></i><span>Submit Complain</span></a>
                        <a href="view_complaints.php" class="link-item"><i class="fas fa-list-check text-dark"></i><span>View Complains</span></a>
                        <a href="search_student.php" class="link-item"><i class="fas fa-search text-info"></i><span>Search Std</span></a>
                        <a href="add_attendance.php" class="link-item"><i class="fas fa-calendar-check text-warning"></i><span>Mark Att.</span></a>
                        <a href="attendance_report.php" class="link-item"><i class="fas fa-history text-success"></i><span>Att. History</span></a>
                        <a href="add_fee.php" class="link-item"><i class="fas fa-money-bill-wave text-success"></i><span>Add Fee</span></a>
                        <?php if($user_role !== 'teacher'): ?>
                        <a href="fee_history.php" class="link-item"><i class="fas fa-receipt text-danger"></i><span>Fee History</span></a>
                        <a href="print_voucher.php" class="link-item"><i class="fas fa-file-invoice-dollar text-primary"></i><span>Print Voucher</span></a>
                        <?php endif; ?>
                        <a href="view_results.php" class="link-item"><i class="fas fa-poll text-primary"></i><span>Exam Results</span></a>
                        <a href="id_card_gen.php" class="link-item"><i class="fas fa-address-card text-secondary"></i><span>Student Card</span></a>
                        <?php if($user_role !== 'teacher'): ?>
                        <a href="promote_students.php" class="link-item"><i class="fas fa-level-up-alt text-dark"></i><span>Promote Std</span></a>
                        <a href="reports.php" class="link-item"><i class="fas fa-file-pdf text-danger"></i><span>Gen. Reports</span></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="chart-container text-center">
                    <div class="chart-title text-start"><i class="fas fa-chart-pie me-2 text-info"></i> Attendance</div>
                    <canvas id="studentChart" height="180"></canvas>
                </div>
                <div class="chart-container">
                    <div class="chart-title"><i class="fas fa-chart-bar me-2 text-warning"></i> Weekly Fee Collection</div>
                    <canvas id="feeChart" height="180"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const ctxAttendance = document.getElementById('studentChart').getContext('2d');
        new Chart(ctxAttendance, {
            type: 'doughnut',
            data: {
                labels: ['Present: <?php echo $present_count; ?>', 'Absent: <?php echo $absent_count; ?>'],
                datasets: [{
                    data: [<?php echo $present_count; ?>, <?php echo $absent_count; ?>],
                    backgroundColor: ['#43e97b', '#fa709a'], 
                    hoverOffset: 15, borderWidth: 5, borderColor: '#ffffff'
                }]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });

        const ctxFee = document.getElementById('feeChart').getContext('2d');
        new Chart(ctxFee, {
            type: 'bar',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
                datasets: [{
                    label: 'Collection (Rs)',
                    data: [4000, 7000, 5000, 8500, 10000, 6000], 
                    backgroundColor: '<?php echo $primary_color; ?>',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true, grid: { display: false } },
                    x: { grid: { display: false } }
                }
            }
        });
    </script>
</body>
</html>