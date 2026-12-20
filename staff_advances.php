<?php
session_start();
include 'check_access.php';
include 'db.php';

$current_school_id = $_SESSION['school_id'] ?? 1;

// --- SAVE ADVANCE LOGIC ---
if(isset($_POST['save_advance'])){
    $staff_id = mysqli_real_escape_string($conn, $_POST['staff_id']);
    $amount = mysqli_real_escape_string($conn, $_POST['amount']);
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    $date = mysqli_real_escape_string($conn, $_POST['advance_date']);

    // Table check: staff_advances mein column 'status' hona chahiye
    $q = "INSERT INTO staff_advances (staff_id, school_id, amount, advance_date, reason) 
          VALUES ('$staff_id', '$current_school_id', '$amount', '$date', '$reason')";
    
    if(mysqli_query($conn, $q)){
        $msg = "Advance record added successfully!";
    }
}

$theme_color = ($current_school_id == 2) ? "#32445a" : (($current_school_id == 3) ? "#800000" : "#6610f2");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Staff Advances | IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7fa; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 240px; padding: 30px; }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .btn-primary { background: <?php echo $theme_color; ?>; border: none; border-radius: 10px; padding: 10px 25px; }
        .table thead { background: <?php echo $theme_color; ?>; color: white; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold" style="color: <?php echo $theme_color; ?>;">
            <i class="fas fa-hand-holding-usd me-2"></i> Staff Advance Management
        </h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAdvance">
            <i class="fas fa-plus me-2"></i> Give Advance
        </button>
    </div>

    <?php if(isset($msg)) echo "<div class='alert alert-success'>$msg</div>"; ?>

    <div class="card p-4">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Staff Name</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Reason</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fixed Query: Using staff_name because 'name' doesn't exist
                    $sql = "SELECT a.*, s.staff_name 
                            FROM staff_advances a 
                            JOIN staff s ON a.staff_id = s.id 
                            WHERE a.school_id = $current_school_id 
                            ORDER BY a.id DESC";
                    
                    $res = mysqli_query($conn, $sql);

                    if($res && mysqli_num_rows($res) > 0){
                        while($row = mysqli_fetch_assoc($res)){
                            $status = isset($row['status']) ? $row['status'] : 'Approved';
                            echo "<tr>
                                    <td class='fw-bold'>{$row['staff_name']}</td>
                                    <td>Rs. ".number_format($row['amount'])."</td>
                                    <td>".date('d-m-Y', strtotime($row['advance_date']))."</td>
                                    <td>{$row['reason']}</td>
                                    <td><span class='badge bg-info'>$status</span></td>
                                  </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5' class='text-center text-muted'>No records found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addAdvance" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 20px;">
            <form method="POST">
                <div class="modal-body p-4">
                    <h5 class="fw-bold mb-4">Record New Advance</h5>
                    <div class="mb-3">
                        <label class="small fw-bold">Select Staff Member</label>
                        <select name="staff_id" class="form-select" required>
                            <?php
                            // Fetching with staff_name column
                            $staff_list = mysqli_query($conn, "SELECT id, staff_name FROM staff WHERE school_id = $current_school_id");
                            while($s = mysqli_fetch_assoc($staff_list)){
                                echo "<option value='{$s['id']}'>{$s['staff_name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="small fw-bold">Amount (Rs.)</label>
                        <input type="number" name="amount" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="small fw-bold">Date</label>
                        <input type="date" name="advance_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="small fw-bold">Reason</label>
                        <textarea name="reason" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" name="save_advance" class="btn btn-primary w-100">Save</button>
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