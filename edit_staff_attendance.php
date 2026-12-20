<?php
session_start();
include 'db.php';

// --- DATABASE AUTO-FIX (Taake Late/Leave save ho sake) ---
mysqli_query($conn, "ALTER TABLE staff_attendance MODIFY COLUMN status VARCHAR(50)");

// Access Control & Session Check
if (!isset($_SESSION['role']) || !isset($_SESSION['school_id']) || !isset($_SESSION['shift'])) { 
    header("Location: login.php"); 
    exit(); 
}

$role = strtolower($_SESSION['role']);
$current_school_id = $_SESSION['school_id'];
$current_shift = $_SESSION['shift'];

// --- EXACT COLOR LOGIC ---
if($current_school_id == 2) { 
    $theme_color = "#32445a"; 
    $btn_color = "#3498db";   
} elseif($current_school_id == 3) { 
    $theme_color = "#4a0404"; 
    $btn_color = "#800000";   
} else { 
    $theme_color = "#1e3c72"; 
    $btn_color = "#1e3c72";
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch existing record
$stmt = $conn->prepare("SELECT * FROM staff_attendance WHERE id = ? AND school_id = ? AND shift = ?");
$stmt->bind_param("iis", $id, $current_school_id, $current_shift);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    echo "<script>alert('Record nahi mila!'); window.location.href='staff_attendance_report.php';</script>";
    exit();
}

// Update Logic
if(isset($_POST['update_record']) && ($role === 'admin' || $role === 'clerk')) {
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Status ko update karne ki query
    $update_stmt = $conn->prepare("UPDATE staff_attendance SET status=? WHERE id=? AND school_id=? AND shift=?");
    $update_stmt->bind_param("siis", $status, $id, $current_school_id, $current_shift);
    
    if($update_stmt->execute()) {
        echo "<script>alert('Attendance updated to " . $status . "!'); window.location.href='staff_attendance_report.php';</script>";
    } else {
        echo "<script>alert('Error updating record.');</script>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Attendance | IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap');
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .edit-card { background: white; border-radius: 16px; padding: 40px; box-shadow: 0 8px 24px rgba(0,0,0,0.08); width: 100%; max-width: 450px; position: relative; overflow: hidden; }
        .edit-card::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 5px; background: <?php echo $theme_color; ?>; }
        .card-title { font-weight: 600; color: #1e293b; margin-bottom: 25px; border-bottom: 2px solid #f1f5f9; padding-bottom: 15px; }
        .form-label { font-weight: 500; color: #64748b; margin-bottom: 8px; }
        .form-control, .form-select { border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 12px; }
        .btn-update { background: <?php echo $btn_color; ?> !important; color: white !important; padding: 12px; border-radius: 10px; font-weight: 600; border: none; }
        .btn-update:hover { opacity: 0.9; transform: translateY(-1px); }
        .btn-back { color: #64748b; font-weight: 500; text-decoration: none; display: block; text-align: center; margin-top: 15px; }
    </style>
</head>
<body>

<div class="edit-card">
    <h4 class="card-title text-center"><i class="fa fa-user-edit me-2"></i> Update Attendance</h4>
    
    <div class="text-center mb-3">
        <span class="badge bg-light text-dark border"><?php echo strtoupper($current_shift); ?> SHIFT</span>
    </div>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Staff Name</label>
            <input type="text" class="form-control" value="<?php echo htmlspecialchars($data['staff_name']); ?>" disabled>
        </div>
        
        <div class="mb-4">
            <label class="form-label">Select Status</label>
            <select name="status" class="form-select" required>
                <option value="Present" <?php if($data['status']=='Present') echo 'selected'; ?>>Present</option>
                <option value="Absent" <?php if($data['status']=='Absent') echo 'selected'; ?>>Absent</option>
                <option value="Leave" <?php if($data['status']=='Leave') echo 'selected'; ?>>Leave</option>
                <option value="Late" <?php if($data['status']=='Late') echo 'selected'; ?>>Late</option>
                <option value="Half Leave" <?php if($data['status']=='Half Leave') echo 'selected'; ?>>Half Leave</option>
            </select>
        </div>

        <?php if($role === 'admin' || $role === 'clerk'): ?>
            <button type="submit" name="update_record" class="btn btn-update w-100 shadow-sm">Save Changes</button>
        <?php endif; ?>
        
        <a href="staff_attendance_report.php" class="btn-back"><i class="fa fa-arrow-left me-1"></i> Back to Report</a>
    </form>
</div>

</body>
</html>