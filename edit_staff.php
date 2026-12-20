<?php
session_start();
include 'db.php';

// 1. Session & Access Control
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
    $icon_bg = "#f0f4f8";
} elseif($current_school_id == 3) { 
    $theme_color = "#4a0404"; 
    $icon_bg = "#fdf2f2";
} else {
    $theme_color = "#1e3c72"; 
    $icon_bg = "#eef2ff";
}

if ($role === 'teacher') {
    die("<div class='container mt-5'><h3>Access Denied!</h3><p>Teachers ko staff records edit karne ki ijazat nahi hai.</p><a href='view_staff.php'>Back</a></div>");
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 2. Fetch Existing Data
$stmt = $conn->prepare("SELECT * FROM staff WHERE id = ? AND school_id = ? AND shift = ?");
$stmt->bind_param("iis", $id, $current_school_id, $current_shift);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    echo "<script>alert('Record not found or unauthorized access!'); window.location='view_staff.php';</script>";
    exit();
}

// 3. Update Logic
if(isset($_POST['update_staff']) && ($role === 'admin' || $role === 'clerk')) {
    $staff_name = mysqli_real_escape_string($conn, $_POST['staff_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $experty = mysqli_real_escape_string($conn, $_POST['experty']);
    $qualification = mysqli_real_escape_string($conn, $_POST['qualification']);
    
    $salary = ($role === 'admin') ? $_POST['salary'] : $data['salary'];
    $cnic = ($role === 'admin') ? $_POST['cnic'] : $data['cnic'];
    $designation = ($role === 'admin') ? $_POST['designation'] : $data['designation'];

    // --- PHOTO EDIT LOGIC ---
    $final_image = $data['image']; // Default purani pic
    if (isset($_FILES['staff_image']) && $_FILES['staff_image']['error'] == 0) {
        $target_dir = "uploads/";
        $file_ext = pathinfo($_FILES["staff_image"]["name"], PATHINFO_EXTENSION);
        $new_image_name = "staff_" . time() . "." . $file_ext;
        $target_file = $target_dir . $new_image_name;
        
        if (move_uploaded_file($_FILES["staff_image"]["tmp_name"], $target_file)) {
            $final_image = $new_image_name; // Nayi pic ka naam store karein
        }
    }

    $stmt_upd = $conn->prepare("UPDATE staff SET staff_name=?, father_name=?, cnic=?, designation=?, phone=?, salary=?, qualification=?, experty=?, joining_date=?, address=?, image=? WHERE id=? AND school_id=? AND shift=?");
    $stmt_upd->bind_param("sssssssssssiis", $staff_name, $_POST['father_name'], $cnic, $designation, $phone, $salary, $qualification, $experty, $_POST['joining_date'], $address, $final_image, $id, $current_school_id, $current_shift);
    
    if($stmt_upd->execute()) {
        echo "<script>alert('Staff Record Updated Successfully!'); window.location='view_staff.php';</script>";
    } else {
        echo "<script>alert('Error updating record.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Staff | IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap');
        body { background: #f0f2f5; font-family: 'Poppins', sans-serif; display: flex; margin: 0; }
        .main-content { margin-left: 240px; padding: 40px; width: calc(100% - 240px); display: flex; justify-content: center; }
        .form-card { background: white; border-radius: 20px; padding: 35px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); width: 100%; max-width: 850px; border: 1px solid rgba(0,0,0,0.05); position: relative; }
        .form-card::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 5px; background: <?php echo $theme_color; ?>; }
        .header-box { display: flex; align-items: center; margin-bottom: 30px; }
        .header-icon { background: <?php echo $icon_bg; ?>; color: <?php echo $theme_color; ?>; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; border-radius: 12px; font-size: 1.5rem; margin-right: 15px; }
        .header-text h4 { margin: 0; color: <?php echo $theme_color; ?>; font-weight: 600; }
        .form-label { font-size: 0.85rem; font-weight: 500; color: #334155; margin-bottom: 8px; }
        .form-control, .form-select { border-radius: 10px; border: 1px solid #e2e8f0; padding: 10px 15px; font-size: 0.9rem; background-color: #f8fafc; }
        .btn-update { background: <?php echo $theme_color; ?> !important; color: white !important; border: none; padding: 12px; border-radius: 12px; font-weight: 600; width: 100%; margin-top: 20px; transition: 0.3s; }
        .back-link { display: block; text-align: center; margin-top: 15px; color: #64748b; text-decoration: none; font-size: 0.85rem; }
        
        /* Current Photo Style */
        .current-photo-box { width: 120px; height: 120px; border-radius: 15px; overflow: hidden; border: 3px solid white; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin-bottom: 10px; }
        .current-photo-box img { width: 100%; height: 100%; object-fit: cover; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="form-card">
        <div class="header-box">
            <div class="header-icon"><i class="fa fa-user-pen"></i></div>
            <div class="header-text">
                <h4>Edit Staff Member (<?php echo strtoupper($current_shift); ?>)</h4>
                <p>Modify details for: <strong><?php echo htmlspecialchars($data['staff_name']); ?></strong></p>
            </div>
        </div>
        
        <form method="POST" enctype="multipart/form-data"> <div class="row g-4">
                <div class="col-md-12 d-flex align-items-center gap-4 border-bottom pb-4 mb-2">
                    <div class="current-photo-box">
                        <?php 
                            $pic = !empty($data['image']) ? "uploads/".$data['image'] : "https://ui-avatars.com/api/?name=".urlencode($data['staff_name']);
                        ?>
                        <img src="<?php echo $pic; ?>" id="imgPreview" alt="Staff">
                    </div>
                    <div class="flex-grow-1">
                        <label class="form-label text-primary font-weight-bold">Update Profile Photo</label>
                        <input type="file" name="staff_image" class="form-control" accept="image/*" onchange="preview(this)">
                        <small class="text-muted">Nayi pic select karein agar purani change karni hai.</small>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="staff_name" class="form-control" value="<?php echo htmlspecialchars($data['staff_name']); ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Father's Name</label>
                    <input type="text" name="father_name" class="form-control" value="<?php echo htmlspecialchars($data['father_name']); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">CNIC</label>
                    <input type="text" name="cnic" class="form-control" value="<?php echo htmlspecialchars($data['cnic']); ?>" <?php echo ($role !== 'admin') ? 'readonly' : ''; ?>>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Designation</label>
                    <select name="designation" class="form-select" <?php echo ($role !== 'admin') ? 'disabled' : ''; ?>>
                        <option value="Principal" <?php if($data['designation']=='Principal') echo 'selected'; ?>>Principal</option>
                        <option value="Teacher" <?php if($data['designation']=='Teacher') echo 'selected'; ?>>Teacher</option>
                        <option value="Accountant" <?php if($data['designation']=='Accountant') echo 'selected'; ?>>Accountant</option>
                        <option value="Admin" <?php if($data['designation']=='Admin') echo 'selected'; ?>>Admin</option>
                        <option value="Office Boy" <?php if($data['designation']=='Office Boy') echo 'selected'; ?>>Office Boy</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($data['phone']); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Monthly Salary</label>
                    <input type="number" name="salary" class="form-control" value="<?php echo htmlspecialchars($data['salary']); ?>" <?php echo ($role !== 'admin') ? 'readonly' : ''; ?>>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Qualification</label>
                    <input type="text" name="qualification" class="form-control" value="<?php echo htmlspecialchars($data['qualification'] ?? ''); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Experty</label>
                    <input type="text" name="experty" class="form-control" value="<?php echo htmlspecialchars($data['experty']); ?>">
                </div>
                <div class="col-md-12">
                    <label class="form-label">Joining Date</label>
                    <input type="date" name="joining_date" class="form-control" value="<?php echo htmlspecialchars($data['joining_date']); ?>">
                </div>
                <div class="col-md-12">
                    <label class="form-label">Residential Address</label>
                    <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($data['address']); ?></textarea>
                </div>
            </div>
            
            <button type="submit" name="update_staff" class="btn btn-update">
                <i class="fa fa-save me-2"></i> Update Staff Record
            </button>
            
            <a href="view_staff.php" class="back-link"><i class="fa fa-arrow-left me-1"></i> Return to Staff Directory</a>
        </form>
    </div>
</div>

<script>
    function preview(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('imgPreview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>

</body>
</html>