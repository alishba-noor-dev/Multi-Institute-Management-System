<?php
session_start();
include 'db.php';

// Role check - Ensure user is logged in
if (!isset($_SESSION['role']) || !isset($_SESSION['shift'])) {
    header("Location: login.php");
    exit();
}

// Current School and Shift check from session
$current_school_id = isset($_SESSION['school_id']) ? $_SESSION['school_id'] : 1;
$current_shift = $_SESSION['shift'];
$user_role = $_SESSION['role'];

$message = "";
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// --- ATTENDANCE SAVE LOGIC ---
if (isset($_POST['save_attendance'])) {
    // Only Admin and Teacher can save/update attendance
    if ($user_role == 'admin' || $user_role == 'teacher') {
        $attendance_date = $_POST['attendance_date'];
        $status_array = $_POST['status']; 

        foreach ($status_array as $name => $status) {
            // Check if record already exists for THIS school and THIS shift
            $name_esc = mysqli_real_escape_string($conn, $name);
            $check = mysqli_query($conn, "SELECT id FROM attendance WHERE student_name = '$name_esc' AND date = '$attendance_date' AND school_id = '$current_school_id' AND shift = '$current_shift'");
            
            if (mysqli_num_rows($check) > 0) {
                // Update existing record
                mysqli_query($conn, "UPDATE attendance SET status = '$status' WHERE student_name = '$name_esc' AND date = '$attendance_date' AND school_id = '$current_school_id' AND shift = '$current_shift'");
            } else {
                // Insert new record
                mysqli_query($conn, "INSERT INTO attendance (student_name, date, status, school_id, shift) VALUES ('$name_esc', '$attendance_date', '$status', '$current_school_id', '$current_shift')");
            }
        }
        $message = "<div class='alert alert-success border-0 shadow-sm'>✅ Attendance for $attendance_date ($current_shift) updated successfully!</div>";
    }
}

// --- DATA FETCHING (Filtered by School and Shift) ---
// Sirf wohi students ayenge jo is school aur is shift ke hain
$students = mysqli_query($conn, "SELECT name FROM students WHERE school_id = '$current_school_id' AND shift = '$current_shift' ORDER BY name ASC");

// --- DESIGN THEME LOGIC (Aapka existing design) ---
$theme_color = "#1e3c72"; 
$btn_color = "#0d6efd";

if($current_school_id == 2) { 
    $theme_color = "#243b55"; 
    $btn_color = "#3498db";
} elseif($current_school_id == 3) { 
    $theme_color = "#4a0404"; 
    $btn_color = "#800000"; 
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Mark Attendance | IMS Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600&display=swap');
        body { font-family: 'Outfit', sans-serif; background: #f0f2f5; display: flex; margin: 0; }
        .sidebar { height: 100vh; width: 250px; position: fixed; background: <?php echo $theme_color; ?> !important; color: white; padding-top: 20px; z-index: 1000; transition: 0.4s; }
        .sidebar a { padding: 12px 25px; text-decoration: none; color: rgba(255,255,255,0.8); display: block; transition: 0.3s; }
        .sidebar a:hover { background: rgba(255,255,255,0.1); color: white; border-left: 4px solid #fff; }
        .main-content { margin-left: 250px; width: calc(100% - 250px); padding: 40px; }
        .attendance-card { border: none; border-radius: 20px; background: #fff; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; }
        .card-header-blue { background: <?php echo $theme_color; ?> !important; padding: 25px; color: white; display: flex; justify-content: space-between; align-items: center; transition: 0.4s; }
        .btn-save-custom { background: <?php echo $btn_color; ?> !important; color: white !important; border: none; transition: 0.3s; }
        .btn-save-custom:hover { opacity: 0.9; transform: scale(1.05); }
        .btn-report { background: #ffc107; color: #000 !important; font-weight: 600; border-radius: 8px; padding: 8px 15px; text-decoration: none; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .bg-present { background: #dcfce7; color: #166534; }
        .bg-absent { background: #fee2e2; color: #991b1b; }
        .bg-leave { background: #fef9c3; color: #854d0e; }
        .bg-late { background: #ffedd5; color: #9a3412; }
        .bg-halfleave { background: #e0f2fe; color: #0369a1; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="text-center mb-4">
        <h4>IMS <?php echo strtoupper($user_role); ?></h4>
        <p class="small text-white-50"><?php echo $current_shift; ?> Shift</p>
        <hr class="mx-3 text-white-50">
    </div>
    <a href="index.php"><i class="fa-solid fa-house me-2"></i> Dashboard</a>
    <a href="view_students.php"><i class="fa-solid fa-users me-2"></i> View Students</a>
    <a href="add_attendance.php" style="background:rgba(255,255,255,0.1); border-left:4px solid #fff;"><i class="fa-solid fa-calendar-check me-2"></i> Attendance</a>
</div>

<div class="main-content">
    <div class="card attendance-card">
        <div class="card-header-blue">
            <h4 class="mb-0"><i class="fa-solid fa-user-check me-2"></i> Mark Attendance (<?php echo $current_shift; ?>)</h4>
            <a href="attendance_report.php" class="btn-report">Full Monthly Report</a>
        </div>
        <div class="card-body p-4">
            <?php echo $message; ?>
            <form method="POST">
                <input type="hidden" name="attendance_date" value="<?php echo $date; ?>">
                <div class="row mb-4 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Select Date</label>
                        <input type="date" class="form-control" value="<?php echo $date; ?>" onchange="location.href='?date='+this.value">
                    </div>
                    <div class="col-md-4 ms-auto">
                        <label class="form-label fw-bold text-primary">Quick Search Student</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fa fa-search text-muted"></i></span>
                            <input type="text" id="studentSearchInput" class="form-control" placeholder="Type student name...">
                        </div>
                    </div>
                </div>

                <table class="table align-middle" id="studentTable">
                    <thead class="table-light">
                        <tr>
                            <th>Student Name</th>
                            <th>Current Status</th>
                            <th class="text-end">Mark Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($students)): 
                            $name = $row['name'];
                            $name_esc = mysqli_real_escape_string($conn, $name);
                            // Only fetch attendance record for the current school and shift
                            $q = mysqli_query($conn, "SELECT status FROM attendance WHERE student_name = '$name_esc' AND date = '$date' AND school_id = '$current_school_id' AND shift = '$current_shift'");
                            $data = mysqli_fetch_assoc($q);
                            $status = $data['status'] ?? "Not Marked";
                        ?>
                        <tr>
                            <td><strong><?php echo $name; ?></strong></td>
                            <td>
                                <?php 
                                    $badge_class = 'bg-secondary text-white';
                                    if($status == 'Present') $badge_class = 'bg-present';
                                    elseif($status == 'Absent') $badge_class = 'bg-absent';
                                    elseif($status == 'Leave') $badge_class = 'bg-leave';
                                    elseif($status == 'Late') $badge_class = 'bg-late';
                                    elseif($status == 'Half Leave') $badge_class = 'bg-halfleave';
                                ?>
                                <span class="status-badge <?php echo $badge_class; ?>">
                                    <?php echo $status; ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <select name="status[<?php echo $name; ?>]" class="form-select d-inline-block" style="width: 140px;" 
                                    <?php echo ($user_role == 'clerk') ? 'disabled' : ''; ?>>
                                    <option value="Present" <?php if($status=='Present') echo 'selected'; ?>>Present</option>
                                    <option value="Absent" <?php if($status=='Absent') echo 'selected'; ?>>Absent</option>
                                    <option value="Leave" <?php if($status=='Leave') echo 'selected'; ?>>Leave</option>
                                    <option value="Half Leave" <?php if($status=='Half Leave') echo 'selected'; ?>>Half Leave</option>
                                    <option value="Late" <?php if($status=='Late') echo 'selected'; ?>>Late</option>
                                </select>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <?php if ($user_role == 'admin' || $user_role == 'teacher'): ?>
                <div class="text-center mt-4">
                    <button type="submit" name="save_attendance" class="btn btn-save-custom px-5 py-2 rounded-pill shadow-sm">Save Attendance</button>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('studentSearchInput').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('#studentTable tbody tr');
    rows.forEach(row => {
        let studentName = row.querySelector('td strong').innerText.toLowerCase();
        row.style.display = studentName.includes(filter) ? '' : 'none';
    });
});
</script>
</body>
</html>