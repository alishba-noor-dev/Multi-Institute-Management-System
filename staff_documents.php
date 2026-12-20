<?php
session_start();
include 'db.php';
include 'check_access.php';

$current_school_id = $_SESSION['school_id'] ?? 1;
$user_role = strtolower(trim($_SESSION['role']));
$user_shift = $_SESSION['shift'] ?? 'Morning';
$user_staff_id = $_SESSION['staff_id'] ?? 0;

// --- DYNAMIC COLOR LOGIC ---
if($current_school_id == 2) {
    $theme_color = "#32445a"; // Iqra
} elseif($current_school_id == 3) {
    $theme_color = "#800000"; // Presoft
} else {
    $theme_color = "#0dcaf0"; // Shahzad / Default Info
}

if (isset($_POST['upload_all'])) {
    $staff_id = mysqli_real_escape_string($conn, $_POST['staff_id']);
    
    $docs_to_upload = [
        'CNIC Front' => 'cnic_front',
        'CNIC Back' => 'cnic_back',
        'B-Form' => 'b_form',
        'Domicile' => 'domicile',
        'Matric Result' => 'matric_res',
        'FSc Result' => 'fsc_res',
        'Degree' => 'degree'
    ];

    $success_count = 0;
    if (!is_dir('uploads')) { mkdir('uploads', 0777, true); }

    foreach ($docs_to_upload as $label => $input_name) {
        if (!empty($_FILES[$input_name]['name'])) {
            $ext = pathinfo($_FILES[$input_name]['name'], PATHINFO_EXTENSION);
            $file_name = time() . "_" . $input_name . "_" . $staff_id . "." . $ext;
            $target = "uploads/" . $file_name;

            if (move_uploaded_file($_FILES[$input_name]['tmp_name'], $target)) {
                // Documents table mein entry
                mysqli_query($conn, "INSERT INTO staff_documents (staff_id, doc_name, doc_file) VALUES ($staff_id, '$label', '$file_name')");
                $success_count++;
            }
        }
    }
    
    if($success_count > 0) {
        $msg = "$success_count Documents saved successfully for this teacher!";
    }
}

// --- SHIFT & ROLE BASED STAFF LIST ---
$staff_query = "SELECT id, staff_name FROM staff WHERE school_id = $current_school_id";

if ($user_role === 'teacher') {
    // Teacher sirf apne documents ki field dekh sake
    $staff_query .= " AND id = $user_staff_id";
} elseif ($user_role !== 'admin' && $user_shift !== 'Both') {
    // Clerk ko sirf apni shift ka staff dikhao (Morning or Evening)
    $staff_query .= " AND (shift = '$user_shift' OR shift = 'Both')";
}

$staff_query .= " ORDER BY staff_name ASC";
$staff_list = mysqli_query($conn, $staff_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All-in-One Staff Upload</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7fa; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 250px; padding: 30px; }
        .doc-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
        .upload-item { border: 1px solid #eef2f7; padding: 15px; border-radius: 10px; background: #fafbfc; transition: 0.3s; }
        .upload-item:hover { border-color: <?php echo $theme_color; ?>; background: #fff; }
        .form-label { font-weight: 600; font-size: 0.9rem; color: #555; }
        .preview-box { width: 100%; height: 100px; background: #eee; border-radius: 5px; margin-top: 5px; object-fit: cover; display: none; }
        
        .text-info { color: <?php echo $theme_color; ?> !important; }
        .btn-info { background-color: <?php echo $theme_color; ?> !important; border-color: <?php echo $theme_color; ?> !important; }
        .text-primary { color: <?php echo $theme_color; ?> !important; }
        
        @media (max-width: 768px) {
            .main-content { margin-left: 0; padding: 15px; }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-info m-0">
                <i class="fas fa-file-medical me-2"></i>Staff Document Kit 
                <small style="font-size: 14px; color: #666;">(<?php echo $user_shift; ?> Shift)</small>
            </h2>
            <a href="view_documents.php" class="btn btn-info text-white rounded-pill px-4 shadow-sm">View Archive</a>
        </div>

        <?php if(isset($msg)) echo "<div class='alert alert-success shadow-sm border-0'><i class='fas fa-check-circle me-2'></i>$msg</div>"; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="doc-card mb-4">
                <label class="form-label text-primary h5 mb-3">Step 1: Select Teacher</label>
                <select name="staff_id" class="form-select form-select-lg shadow-sm mb-4" required>
                    <?php if(mysqli_num_rows($staff_list) > 1): ?>
                        <option value="">-- Click to Select Staff Member --</option>
                    <?php endif; ?>
                    
                    <?php while($s = mysqli_fetch_assoc($staff_list)): ?>
                        <option value='<?php echo $s['id']; ?>'><?php echo htmlspecialchars($s['staff_name']); ?></option>
                    <?php endwhile; ?>
                </select>

                <label class="form-label text-primary h5 mb-3">Step 2: Attach All Documents</label>
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="upload-item">
                            <label class="form-label">CNIC Front Side</label>
                            <input type="file" name="cnic_front" class="form-control form-control-sm" accept="image/*" onchange="showPreview(this)">
                            <img class="preview-box" alt="preview">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="upload-item">
                            <label class="form-label">CNIC Back Side</label>
                            <input type="file" name="cnic_back" class="form-control form-control-sm" accept="image/*" onchange="showPreview(this)">
                            <img class="preview-box" alt="preview">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="upload-item">
                            <label class="form-label">B-Form / Birth Cert</label>
                            <input type="file" name="b_form" class="form-control form-control-sm" accept="image/*" onchange="showPreview(this)">
                            <img class="preview-box" alt="preview">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="upload-item">
                            <label class="form-label">Domicile Certificate</label>
                            <input type="file" name="domicile" class="form-control form-control-sm" accept="image/*" onchange="showPreview(this)">
                            <img class="preview-box" alt="preview">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="upload-item">
                            <label class="form-label">Matric Result Card</label>
                            <input type="file" name="matric_res" class="form-control form-control-sm" accept="image/*" onchange="showPreview(this)">
                            <img class="preview-box" alt="preview">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="upload-item">
                            <label class="form-label">FSc / Inter Result</label>
                            <input type="file" name="fsc_res" class="form-control form-control-sm" accept="image/*" onchange="showPreview(this)">
                            <img class="preview-box" alt="preview">
                        </div>
                    </div>
                </div>

                <div class="text-center mt-5">
                    <button type="submit" name="upload_all" class="btn btn-info btn-lg text-white px-5 shadow rounded-pill">
                        <i class="fas fa-save me-2"></i> Save All Documents Now
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function showPreview(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        var preview = input.nextElementSibling;
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

</body>
</html>