<?php
error_reporting(E_ALL);
session_start();
include 'db.php';

// Session & Role Check
if (!isset($_SESSION['role']) || !isset($_SESSION['school_id']) || !isset($_SESSION['shift'])) { 
    header("Location: login.php"); 
    exit(); 
}

$role = strtolower($_SESSION['role']);
$school_id = $_SESSION['school_id'];
$current_shift = $_SESSION['shift'];

// --- DYNAMIC THEME LOGIC ---
if($school_id == 2) {
    $theme_color = "#32445a"; 
    $accent_gradient = "linear-gradient(45deg, #32445a, #4b6382)";
} elseif($school_id == 3) {
    $theme_color = "#4a0404"; 
    $accent_gradient = "linear-gradient(45deg, #4a0404, #800000)";
} else {
    $theme_color = "#1e3c72"; 
    $accent_gradient = "linear-gradient(45deg, #1e3c72, #2a5298)";
}

// --- Dynamic Stats Logic (Filtered by Shift & School) ---

// 1. Total Exams (Specific to Shift)
$ds_q = mysqli_query($conn, "SELECT COUNT(*) as total FROM datesheet WHERE school_id = $school_id AND shift = '$current_shift'");
$total_exams = mysqli_fetch_assoc($ds_q)['total'];

// 2. Marks Entered (Specific to Shift)
$res_q = mysqli_query($conn, "SELECT COUNT(*) as total FROM results WHERE school_id = $school_id AND shift = '$current_shift'");
$total_results = mysqli_fetch_assoc($res_q)['total'];

// 3. Toppers Identified (90% + in current Shift)
$top_q = mysqli_query($conn, "SELECT COUNT(*) as total FROM results WHERE school_id = $school_id AND shift = '$current_shift' AND (obtained_marks/total_marks*100) >= 90");
$total_toppers = mysqli_fetch_assoc($top_q)['total'];

// 4. Pending Results (Students in this shift who don't have results yet)
$pend_q = mysqli_query($conn, "SELECT COUNT(*) as total FROM students s 
                               LEFT JOIN results r ON s.id = r.student_id 
                               WHERE r.student_id IS NULL AND s.school_id = $school_id AND s.shift = '$current_shift'");
$total_pending = mysqli_fetch_assoc($pend_q)['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Exam Cell Dashboard | <?php echo ucfirst($current_shift); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 250px; padding: 20px; transition: 0.5s; }
        .exam-banner { 
            background: <?php echo $accent_gradient; ?>; 
            color: white; border-radius: 15px; padding: 35px; margin-bottom: 30px;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .stat-link { text-decoration: none; color: inherit; display: block; transition: 0.3s; }
        .stat-link:hover { transform: translateY(-5px); }
        .stat-box {
            background: white; border-radius: 15px; padding: 20px; text-align: center;
            border-left: 5px solid <?php echo $theme_color; ?>;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            height: 100%;
        }
        .service-card {
            background: white; border-radius: 12px; padding: 25px; text-align: center;
            text-decoration: none; color: #333; border: 1px solid #eee; transition: 0.3s;
            display: block; height: 100%;
        }
        .service-card:hover { 
            border-color: <?php echo $theme_color; ?>; 
            transform: translateY(-5px);
            color: <?php echo $theme_color; ?>;
        }
        .service-card i { font-size: 2.5rem; margin-bottom: 15px; opacity: 0.8; }
        .progress-bar-custom { background: <?php echo $theme_color; ?>; height: 8px; border-radius: 5px; }
        .badge-shift { background: rgba(255,255,255,0.2); padding: 5px 15px; border-radius: 20px; font-size: 0.9rem; }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <?php include 'header.php'; ?>

        <div class="exam-banner mt-3">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="badge-shift mb-2"><i class="fas fa-clock me-2"></i><?php echo strtoupper($current_shift); ?> SHIFT</div>
                    <h2 class="fw-bold">Exam Cell Control Room</h2>
                    <p class="opacity-75">Manage exams, results, and datesheets for the <?php echo $current_shift; ?> session.</p>
                </div>
                <div class="col-md-4 text-end">
                    <i class="fas fa-graduation-cap fa-5x opacity-25"></i>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <a href="view_results.php" class="stat-link">
                    <div class="stat-box">
                        <h6 class="text-muted text-uppercase small">Total Exams</h6>
                        <h2 class="fw-bold"><?php echo $total_exams; ?></h2>
                        <div class="progress mt-2" style="height: 5px;"><div class="progress-bar w-100 progress-bar-custom"></div></div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="view_marks_list.php" class="stat-link">
                    <div class="stat-box">
                        <h6 class="text-muted text-uppercase small">Marks Entered</h6>
                        <h2 class="fw-bold"><?php echo $total_results; ?></h2>
                        <div class="progress mt-2" style="height: 5px;"><div class="progress-bar w-75 progress-bar-custom" style="background:#fd7e14"></div></div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="toppers_list.php" class="stat-link">
                    <div class="stat-box">
                        <h6 class="text-muted text-uppercase small">Toppers (<?php echo $current_shift; ?>)</h6>
                        <h2 class="fw-bold"><?php echo $total_toppers; ?></h2>
                        <div class="progress mt-2" style="height: 5px;"><div class="progress-bar w-50 progress-bar-custom" style="background:#20c997"></div></div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="pending_marks_entry.php" class="stat-link">
                    <div class="stat-box">
                        <h6 class="text-muted text-uppercase small">Pending Results</h6>
                        <h2 class="fw-bold"><?php echo $total_pending; ?></h2>
                        <div class="progress mt-2" style="height: 5px;"><div class="progress-bar w-25 progress-bar-custom" style="background:#e74c3c"></div></div>
                    </div>
                </a>
            </div>
        </div>

        <h5 class="fw-bold mb-4"><i class="fas fa-layer-group me-2"></i>Exam Services</h5>
        <div class="row g-4">
            <?php if($role === 'admin' || $role === 'clerk'): ?>
            <div class="col-md-3">
                <a href="add_datesheet.php" class="service-card shadow-sm">
                    <i class="fas fa-calendar-alt text-primary"></i>
                    <h6>Date Sheet Manager</h6>
                </a>
            </div>
            <?php endif; ?>

            <div class="col-md-3">
                <a href="add_result.php" class="service-card shadow-sm">
                    <i class="fas fa-marker text-danger"></i>
                    <h6>Result Entry</h6>
                </a>
            </div>

            <div class="col-md-3">
                <a href="view_results.php" class="service-card shadow-sm">
                    <i class="fas fa-id-card-alt text-success"></i>
                    <h6>Report Cards</h6>
                </a>
            </div>

            <div class="col-md-3">
                <a href="toppers_list.php" class="service-card shadow-sm">
                    <i class="fas fa-trophy text-warning"></i>
                    <h6>Toppers List</h6>
                </a>
            </div>

            <?php if($role === 'admin'): ?>
            <div class="col-md-3">
                <a href="add_syllabus.php" class="service-card shadow-sm">
                    <i class="fas fa-book-reader text-info"></i>
                    <h6>Syllabus Manager</h6>
                </a>
            </div>
            <?php endif; ?>

            <div class="col-md-3">
                <a href="result_gazette.php" class="service-card shadow-sm">
                    <i class="fas fa-file-invoice text-dark"></i>
                    <h6>Class Gazette</h6>
                </a>
            </div>

            <div class="col-md-3">
                <a href="view_results.php" class="service-card shadow-sm">
                    <i class="fas fa-print text-muted"></i>
                    <h6>View Results</h6>
                </a>
            </div>

            <div class="col-md-3">
                <a href="award_list.php" class="service-card shadow-sm">
                    <i class="fas fa-list-ol text-secondary"></i>
                    <h6>Award List</h6>
                </a>
            </div>
        </div>
    </div>
</body>
</html>