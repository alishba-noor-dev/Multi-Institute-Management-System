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
    $hover_color = "#243343";
} elseif($current_school_id == 3) { 
    $theme_color = "#4a0404"; 
    $hover_color = "#350303";
} else {
    $theme_color = "#1e3c72"; 
    $hover_color = "#2a5298";
}

if ($role === 'teacher') {
    die("<script>alert('Access Denied! Teachers cannot edit student records.'); window.location='view_students.php';</script>");
}

if(isset($_GET['id'])){
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $query = mysqli_query($conn, "SELECT * FROM students WHERE id='$id' AND school_id='$current_school_id' AND shift='$current_shift'");
    $student = mysqli_fetch_assoc($query);
    
    if(!$student) {
        die("<script>alert('Student Not Found!'); window.location='view_students.php';</script>");
    }
}

$teacher_list = mysqli_query($conn, "SELECT id, staff_name FROM staff WHERE school_id = '$current_school_id' AND shift = '$current_shift'");

// Update Student
if(isset($_POST['update']) && ($role === 'admin' || $role === 'clerk')){
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $father = mysqli_real_escape_string($conn, $_POST['father_name']);
    $class = mysqli_real_escape_string($conn, $_POST['class']);
    $mobile = mysqli_real_escape_string($conn, $_POST['mobile']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $staff_id = mysqli_real_escape_string($conn, $_POST['staff_id']);
    $date = $_POST['admission_date'];
    $adm_fee = $_POST['admission_fee'];
    $mon_fee = $_POST['monthly_fee'];
    $total_fee = $adm_fee + $mon_fee;

    // --- MINI BANK LOGIC: ADMISSION FEE ADJUSTMENT ---
    $old_adm_fee = $student['admission_fee'];
    if ($adm_fee != $old_adm_fee) {
        $difference = $adm_fee - $old_adm_fee;
        $today = date('Y-m-d');
        // Agar nayi fee zyada hai to Income, agar kam hai to Expense
        $type = ($difference > 0) ? 'Income' : 'Expense';
        $abs_diff = abs($difference);
        $bank_desc = "Admission Fee Adjusted for: " . $name;
        
        $bank_sql = "INSERT INTO bank_transactions (school_id, shift, type, amount, description, date) 
                     VALUES ('$current_school_id', '$current_shift', '$type', '$abs_diff', '$bank_desc', '$today')";
        mysqli_query($conn, $bank_sql);
    }

    $photo_name = $student['photo']; 
    if(isset($_FILES['new_photo']['name']) && $_FILES['new_photo']['name'] != ""){
        $target_dir = "uploads/";
        $extension = pathinfo($_FILES["new_photo"]["name"], PATHINFO_EXTENSION);
        $photo_name = "STU_" . time() . "." . $extension;
        $target_file = $target_dir . $photo_name;

        if(move_uploaded_file($_FILES["new_photo"]["tmp_name"], $target_file)){
            if(!empty($student['photo']) && file_exists($target_dir . $student['photo'])){
                unlink($target_dir . $student['photo']);
            }
        }
    }

    $update_query = "UPDATE students SET 
        name='$name', father_name='$father', class='$class', mobile='$mobile',
        address='$address', staff_id='$staff_id', admission_date='$date', 
        admission_fee='$adm_fee', monthly_fee='$mon_fee', fee_amount='$total_fee', 
        photo='$photo_name' 
        WHERE id='$id' AND school_id='$current_school_id' AND shift='$current_shift'";

    if(mysqli_query($conn, $update_query)){
        echo "<script>alert('Student Profile Updated & Bank Adjusted!'); window.location='view_students.php';</script>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Student | IMS Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600&display=swap');
        body { font-family: 'Outfit', sans-serif; background: #f4f6fb; }
        .main-wrapper { margin-left: 250px; padding: 40px; }
        .student-card { background: #ffffff; border-radius: 15px; max-width: 600px; margin: auto; box-shadow: 0 8px 30px rgba(0,0,0,0.05); border: none; }
        .card-header-gradient { background: <?php echo $theme_color; ?>; padding: 15px 25px; color: white; border-radius: 15px 15px 0 0; display: flex; align-items: center; justify-content: space-between; }
        .header-logo { width: 50px; height: 50px; object-fit: contain; }
        .card-body { padding: 30px; }
        .form-label { font-weight: 600; color: #444; font-size: 0.85rem; margin-bottom: 5px; }
        .form-control, .form-select { border-radius: 10px; padding: 10px; border: 1px solid #dee2e6; background-color: #f8f9fa; transition: 0.3s; }
        .form-control:focus, .form-select:focus { background-color: #fff; border-color: <?php echo $theme_color; ?>; box-shadow: none; }
        .current-photo-preview { width: 80px; height: 80px; border-radius: 12px; object-fit: cover; border: 2px solid <?php echo $theme_color; ?>; margin-bottom: 10px; }
        .btn-save { background: <?php echo $theme_color; ?>; border: none; padding: 12px 30px; border-radius: 10px; color: white; font-weight: 600; width: 100%; transition: 0.3s; }
        .btn-save:hover { background: <?php echo $hover_color; ?>; transform: translateY(-2px); }
        .text-primary { color: <?php echo $theme_color; ?> !important; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-wrapper">
    <div class="card student-card">
        <div class="card-header-gradient">
            <img src="img.jpg" class="header-logo" alt="Logo">
            <h5 class="m-0 fw-bold">Edit Student (<?php echo ucfirst($current_shift); ?>)</h5>
            <img src="img2.jpg" class="header-logo" alt="Flag">
        </div>
        
        <div class="card-body">
            <div class="text-center mb-4">
                <?php if(!empty($student['photo'])): ?>
                    <img src="uploads/<?php echo $student['photo']; ?>" class="current-photo-preview" id="preview">
                <?php else: ?>
                    <div class="current-photo-preview d-inline-flex align-items-center justify-content-center bg-light">
                        <i class="fa fa-user fa-2x text-muted"></i>
                    </div>
                <?php endif; ?>
                <p class="small text-muted mt-1">Current Photo</p>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label text-primary"><i class="fa fa-camera me-1"></i> Update Photo</label>
                        <input type="file" name="new_photo" class="form-control" accept="image/*" onchange="previewImage(this)">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($student['name']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Father's Name</label>
                        <input type="text" name="father_name" class="form-control" value="<?php echo htmlspecialchars($student['father_name']); ?>" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label text-primary"><i class="fa fa-chalkboard-teacher me-1"></i> Assigned Teacher</label>
                        <select name="staff_id" class="form-select" required>
                            <option value="">Select Teacher</option>
                            <?php while($t = mysqli_fetch_assoc($teacher_list)): ?>
                                <option value="<?php echo $t['id']; ?>" <?php echo ($student['staff_id'] == $t['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($t['staff_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Class</label>
                        <input type="text" name="class" class="form-control" value="<?php echo htmlspecialchars($student['class']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Mobile</label>
                        <input type="text" name="mobile" class="form-control" value="<?php echo htmlspecialchars($student['mobile']); ?>">
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Admission Fee</label>
                        <input type="number" id="adm" name="admission_fee" class="form-control" oninput="calc()" value="<?php echo $student['admission_fee']; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Monthly Fee</label>
                        <input type="number" id="mon" name="monthly_fee" class="form-control" oninput="calc()" value="<?php echo $student['monthly_fee']; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Total Fee</label>
                        <input type="number" id="total" class="form-control" readonly value="<?php echo $student['fee_amount']; ?>" style="background:#e9ecef;">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Admission Date</label>
                        <input type="date" name="admission_date" class="form-control" value="<?php echo $student['admission_date']; ?>">
                    </div>
                    
                    <div class="col-12">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($student['address']); ?></textarea>
                    </div>
                </div>
                
                <div class="mt-4">
                    <button type="submit" name="update" class="btn btn-save">
                        <i class="fa fa-save me-1"></i> Save Changes
                    </button>
                    <div class="text-center mt-3">
                        <a href="student_dashboard.php" class="text-decoration-none text-muted small">Go Back</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function calc() {
    let adm = parseFloat(document.getElementById('adm').value) || 0;
    let mon = parseFloat(document.getElementById('mon').value) || 0;
    document.getElementById('total').value = adm + mon;
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

</body>
</html>