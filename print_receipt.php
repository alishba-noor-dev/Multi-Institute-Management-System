<?php
session_start();
include 'db.php';

// 1. Session & Role Security Check
if (!isset($_SESSION['role']) || !isset($_SESSION['school_id'])) {
    header("Location: login.php");
    exit();
}

$current_school_id = $_SESSION['school_id'];
$current_shift = $_SESSION['shift'] ?? 'Morning';
$user_role = strtolower($_SESSION['role']);

// TEACHER BLOCK: Voucher print karna teacher ka role nahi hai
if ($user_role === 'teacher') {
    die("<div style='text-align:center; margin-top:50px; font-family:sans-serif;'>
            <h2 style='color:red;'>Access Denied!</h2>
            <p>Teachers are not authorized to view or print official fee vouchers.</p>
            <a href='index.php'>Go Back</a>
         </div>");
}

// 2. Data Fetching with strict Shift & School check
if(isset($_GET['id']) && !empty($_GET['id'])){
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Lockdown query: Sirf apne school aur shift ka data
    $sql = "SELECT * FROM fees WHERE id = '$id' 
            AND school_id = '$current_school_id' 
            AND shift = '$current_shift'";
            
    $query = mysqli_query($conn, $sql);
    
    if(mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
    } else {
        die("<div style='text-align:center; padding:50px; font-family:sans-serif;'>
                <h3>Record Not Found!</h3>
                <p>Aap sirf apni shift (<b>".strtoupper($current_shift)."</b>) ke vouchers dekh sakte hain.</p>
                <a href='pending_fees.php'>Back to List</a>
             </div>");
    }
} else {
    die("<div style='text-align:center; padding:50px;'><h3>Invalid Request!</h3><p>Receipt ID missing hai.</p></div>");
}

// --- DYNAMIC BRANDING ---
if($current_school_id == 2) {
    $inst_name = "IQRA RUZA ATFAL SCHOOL SYSTEM";
    $inst_sub = "Quality Education for All | Govt Reg # 5582";
} elseif($current_school_id == 3) {
    $inst_name = "PRESOFT COMPUTER INSTITUTE";
    $inst_sub = "Advance IT & Software Training | Govt Reg # 9920";
} else {
    $inst_name = "SHAHZAD COACHING CENTER";
    $inst_sub = "Naseerabad, Rawalpindi | Govt Reg # 44521";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fee_Voucher_#<?php echo $id; ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap');
        
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #e9ecef; margin: 0; padding: 20px; color: #333; }
        .receipt-container { background: white; width: 900px; margin: auto; padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-radius: 4px; }
        
        .dual-receipt { display: flex; gap: 20px; justify-content: space-between; }
        .receipt-half { width: 49%; border: 1px solid #000; padding: 20px; position: relative; overflow: hidden; background: #fff; }
        
        /* Professional Watermark - Dynamic */
        .receipt-half::before {
            content: "<?php echo $inst_name; ?>";
            position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 30px; color: rgba(0,0,0,0.03); font-weight: bold; white-space: nowrap; pointer-events: none;
        }

        .header { display: flex; align-items: center; border-bottom: 2px solid #1e3c72; padding-bottom: 10px; margin-bottom: 15px; }
        .logo { width: 50px; height: 50px; margin-right: 15px; border-radius: 5px; }
        .header-text { flex-grow: 1; }
        .institute-name { font-size: 15px; font-weight: 700; color: #1e3c72; margin: 0; }
        .sub-text { font-size: 9px; margin: 0; text-transform: uppercase; letter-spacing: 0.5px; color: #666; }

        .voucher-type { background: #1e3c72; color: white; text-align: center; font-size: 11px; padding: 3px; font-weight: bold; margin-bottom: 15px; }
        
        .copy-tag { float: right; font-size: 10px; background: #eee; padding: 2px 8px; border-radius: 4px; border: 1px solid #ddd; }

        .info-section { width: 100%; font-size: 12px; margin-bottom: 20px; }
        .info-section td { padding: 4px 0; border-bottom: 1px dashed #eee; }
        .label { font-weight: 600; width: 40%; }
        
        .fee-details { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .fee-details th { background: #f4f4f4; text-align: left; padding: 8px; font-size: 12px; border: 1px solid #ddd; }
        .fee-details td { padding: 8px; font-size: 12px; border: 1px solid #ddd; }
        
        .total-box { margin-top: 15px; border: 1px solid #1e3c72; border-radius: 4px; padding: 10px; background: #f8fbff; }
        .total-row { display: flex; justify-content: space-between; margin-bottom: 4px; font-size: 12px; }
        .grand-total { border-top: 1px solid #1e3c72; padding-top: 5px; margin-top: 5px; font-weight: bold; font-size: 14px; color: #1e3c72; }

        .terms { font-size: 9px; color: #777; margin-top: 15px; line-height: 1.2; }
        
        .footer-sig { margin-top: 40px; display: flex; justify-content: space-between; font-size: 11px; }
        .sig-line { border-top: 1px solid #333; width: 120px; text-align: center; padding-top: 5px; }

        .no-print-btn { text-align: center; margin-top: 30px; }
        .btn { background: #1e3c72; color: white; padding: 10px 25px; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; text-transform: uppercase; font-size: 12px; transition: 0.3s; }
        .btn:hover { background: #2a5298; }

        @media print {
            body { background: white; padding: 0; }
            .receipt-container { box-shadow: none; width: 100%; padding: 0; border: none; margin: 0; }
            .no-print-btn { display: none; }
        }
    </style>
</head>
<body>

<div class="receipt-container">
    <div class="dual-receipt">
        
        <?php 
        $copies = ["Student Copy", "Office Copy"];
        foreach($copies as $copy): 
        ?>
        <div class="receipt-half">
            <span class="copy-tag"><?php echo $copy; ?></span>
            <div class="header">
                <img src="img.jpg" class="logo" alt="Logo">
                <div class="header-text">
                    <h1 class="institute-name"><?php echo $inst_name; ?></h1>
                    <p class="sub-text"><?php echo $inst_sub; ?></p>
                </div>
            </div>

            <div class="voucher-type">MONTHLY FEE VOUCHER - <?php echo strtoupper($current_shift); ?></div>

            <table class="info-section">
                <tr><td class="label">Invoice Number</td><td>: <?php echo substr(strtoupper($current_shift), 0, 1); ?>-<?php echo $id; ?>-<?php echo date('y'); ?></td></tr>
                <tr><td class="label">Issue Date</td><td>: <?php echo date('d-M-Y', strtotime($data['payment_date'])); ?></td></tr>
                <tr><td class="label">Student Name</td><td>: <strong><?php echo strtoupper($data['student_name']); ?></strong></td></tr>
                <tr><td class="label">Shift / Group</td><td>: <?php echo strtoupper($current_shift); ?></td></tr>
            </table>

            <table class="fee-details">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th style="text-align: right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Tuition Fee for <?php echo $data['fee_month']; ?></td>
                        <td style="text-align: right;">Rs <?php echo number_format($data['total_fee']); ?></td>
                    </tr>
                </tbody>
            </table>

            <div class="total-box">
                <div class="total-row"><span>Total Charges</span><span>Rs <?php echo number_format($data['total_fee']); ?></span></div>
                <div class="total-row" style="color: green;"><span>Paid Amount</span><span>Rs <?php echo number_format($data['paid_amount']); ?></span></div>
                <?php 
                    $balance = $data['total_fee'] - $data['paid_amount'];
                ?>
                <div class="total-row grand-total"><span>Balance Due</span><span>Rs <?php echo number_format($balance); ?></span></div>
            </div>

            <div class="terms">
                <strong>Note:</strong><br>
                1. Fee is non-refundable and non-transferable.<br>
                2. Please pay before 10th of every month to avoid fine.<br>
                3. This voucher is valid for <b><?php echo strtoupper($current_shift); ?></b> shift only.
            </div>

            <div class="footer-sig">
                <div class="sig-line">Student's Sign</div>
                <div class="sig-line">Officer / Cashier</div>
            </div>
        </div>
        <?php endforeach; ?>

    </div>
</div>

<div class="no-print-btn">
    <button class="btn" onclick="window.print()">Print Official Voucher</button>
    <a href="pending_fees.php" class="btn" style="background:#444; text-decoration: none; display: inline-block;">Back to List</a>
</div>

</body>
</html>