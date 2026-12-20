<?php
session_start();
include 'check_access.php';
include 'db.php';

$current_school_id = $_SESSION['school_id'] ?? 1;
$user_role = strtolower(trim($_SESSION['role']));

// --- POST NOTICE LOGIC ---
if(isset($_POST['post_notice'])){
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    $date = mysqli_real_escape_string($conn, $_POST['notice_date']);
    $posted_by = $_SESSION['user_name'] ?? 'Admin';

    $q = "INSERT INTO staff_notices (school_id, title, content, notice_date, posted_by) 
          VALUES ('$current_school_id', '$title', '$content', '$date', '$posted_by')";
    
    if(mysqli_query($conn, $q)){
        $msg = "Notice posted successfully!";
    }
}

// --- DELETE LOGIC ---
if(isset($_GET['del_id']) && $user_role == 'admin'){
    $did = intval($_GET['del_id']);
    mysqli_query($conn, "DELETE FROM staff_notices WHERE id = $did AND school_id = $current_school_id");
}

// --- DYNAMIC COLOR LOGIC ---
$theme_color = ($current_school_id == 2) ? "#32445a" : (($current_school_id == 3) ? "#800000" : "#6610f2");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Staff Notice Board | IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7fa; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 250px; padding: 30px; }
        .notice-card { 
            border: none; border-left: 5px solid <?php echo $theme_color; ?>; 
            border-radius: 10px; background: white; transition: 0.3s;
        }
        .notice-card:hover { transform: translateX(10px); box-shadow: 0 5px 15px rgba(0,0,0,0.08); }
        .btn-primary { background: <?php echo $theme_color; ?>; border: none; border-radius: 10px; }
        .badge-date { background: <?php echo $theme_color; ?>; color: white; border-radius: 50px; padding: 5px 15px; font-size: 0.75rem; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold" style="color: <?php echo $theme_color; ?>;">
            <i class="fas fa-bullhorn me-2"></i> Official Notice Board
        </h4>
        <?php if($user_role == 'admin' || $user_role == 'clerk'): ?>
        <button class="btn btn-primary px-4 rounded-pill" data-bs-toggle="modal" data-bs-target="#addNotice">
            <i class="fas fa-plus me-2"></i> Post New Notice
        </button>
        <?php endif; ?>
    </div>

    <?php if(isset($msg)) echo "<div class='alert alert-success'>$msg</div>"; ?>

    <div class="row g-4">
        <?php
        $res = mysqli_query($conn, "SELECT * FROM staff_notices WHERE school_id = $current_school_id ORDER BY notice_date DESC");
        if(mysqli_num_rows($res) > 0){
            while($row = mysqli_fetch_assoc($res)){
        ?>
        <div class="col-12">
            <div class="notice-card p-4 shadow-sm position-relative">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h5 class="fw-bold mb-0"><?php echo $row['title']; ?></h5>
                    <span class="badge-date"><i class="far fa-calendar-alt me-1"></i> <?php echo date('d M, Y', strtotime($row['notice_date'])); ?></span>
                </div>
                <p class="text-muted mb-3"><?php echo nl2br($row['content']); ?></p>
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-secondary fw-bold">Posted By: <span style="color: <?php echo $theme_color; ?>;"><?php echo $row['posted_by']; ?></span></small>
                    <?php if($user_role == 'admin'): ?>
                        <a href="?del_id=<?php echo $row['id']; ?>" class="text-danger" onclick="return confirm('Delete this notice?')"><i class="fas fa-trash"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php 
            }
        } else {
            echo "<div class='text-center py-5'><i class='fas fa-info-circle fa-3x text-muted mb-3'></i><p class='text-muted'>No active notices on the board.</p></div>";
        }
        ?>
    </div>
</div>

<div class="modal fade" id="addNotice" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 20px;">
            <form method="POST">
                <div class="modal-body p-4">
                    <h5 class="fw-bold mb-4">Post Announcement</h5>
                    <div class="mb-3">
                        <label class="small fw-bold">Notice Title</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Monthly Staff Meeting" required>
                    </div>
                    <div class="mb-3">
                        <label class="small fw-bold">Notice Date</label>
                        <input type="date" name="notice_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="small fw-bold">Detailed Content</label>
                        <textarea name="content" class="form-control" rows="4" placeholder="Write the details here..." required></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" name="post_notice" class="btn btn-primary w-100 py-2">Publish Now</button>
                        <button type="button" class="btn btn-light w-100" data-bs-dismiss="modal">Cancel</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>