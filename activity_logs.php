<?php
session_start();
include 'db.php';

// Sirf Admin dekh sakta hai
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    die("Access Denied!"); 
}

$current_school_id = $_SESSION['school_id'];
$current_shift = $_SESSION['shift'];

// Logs fetch karein (Sirf usi school aur shift ke)
$logs = mysqli_query($conn, "SELECT * FROM activity_logs 
                             WHERE school_id = $current_school_id 
                             ORDER BY log_time DESC LIMIT 100");

// Dynamic Color (Aapki theme ke mutabiq)
$primary_color = ($current_school_id == 2) ? "#243b55" : (($current_school_id == 3) ? "#4a0404" : "#1e3c72");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Activity Logs | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f7f6; font-family: 'Poppins', sans-serif; padding: 40px; }
        .log-card { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .table thead { background: <?php echo $primary_color; ?>; color: white; }
        .badge-time { font-size: 0.75rem; background: #eee; color: #666; }
        .btn-back { border: 2px solid <?php echo $primary_color; ?>; color: <?php echo $primary_color; ?>; font-weight: 600; }
        .btn-back:hover { background: <?php echo $primary_color; ?>; color: white; }
    </style>
</head>
<body>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold"><i class="fas fa-history me-2"></i> System Activity Logs</h3>
        <a href="manage_users.php" class="btn btn-back"><i class="fas fa-arrow-left me-2"></i> Back</a>
    </div>

    <div class="log-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Action Performed</th>
                        <th>Shift</th>
                        <th>Date & Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($logs) > 0): ?>
                        <?php while($l = mysqli_fetch_assoc($logs)): ?>
                        <tr>
                            <td><i class="fas fa-user-circle me-2 text-muted"></i><strong><?php echo htmlspecialchars($l['username']); ?></strong></td>
                            <td><span class="text-dark"><?php echo htmlspecialchars($l['action']); ?></span></td>
                            <td><span class="badge bg-light text-dark border"><?php echo $l['shift']; ?></span></td>
                            <td><span class="badge badge-time"><?php echo date('d M, Y | h:i A', strtotime($l['log_time'])); ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">No activity recorded yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>