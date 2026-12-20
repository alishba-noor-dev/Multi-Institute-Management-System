<?php
session_start();
include 'db.php';

// Access Control Logic - Shift & Role check
if (!isset($_SESSION['role']) || !isset($_SESSION['shift'])) {
    header("Location: login.php");
    exit();
}

// Multi-School & Shift Logic
$current_school_id = isset($_SESSION['school_id']) ? $_SESSION['school_id'] : 1;
$current_shift = $_SESSION['shift'];
$user_role = $_SESSION['role'];

// Clerk ka access block (Strictly Restricted)
if ($user_role == 'clerk') {
    die("<div style='text-align:center; margin-top:50px; font-family:sans-serif;'>
            <h1 style='color:#e94560;'>🚫 Access Denied</h1>
            <p>Clerk role ke paas Datesheet manage karne ki authority nahi hai.</p>
            <a href='index.php'>Back to Dashboard</a>
         </div>");
}

// --- DYNAMIC DESIGN LOGIC (Matching Sidebar) ---
$sidebar_bg = "linear-gradient(180deg, #1e3c72 0%, #2a5298 100%)"; 
$btn_color = "#0d6efd"; 
$heading_color = "#1e3c72";

if($current_school_id == 2) { 
    $sidebar_bg = "linear-gradient(180deg, #243b55 0%, #34495e 100%)"; 
    $btn_color = "#3498db";
    $heading_color = "#2c3e50";
} 
elseif($current_school_id == 3) { 
    $sidebar_bg = "linear-gradient(180deg, #4a0404 0%, #800000 100%)"; 
    $btn_color = "#800000"; 
    $heading_color = "#4a0404";
}

$message = "";
// Save Logic: Sirf ADMIN hi save kar sakta hai
if (isset($_POST['save_datesheet']) && $user_role == 'admin') {
    if (isset($_POST['class']) && is_array($_POST['class'])) {
        $classes = $_POST['class'];
        $subjects = $_POST['subject'];
        $dates = $_POST['exam_date'];
        $times = $_POST['exam_time'];

        $success = true;
        for ($i = 0; $i < count($classes); $i++) {
            $c = mysqli_real_escape_string($conn, $classes[$i]);
            $s = mysqli_real_escape_string($conn, $subjects[$i]);
            $d = mysqli_real_escape_string($conn, $dates[$i]);
            $t = mysqli_real_escape_string($conn, $times[$i]);

            // Insert with school_id AND shift
            $sql = "INSERT INTO datesheet (class, subject, exam_date, exam_time, school_id, shift) 
                    VALUES ('$c', '$s', '$d', '$t', '$current_school_id', '$current_shift')";
            if (!mysqli_query($conn, $sql)) { $success = false; }
        }
        if ($success) { 
            $message = "<div class='alert alert-success border-0 shadow-sm'>✅ Datesheet for $current_shift Shift added successfully!</div>"; 
        }
    } else {
        $message = "<div class='alert alert-warning border-0 shadow-sm'>⚠️ Please add at least one row.</div>";
    }
}

function getClassOptions() {
    $options = "";
    $classes = ['1st', '2nd', '3rd', '4th', '5th', '6th', '7th', '8th', '9th', '10th', '11th', '12th', '13th', '14th'];
    foreach($classes as $c){ $options .= "<option value='$c'>$c</option>"; }
    return $options;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Datesheet | IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap');
        body { background:#f4f6fb; font-family: 'Poppins', sans-serif; display: flex; margin: 0; }
        .sidebar { height: 100vh; width: 250px; position: fixed; background: <?php echo $sidebar_bg; ?> !important; color: white; padding-top: 20px; transition: 0.4s ease; z-index: 1000; }
        .sidebar a { padding: 12px 25px; text-decoration: none; color: rgba(255,255,255,0.8); display: block; transition: 0.3s; }
        .sidebar a:hover { background: rgba(255,255,255,0.1); color: white; border-left: 4px solid #fff; }
        .main { margin-left: 250px; padding: 40px; width: 100%; }
        .form-card { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .btn-view { background: #ffc107; color: black !important; font-weight: 600; text-decoration: none; padding: 10px 20px; border-radius: 10px; }
        .row-group { border-bottom: 1px solid #eee; padding-bottom: 15px; margin-bottom: 15px; }
        .btn-primary { background-color: <?php echo $btn_color; ?> !important; border-color: <?php echo $btn_color; ?> !important; border-radius: 10px; }
        h3 { color: <?php echo $heading_color; ?> !important; transition: 0.4s; font-weight: 700; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="text-center mb-4">
        <h4>IMS <?php echo strtoupper($user_role); ?></h4>
        <p class="small text-white-50"><?php echo $current_shift; ?> Shift</p>
        <hr class="text-white-50 mx-3">
    </div>
    <a href="index.php"><i class="fa-solid fa-house me-2"></i> Dashboard</a>
    <a href="add_datesheet.php" style="background:rgba(255,255,255,0.1); border-left:4px solid #fff;"><i class="fa-solid fa-calendar-days me-2"></i> Add Datesheet</a>
    <a href="view_datesheet.php"><i class="fa-solid fa-eye me-2"></i> View Datesheet</a>
</div>

<div class="main">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>📅 Exam Datesheet (<?php echo $current_shift; ?>)</h3>
        <a href="view_datesheet.php" class="btn-view shadow-sm">View Full Datesheet</a>
    </div>

    <div class="form-card">
        <?php echo $message; ?>
        <form method="POST">
            <fieldset <?php echo ($user_role !== 'admin') ? 'disabled' : ''; ?>>
                <div id="input-rows">
                    <div class="row g-2 align-items-end row-group">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Class</label>
                            <select name="class[]" class="form-select" required>
                                <option value="">Select Class...</option>
                                <?php echo getClassOptions(); ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Subject</label>
                            <input type="text" name="subject[]" class="form-control" placeholder="Subject" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Date</label>
                            <input type="date" name="exam_date[]" class="form-control" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold">Time</label>
                            <input type="text" name="exam_time[]" class="form-control" placeholder="09:00 AM" required>
                        </div>
                        <div class="col-md-1">
                            <?php if($user_role == 'admin'): ?>
                                <button type="button" class="btn btn-success w-100" onclick="addRow()"><i class="fa fa-plus"></i></button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </fieldset>

            <?php if ($user_role == 'admin'): ?>
                <div class="text-end mt-3">
                    <button type="submit" name="save_datesheet" class="btn btn-primary px-5 py-2 shadow-sm">Save All Entries</button>
                </div>
            <?php elseif($user_role == 'teacher'): ?>
                <div class="alert alert-info mt-3 py-2" style="font-size: 0.9rem;">
                    <i class="fa fa-info-circle me-1"></i> Teachers can only view and suggest changes, only Admin can save.
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
function addRow() {
    const div = document.createElement('div');
    div.className = 'row g-2 align-items-end row-group';
    div.innerHTML = `
        <div class="col-md-3"><select name="class[]" class="form-select" required><option value="">Select Class...</option><?php echo getClassOptions(); ?></select></div>
        <div class="col-md-3"><input type="text" name="subject[]" class="form-control" placeholder="Subject" required></div>
        <div class="col-md-3"><input type="date" name="exam_date[]" class="form-control" required></div>
        <div class="col-md-2"><input type="text" name="exam_time[]" class="form-control" placeholder="09:00 AM" required></div>
        <div class="col-md-1"><button type="button" class="btn btn-danger w-100" onclick="this.parentElement.parentElement.remove()"><i class="fa fa-trash"></i></button></div>
    `;
    document.getElementById('input-rows').appendChild(div);
}
</script>
</body>
</html>