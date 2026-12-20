<?php
session_start();
include 'check_access.php';
// Admin, Clerk, aur Teacher teeno access kar sakte hain magar permissions mukhtalif hain
checkRole(['admin', 'clerk', 'teacher']);
include 'db.php';

// --- DATA SEGREGATION LOGIC ---
$current_school_id = $_SESSION['school_id'];
$user_shift = isset($_SESSION['shift']) ? $_SESSION['shift'] : 'Morning';
$user_role = $_SESSION['role'];

// --- DYNAMIC COLOR LOGIC ---
if($current_school_id == 2) {
    $theme_primary = "#243b55"; 
    $theme_gradient = "linear-gradient(135deg, #243b55 0%, #3498db 100%)";
    $body_bg = "#f0f4f8";
} elseif($current_school_id == 3) {
    $theme_primary = "#4a0404"; 
    $theme_gradient = "linear-gradient(135deg, #4a0404 0%, #800000 100%)";
    $body_bg = "#fdfaf9";
} else {
    $theme_primary = "#1e3c72"; 
    $theme_gradient = "linear-gradient(135deg, #1e3c72 0%, #2a5298 100%)";
    $body_bg = "#f4f6fb";
}

// Data Fetching with Strict Isolation (Only current school and current shift)
$sql = "SELECT * FROM fees WHERE school_id = '$current_school_id' AND shift = '$user_shift'";
$sql .= " ORDER BY id DESC";
$query = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Fees | IMS Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600&display=swap');
        body { font-family: 'Outfit', sans-serif; background: <?php echo $body_bg; ?>; display: flex; margin: 0; }
        
        .sidebar { background: <?php echo $theme_primary; ?> !important; }
        .main-content { margin-left: 250px; padding: 40px; width: calc(100% - 250px); }
        
        .header-strip { 
            background: <?php echo $theme_gradient; ?>; 
            color: white; 
            padding: 20px 30px; 
            border-radius: 15px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .header-logo { width: 55px; height: 55px; border-radius: 50%; background: white; padding: 3px; object-fit: contain; }
        .header-center { text-align: center; flex-grow: 1; }

        .card { border: none; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); background: #fff; }
        .table thead { background: #f8f9fa; }
        #searchBox { padding: 8px 20px; border-radius: 20px; border: 1px solid #ddd; width: 300px; outline: none; }
        .btn-action { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; }
        
        .btn-primary { 
            background-color: <?php echo $theme_primary; ?> !important; 
            border: none; 
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="header-strip mb-4">
        <img src="img.jpg" class="header-logo" alt="Logo 1">
        <div class="header-center">
            <h3 class="mb-0 fw-bold"><i class="fa fa-file-invoice-dollar me-2"></i> FEE MANAGEMENT SYSTEM</h3>
            <p class="mb-0 opacity-75"><?php echo ucfirst($user_shift); ?> Shift Records</p>
        </div>
        <img src="img2.jpg" class="header-logo" alt="Logo 2">
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4 px-2">
        <input type="text" id="searchBox" placeholder="Search Student Name..." onkeyup="filterTable()">
        <?php if($user_role == 'admin' || $user_role == 'clerk'): ?>
            <a href="add_fee.php" class="btn btn-primary rounded-pill px-4 shadow-sm"><i class="fa fa-plus me-1"></i> Add New Fee</a>
        <?php endif; ?>
    </div>

    <div class="card p-3">
        <table class="table table-hover align-middle" id="feesTable">
            <thead>
                <tr style="border-bottom: 2px solid <?php echo $theme_primary; ?>;">
                    <th>ID</th>
                    <th>Student Name</th>
                    <th>Total Fee</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Month</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php
            if(mysqli_num_rows($query) > 0) {
                while($row = mysqli_fetch_assoc($query)){
                    $balance_class = ($row['remaining_fee'] > 0) ? 'text-danger' : 'text-success';
                    echo "<tr>
                        <td><span class='text-muted'>#{$row['id']}</span></td>
                        <td class='fw-bold text-dark'>".htmlspecialchars($row['student_name'])."</td>
                        <td>Rs " . number_format($row['total_fee']) . "</td>
                        <td class='text-success fw-bold'>Rs " . number_format($row['paid_amount']) . "</td>
                        <td class='{$balance_class} fw-bold'>Rs " . number_format($row['remaining_fee']) . "</td>
                        <td><span class='badge bg-light text-dark border'>".htmlspecialchars($row['fee_month'])."</span></td>
                        <td class='text-center'>
                            <div class='d-flex justify-content-center gap-1'>";
                                if($user_role == 'admin' || $user_role == 'clerk') {
                                    echo "<a href='edit_fee.php?id={$row['id']}' class='btn btn-warning btn-sm btn-action text-white'><i class='fa fa-edit'></i></a>";
                                }
                                if($user_role == 'admin') {
                                    // Yahan delete_fee.php bank record ko bhi delete karegi
                                    echo "<a href='delete_fee.php?id={$row['id']}' class='btn btn-danger btn-sm btn-action' onclick=\"return confirm('Are you sure?')\"><i class='fa fa-trash'></i></a>";
                                }
                                echo "<a href='print_receipt.php?id={$row['id']}' target='_blank' class='btn btn-dark btn-sm btn-action'><i class='fa fa-print'></i></a>
                            </div>
                        </td>
                    </tr>";
                }
            } else {
                echo "<tr><td colspan='7' class='text-center py-4 text-muted'>Aapki shift ka koi record maujood nahi hai.</td></tr>";
            }
            ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function filterTable() {
    let input = document.getElementById("searchBox");
    let filter = input.value.toUpperCase();
    let table = document.getElementById("feesTable");
    let tr = table.getElementsByTagName("tr");

    for (let i = 1; i < tr.length; i++) {
        let td = tr[i].getElementsByTagName("td")[1]; 
        if (td) {
            let txtValue = td.textContent || td.innerText;
            tr[i].style.display = (txtValue.toUpperCase().indexOf(filter) > -1) ? "" : "none";
        }
    }
}
</script>
</body>
</html>