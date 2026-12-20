<?php
error_reporting(E_ALL);
session_start();
include 'check_access.php';
// STRICT ROLE: News update karne ka ikhtiyar sirf Admin ke paas hona chaye
checkRole(['admin']); 
include 'db.php';

// --- DATA SEGREGATION LOGIC ---
$school_id = $_SESSION['school_id'] ?? 1;
$current_shift = $_SESSION['shift'] ?? 'Morning'; // Shift wise filter

// --- DYNAMIC COLOR LOGIC ---
if($school_id == 2) {
    $theme_primary = "#243b55"; // IQRA SCHOOL - Navy
} elseif($school_id == 3) {
    $theme_primary = "#4a0404"; // PRESOFT - Maroon
} else {
    $theme_primary = "#1e3c72"; // SHAHZAD - Original Blue
}

// News Update Logic: School ID aur Shift ke sath insert hoga
if (isset($_POST['update_news'])) {
    $news_text = mysqli_real_escape_string($conn, $_POST['news_text']);
    // 'shift' column ka izafa kiya gaya hai query mein
    $query = "INSERT INTO notices (notice_text, school_id, shift, created_at) 
              VALUES ('$news_text', '$school_id', '$current_shift', NOW())";
    
    if(mysqli_query($conn, $query)) {
        $msg = "<div class='alert' style='background: #d4edda; color: #155724; border-radius: 10px;'>
                <i class='fas fa-check-circle me-2'></i> Notice Board updated successfully for $current_shift shift!
                </div>";
    } else {
        $msg = "<div class='alert alert-danger'>Error: " . mysqli_error($conn) . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Website - IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        body { background-color: #f0f2f5; font-family: 'Inter', sans-serif; }
        
        .sidebar { background: <?php echo $theme_primary; ?> !important; }
        .main-content { margin-left: 260px; padding: 25px; }
        .card { border-radius: 15px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        
        .text-dynamic { color: <?php echo $theme_primary; ?> !important; }
        
        .btn-dynamic { 
            background-color: <?php echo $theme_primary; ?> !important; 
            border-color: <?php echo $theme_primary; ?> !important; 
            color: white !important;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-dynamic:hover { 
            opacity: 0.9; 
            transform: translateY(-2px); 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .form-control:focus {
            border-color: <?php echo $theme_primary; ?>;
            box-shadow: 0 0 0 0.25rem rgba(30, 60, 114, 0.25);
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="card p-4">
            <h4 class="fw-bold text-dynamic mb-4">
                <i class="fas fa-bullhorn me-2"></i> Update Website News (<?php echo $current_shift; ?>)
            </h4>
            
            <?php if(isset($msg)) echo $msg; ?>
            
            <form method="POST">
                <div class="mb-4">
                    <label class="form-label fw-bold" style="color: #444;">Latest News / Announcement</label>
                    <textarea name="news_text" class="form-control" rows="5" placeholder="Type school news or important notice here..." required></textarea>
                    <small class="text-muted mt-2 d-block">Ye news aapke school ki website ke **<?php echo $current_shift; ?>** section mein show hogi.</small>
                </div>
                
                <button type="submit" name="update_news" class="btn btn-dynamic">
                    <i class="fas fa-paper-plane me-2"></i> Publish News
                </button>
            </form>
        </div>
        
        <div class="mt-4 p-3 rounded-3 bg-light border text-center">
            <span class="small text-muted">School: <strong><?php echo $_SESSION['school_name'] ?? 'Your School'; ?></strong> | Shift: <strong><?php echo $current_shift; ?></strong></span>
        </div>
    </div>
</body>
</html>