<?php
error_reporting(E_ALL); 
ini_set('display_errors', 1);

session_start();
include 'check_access.php';
checkRole(['admin', 'clerk', 'teacher']); 
include 'db.php';

// Session se data lena
$current_school_id = $_SESSION['school_id'] ?? 1;
$current_shift = $_SESSION['shift'] ?? 'Morning';
$role = strtolower($_SESSION['role']);

// --- SEARCH & FILTERS LOGIC ---
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter_month = isset($_GET['filter_month']) ? $_GET['filter_month'] : '';
$filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : '';

$filter_query = "";
if (!empty($search)) {
    $filter_query .= " AND (s.name LIKE '%$search%' OR r.class LIKE '%$search%' OR r.subject LIKE '%$search%')";
}
if (!empty($filter_month)) {
    $filter_query .= " AND DATE_FORMAT(r.result_date, '%Y-%m') = '$filter_month'";
}
if (!empty($filter_date)) {
    $filter_query .= " AND DATE(r.result_date) = '$filter_date'";
}

// --- DYNAMIC COLOR LOGIC ---
if($current_school_id == 2) {
    $theme_color = "#243b55"; $body_bg = "#f0f4f8";
} elseif($current_school_id == 3) {
    $theme_color = "#4a0404"; $body_bg = "#fdfaf9";
} else {
    $theme_color = "#6f42c1"; $body_bg = "#f4f7fa";
}

// Delete Logic
if(isset($_GET['delete_id']) && ($role == 'admin' || $role == 'clerk')){
    $id = intval($_GET['delete_id']);
    mysqli_query($conn, "DELETE FROM results WHERE id = $id");
    header("Location: view_results.php?msg=Deleted");
    exit();
}

// --- MAIN QUERY WITH FILTERS ---
$query = "SELECT r.*, s.name as student_name 
          FROM results r 
          LEFT JOIN students s ON r.student_id = s.id 
          WHERE r.school_id = '$current_school_id' 
          AND r.shift = '$current_shift' 
          $filter_query
          ORDER BY r.id DESC";

$results = mysqli_query($conn, $query);

if (!$results) {
    die("Query Failed: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Results - IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600&display=swap');
        body { background-color: <?php echo $body_bg; ?>; font-family: 'Outfit', sans-serif; }
        .main-content { margin-left: 240px; padding: 20px; }
        .table-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .paper-link { 
            padding: 4px 10px; font-size: 11px; border: 1px solid <?php echo $theme_color; ?>; 
            color: <?php echo $theme_color; ?>; text-decoration: none; border-radius: 4px; 
            margin: 2px; display: inline-block; font-weight: 600; background: #fdfdfd;
        }
        .paper-link:hover { background: <?php echo $theme_color; ?>; color: white; }
        .badge-grade { background-color: <?php echo $theme_color; ?>; color: white; border-radius: 50px; padding: 5px 12px; }
        .filter-section { background: #f8f9fa; border-radius: 10px; padding: 15px; margin-bottom: 20px; border: 1px solid #eee; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="container-fluid mt-4">
            
            <div class="filter-section shadow-sm">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="small fw-bold">Search Student/Class</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Enter name..." value="<?php echo $search; ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="small fw-bold">Month Filter</label>
                        <input type="month" name="filter_month" class="form-control" value="<?php echo $filter_month; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="small fw-bold">Date Filter</label>
                        <input type="date" name="filter_date" class="form-control" value="<?php echo $filter_date; ?>">
                    </div>
                    <div class="col-md-2">
                        <div class="d-flex gap-1">
                            <button type="submit" class="btn text-white w-100" style="background: <?php echo $theme_color; ?>;"><i class="fas fa-filter"></i></button>
                            <a href="view_results.php" class="btn btn-outline-secondary w-100"><i class="fas fa-sync"></i></a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="table-card">
                <div class="d-flex justify-content-between mb-4 align-items-center">
                    <div>
                        <h5 class="fw-bold m-0" style="color: <?php echo $theme_color; ?>;"><i class="fas fa-list-check me-2"></i>Exam Results List</h5>
                        <small class="text-muted">Shift: <b><?php echo $current_shift; ?></b> | Total: <b><?php echo mysqli_num_rows($results); ?></b></small>
                    </div>
                    <a href="add_result.php" class="btn btn-sm text-white px-4 rounded-pill shadow-sm" style="background: <?php echo $theme_color; ?>;">+ Add New Result</a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Paper(s)</th>
                                <th>Student</th>
                                <th>Class & Subject</th>
                                <th>Exam</th>
                                <th>Marks</th>
                                <th>Grade</th>
                                <th class="text-center">Action</th> 
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($results) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($results)): ?>
                                <tr>
                                    <td>
                                        <?php 
                                        $images = $row['student_image']; 
                                        if(!empty($images)){
                                            $img_array = explode(',', $images);
                                            foreach($img_array as $i => $img_name){
                                                $trimmed_img = trim($img_name);
                                                echo "<a href='upload/results/$trimmed_img' target='_blank' class='paper-link'>Pg ".($i+1)."</a>";
                                            }
                                        } else { echo "<small class='text-muted'>No Images</small>"; }
                                        ?>
                                    </td>
                                    <td>
                                        <span class="fw-bold"><?php echo ($row['student_name']) ? strtoupper($row['student_name']) : "Unknown Student (ID: ".$row['student_id'].")"; ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?php echo $row['class']; ?></div>
                                        <small class="text-muted"><?php echo $row['subject']; ?></small>
                                    </td>
                                    <td><?php echo $row['exam_type']; ?></td>
                                    <td><span class="text-primary fw-bold"><?php echo $row['obtained_marks']; ?></span> / <?php echo $row['total_marks']; ?></td>
                                    <td><span class="badge badge-grade"><?php echo $row['grade']; ?></span></td>
                                    <td>
                                        <div class="d-flex justify-content-center gap-1">
                                            <a href="print_result_card.php?id=<?php echo $row['id']; ?>" target="_blank" class="btn btn-sm btn-outline-info"><i class="fas fa-print"></i></a>
                                            <a href="edit_result.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-warning"><i class="fas fa-edit"></i></a>
                                            <?php if($role == 'admin' || $role == 'clerk'): ?>
                                            <a href="?delete_id=<?php echo $row['id']; ?>" onclick="return confirm('Delete result?')" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Koi record nahi mila.<br>
                                        <small>Apne filters ya search term check karein.</small></p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>