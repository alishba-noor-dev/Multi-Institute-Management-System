<?php
session_start();
include 'db.php';

$current_school_id = $_SESSION['school_id'] ?? 1;

// Get Filter Data from URL
$f_cat = $_GET['f_cat'] ?? '';
$f_start = $_GET['start_date'] ?? '';
$f_end = $_GET['end_date'] ?? '';
$search = $_GET['search'] ?? '';

$where = "WHERE school_id = '$current_school_id'";
if($f_cat) $where .= " AND category = '$f_cat'";
if($f_start && $f_end) $where .= " AND date BETWEEN '$f_start' AND '$f_end'";
if($search) $where .= " AND (category LIKE '%$search%' OR note LIKE '%$search%')";

// --- FIXED SCHOOL NAME LOGIC (No more Fatal Error) ---
$school_name = "Personal Ledger"; 
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'schools'");

if(mysqli_num_rows($table_check) > 0) {
    $school_q = mysqli_query($conn, "SELECT * FROM schools WHERE id = '$current_school_id'");
    if($school_q && $school_data = mysqli_fetch_assoc($school_q)) {
        $school_name = $school_data['school_name'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Khata Report</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 40px; color: #333; line-height: 1.6; }
        .print-header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 15px; margin-bottom: 20px; }
        .print-header h1 { margin: 0; font-size: 28px; color: #000; }
        .print-header h3 { margin: 5px 0; color: #555; letter-spacing: 2px; }
        .print-table { width: 100%; border-collapse: collapse; margin-top: 20px; background: #fff; }
        .print-table th, .print-table td { border: 1px solid #000; padding: 10px; text-align: left; font-size: 13px; }
        .print-table th { background-color: #f2f2f2 !important; -webkit-print-color-adjust: exact; }
        .text-end { text-align: right; }
        .text-success { color: #1e7e34 !important; font-weight: bold; }
        .text-danger { color: #bd2130 !important; font-weight: bold; }
        .summary-box { float: right; width: 300px; margin-top: 30px; border: 2px solid #000; padding: 15px; background: #f9f9f9 !important; -webkit-print-color-adjust: exact; }
        .footer-note { margin-top: 50px; font-size: 11px; text-align: center; color: #888; border-top: 1px dashed #ccc; padding-top: 10px; }
        @media print { 
            .no-print { display: none !important; } 
            body { padding: 20px; }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="no-print" style="margin-bottom: 20px; text-align: center;">
        <button onclick="window.print()" style="padding: 10px 25px; cursor:pointer; background: #28a745; color: white; border: none; border-radius: 5px; font-weight: bold;">PRINT NOW</button>
        <button onclick="window.close()" style="padding: 10px 25px; cursor:pointer; background: #dc3545; color: white; border: none; border-radius: 5px; font-weight: bold;">CLOSE</button>
    </div>

    <div class="print-header">
        <h1><?php echo strtoupper($school_name); ?></h1>
        <h3>PRIVATE PERSONAL LEDGER</h3>
        <p style="margin: 5px 0;"><strong>Report Date:</strong> <?php echo date('d-M-Y'); ?> | <strong>Shift:</strong> <?php echo $_SESSION['shift'] ?? 'N/A'; ?></p>
        <?php if($f_start): ?>
            <p style="margin: 0; font-size: 14px;">Filtering from <strong><?php echo $f_start; ?></strong> to <strong><?php echo $f_end; ?></strong></p>
        <?php endif; ?>
    </div>

    <table class="print-table">
        <thead>
            <tr>
                <th style="width: 15%;">Date</th>
                <th style="width: 45%;">Category & Details</th>
                <th class="text-end" style="width: 13%;">Gain (In)</th>
                <th class="text-end" style="width: 13%;">Give (Out)</th>
                <th class="text-end" style="width: 14%;">Balance</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $res = mysqli_query($conn, "SELECT * FROM transactions $where ORDER BY date ASC, id ASC");
            $total_in = 0; $total_out = 0; $running_bal = 0;
            
            if(mysqli_num_rows($res) > 0) {
                while($row = mysqli_fetch_assoc($res)) {
                    $is_in = ($row['type'] == 'Cash In');
                    if($is_in) {
                        $running_bal += $row['amount']; $total_in += $row['amount'];
                        $in_amt = "Rs. " . number_format($row['amount']); $out_amt = "-";
                    } else {
                        $running_bal -= $row['amount']; $total_out += $row['amount'];
                        $out_amt = "Rs. " . number_format($row['amount']); $in_amt = "-";
                    }
                    ?>
                    <tr>
                        <td><?php echo date('d-m-Y', strtotime($row['date'])); ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($row['category']); ?></strong><br>
                            <small><?php echo htmlspecialchars($row['note']); ?></small>
                        </td>
                        <td class="text-end text-success"><?php echo $in_amt; ?></td>
                        <td class="text-end text-danger"><?php echo $out_amt; ?></td>
                        <td class="text-end" style="font-weight: bold;">Rs. <?php echo number_format($running_bal); ?></td>
                    </tr>
                    <?php
                }
            } else {
                echo "<tr><td colspan='5' style='text-align:center;'>No records found for the selected period.</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <div class="summary-box">
        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
            <span>Total Gain (In):</span> <span class="text-success">Rs. <?php echo number_format($total_in); ?></span>
        </div>
        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
            <span>Total Give (Out):</span> <span class="text-danger">Rs. <?php echo number_format($total_out); ?></span>
        </div>
        <div style="border-top: 1px solid #000; margin: 10px 0; padding-top: 10px; display: flex; justify-content: space-between; font-size: 18px; font-weight: bold;">
            <span>Net Balance:</span> <span>Rs. <?php echo number_format($total_in - $total_out); ?></span>
        </div>
    </div>

    <div style="clear: both;"></div>
    
    <div class="footer-note">
        This is a system generated report. Printed on <?php echo date('d-M-Y H:i:s'); ?>
    </div>

</body>
</html>