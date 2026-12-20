<?php
session_start();
include 'check_access.php';
checkRole(['admin', 'clerk', 'teacher']);
include 'db.php';

// Access Control: Check login and shift
if (!isset($_SESSION['role']) || !isset($_SESSION['shift'])) { 
    header("Location: login.php"); 
    exit(); 
}

$school_id = $_SESSION['school_id'] ?? 1;
$current_shift = $_SESSION['shift']; 
$role = $_SESSION['role'];
$current_user = $_SESSION['username'] ?? ''; 

// --- COLOR LOGIC ---
if($school_id == 2) {
    $theme_primary = "#1e3954"; 
} elseif($school_id == 3) {
    $theme_primary = "#4a0404"; 
} else {
    $theme_primary = "#1e3c72"; 
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance Record | IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; margin: 0; }
        
        /* Layout Adjustment: Sidebar ke liye space chori hai */
        .main-wrapper { 
            margin-left: 250px; /* Sidebar ki width ke mutabiq */
            padding: 20px; 
            transition: 0.3s;
        }

        h2 { color: <?php echo $theme_primary; ?>; font-weight: 700; border-bottom: 3px solid <?php echo $theme_primary; ?>; display: inline-block; padding-bottom: 5px; margin-bottom: 30px; }
        .table-custom-header { background-color: <?php echo $theme_primary; ?> !important; color: white !important; }
        
        .btn-theme { 
            background-color: <?php echo $theme_primary; ?> !important; 
            border-color: <?php echo $theme_primary; ?> !important; 
            color: white !important;
            border-radius: 8px;
            padding: 10px 20px;
        }
        
        .attendance-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .status-badge-present { background-color: #28a745; color: white; padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; }
        .status-badge-absent { background-color: #dc3545; color: white; padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; }

        /* Responsive Fix */
        @media (max-width: 768px) {
            .main-wrapper { margin-left: 0; padding: 10px; }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-wrapper">
    <div class="container-fluid">
        <div class="attendance-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0"><i class="fas fa-clipboard-list me-2"></i> Attendance Record</h2>
                <span class="badge bg-secondary p-2"><?php echo strtoupper($current_shift); ?> SHIFT</span>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-custom-header">
                        <tr>
                            <th class="p-3">ID</th>
                            <th class="p-3">Student Name</th>
                            <th class="p-3">Date</th>
                            <th class="p-3">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($role == 'teacher') {
                            $query = "SELECT * FROM attendance WHERE school_id = '$school_id' AND shift = '$current_shift' AND added_by = '$current_user' ORDER BY id DESC";
                        } else {
                            $query = "SELECT * FROM attendance WHERE school_id = '$school_id' AND shift = '$current_shift' ORDER BY id DESC";
                        }
                        
                        $result = mysqli_query($conn, $query);

                        if (mysqli_num_rows($result) > 0) {
                            while($row = mysqli_fetch_assoc($result)) {
                                $st = htmlspecialchars($row['status']);
                                $badge = ($st == 'Present') ? 'status-badge-present' : 'status-badge-absent';
                                
                                echo "<tr>
                                        <td class='fw-bold text-muted'>#" . htmlspecialchars($row['id']) . "</td>
                                        <td class='fw-semibold'>" . htmlspecialchars($row['student_name']) . "</td>
                                        <td>" . date('d M, Y', strtotime($row['date'])) . "</td>
                                        <td><span class='$badge'>$st</span></td>
                                      </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' class='text-center py-4 text-muted'>No records found for " . htmlspecialchars($current_shift) . " shift.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            
            <div class="mt-4">
                <a href="index.php" class="btn btn-theme shadow-sm">
                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

</body>
</html>