<?php
session_start();

require_once __DIR__ . '/../config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ==========================================
// ACCESS CONTROL
// ==========================================

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: ../auth/login.php");
    exit;
}

$role = $_SESSION['role'];

if ($role !== 'admin' && $role !== 'student') {
    http_response_code(403);
    die("Access denied. You are not authorized to view fee statements.");
}

$student = null;
$payments = null;
$error = "";

$totalFees = 0;
$totalPaid = 0;
$balance = 0;

$status = "";
$statusClass = "";

// ==========================================
// DETERMINE WHICH STUDENT CAN BE VIEWED
// ==========================================

if ($role === 'student') {

    // Students can only view their own fee statements.

    if (empty($_SESSION['student_id'])) {
        http_response_code(403);
        die("Your student account is not properly linked. Contact the administrator.");
    }

    $student_id = (int) $_SESSION['student_id'];

} else {

    // Administrators can select any student.

    $student_id = isset($_GET['student_id'])
        ? (int) $_GET['student_id']
        : 0;
}

// ==========================================
// GET STUDENT LIST (ADMIN ONLY)
// ==========================================

$students = null;

if ($role === 'admin') {

    $students = mysqli_query($conn, "
        SELECT student_id, first_name, last_name
        FROM students
        ORDER BY first_name ASC
    ");
}

// ==========================================
// LOAD SELECTED STUDENT'S FEE STATEMENT
// ==========================================

if ($student_id > 0) {

    $stmt = mysqli_prepare($conn, "
        SELECT
            s.*,
            COALESCE(f.total_fees, 0) AS total_fees
        FROM students s
        LEFT JOIN student_fee_structure f
            ON s.student_id = f.student_id
        WHERE s.student_id = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $student_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $student = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($student) {

        $totalFees = (float) $student['total_fees'];

        // ==========================================
        // GET PAYMENT HISTORY
        // ==========================================

        $paymentStmt = mysqli_prepare($conn, "
            SELECT *
            FROM fee_payments
            WHERE student_id = ?
            ORDER BY payment_date ASC, payment_id ASC
        ");

        mysqli_stmt_bind_param($paymentStmt, "i", $student_id);
        mysqli_stmt_execute($paymentStmt);

        $payments = mysqli_stmt_get_result($paymentStmt);

        mysqli_stmt_close($paymentStmt);

        // ==========================================
        // CALCULATE TOTAL PAID
        // ==========================================

        $paidStmt = mysqli_prepare($conn, "
            SELECT COALESCE(SUM(amount), 0) AS total_paid
            FROM fee_payments
            WHERE student_id = ?
        ");

        mysqli_stmt_bind_param($paidStmt, "i", $student_id);
        mysqli_stmt_execute($paidStmt);

        $paidResult = mysqli_stmt_get_result($paidStmt);
        $paidData = mysqli_fetch_assoc($paidResult);

        mysqli_stmt_close($paidStmt);

        $totalPaid = (float) $paidData['total_paid'];

        $balance = max(0, $totalFees - $totalPaid);

        // ==========================================
        // DETERMINE PAYMENT STATUS
        // ==========================================

        if ($totalFees <= 0) {

            $status = "Fee Not Assigned";
            $statusClass = "secondary";

        } elseif ($totalPaid >= $totalFees) {

            $status = "Paid";
            $statusClass = "success";

        } elseif ($totalPaid > 0) {

            $status = "Partially Paid";
            $statusClass = "warning";

        } else {

            $status = "Unpaid";
            $statusClass = "danger";
        }

    } else {

        $error = "Student record not found.";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Fee Statement</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <style>

        /* =====================================
           GENERAL PAGE DESIGN
        ===================================== */

        body {
            background: #f4f6fb;
            min-height: 100vh;
            font-family: Arial, sans-serif;
            color: #263449;
        }

        .main-container {
            padding-top: 25px;
            padding-bottom: 30px;
        }

        /* =====================================
           BLUE PAGE HEADER
        ===================================== */

        .page-header {
            background: #355f99;
            color: white;
            padding: 25px 28px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        .page-header h2 {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .page-header p {
            margin-bottom: 0;
            font-size: 15px;
        }

        /* =====================================
           WHITE CONTENT CARDS
        ===================================== */

        .card {
            background: white;
            border: none;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .card-header {
            background: #355f99;
            color: white;
            font-weight: bold;
            padding: 15px;
        }

        .card-body {
            padding: 22px;
        }

        /* =====================================
           FINANCIAL SUMMARY CARDS
        ===================================== */

        .summary-card {
            border-left: 5px solid #355f99;
            min-height: 135px;
        }

        .summary-card h6 {
            color: #8290a0;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .summary-card h3 {
            color: #263449;
            font-size: 25px;
            font-weight: bold;
            margin-top: 15px;
        }

        /* =====================================
           STATEMENT DETAILS
        ===================================== */

        .statement-heading {
            color: #355f99;
            font-weight: bold;
        }

        .statement-details {
            background: #f4f6fb;
            padding: 20px;
            border-radius: 8px;
            line-height: 2;
        }

        .statement-details strong {
            color: #263449;
        }

        /* =====================================
           PAYMENT TABLE
        ===================================== */

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: #f4f6fb;
            color: #43536a;
            font-weight: bold;
            vertical-align: middle;
            padding: 13px;
        }

        .table td {
            vertical-align: middle;
            padding: 12px;
        }

        /* =====================================
           BUTTONS
        ===================================== */

        .btn-primary {
            background: #355f99;
            border: none;
            padding: 10px 20px;
        }

        .btn-primary:hover {
            background: #274a7b;
        }

        .btn-light {
            color: #355f99;
            font-weight: bold;
        }

        .btn-light:hover {
            background: #e9edf5;
            color: #274a7b;
        }

        /* =====================================
           PAYMENT STATUS
        ===================================== */

        .payment-status {
            border-radius: 8px;
            padding: 15px 20px;
            font-size: 16px;
        }

        /* =====================================
           FOOTER
        ===================================== */

        .footer-text {
            color: #8290a0;
            text-align: center;
            padding: 20px 10px;
            font-size: 13px;
        }

        /* =====================================
           MOBILE RESPONSIVENESS
        ===================================== */

        @media (max-width: 768px) {

            .page-header {
                padding: 20px;
            }

            .page-header h2 {
                font-size: 22px;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 15px;
            }

            .summary-card h3 {
                font-size: 22px;
            }

        }

        /* =====================================
           PRINT DESIGN
        ===================================== */

        @media print {

            body {
                background: white !important;
            }

            .no-print {
                display: none !important;
            }

            .card {
                box-shadow: none !important;
                border: 1px solid #ddd;
            }

            .table thead th {
                background: #eee !important;
                color: black !important;
            }

            .summary-card h3 {
                color: black !important;
            }

        }

    </style>


<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

<div class="container main-container">

    <!-- =====================================
         PAGE HEADER
    ====================================== -->

    <div class="page-header d-flex justify-content-between align-items-center no-print">

        <div>

            <h2>Student Fee Statement</h2>

            <p>
                View your fee payments and outstanding balance.
            </p>

        </div>

        <?php if ($role === 'admin'): ?>

            <a href="index.php" class="btn btn-light">
                Back to Fees
            </a>

        <?php else: ?>

            <a href="../student/dashboard.php" class="btn btn-light">
                Back to Dashboard
            </a>

        <?php endif; ?>

    </div>


    <!-- =====================================
         ADMIN STUDENT SELECTION
    ====================================== -->

    <?php if ($role === 'admin'): ?>

        <div class="card mb-4 no-print">

            <div class="card-header">

                Select Student

            </div>

            <div class="card-body">

                <form method="GET" class="row align-items-end">

                    <div class="col-md-8 mb-3">

                        <label class="form-label fw-bold">
                            Choose Student
                        </label>

                        <select name="student_id" class="form-select" required>

                            <option value="">
                                Choose Student
                            </option>

                            <?php while ($s = mysqli_fetch_assoc($students)): ?>

                                <option
                                    value="<?= (int)$s['student_id'] ?>"
                                    <?= $student_id === (int)$s['student_id'] ? 'selected' : '' ?>
                                >

                                    <?= htmlspecialchars(
                                        $s['first_name'] . " " . $s['last_name']
                                    ) ?>

                                    (ID: <?= (int)$s['student_id'] ?>)

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>

                    <div class="col-md-4 mb-3">

                        <button type="submit" class="btn btn-primary w-100">

                            View Fee Statement

                        </button>

                    </div>

                </form>

            </div>

        </div>

    <?php endif; ?>


    <!-- =====================================
         ERROR MESSAGE
    ====================================== -->

    <?php if ($error): ?>

        <div class="alert alert-danger">

            <?= htmlspecialchars($error) ?>

        </div>

    <?php endif; ?>


    <!-- =====================================
         FEE STATEMENT
    ====================================== -->

    <?php if ($student): ?>


        <!-- STUDENT INFORMATION -->

        <div class="card mb-4">

            <div class="card-body">

                <div class="text-center">

                    <h2 class="statement-heading">
                        STUDENT MANAGEMENT SYSTEM
                    </h2>

                    <h4>STUDENT FEE STATEMENT</h4>

                    <p class="text-muted">

                        Generated on: <?= date('d M Y') ?>

                    </p>

                </div>

                <hr>

                <div class="statement-details">

                    <div class="row">

                        <div class="col-md-6 mb-2">

                            <strong>Student Name:</strong>

                            <?= htmlspecialchars(
                                $student['first_name'] . " " . $student['last_name']
                            ) ?>

                        </div>

                        <div class="col-md-6 mb-2">

                            <strong>Student ID:</strong>

                            <?= (int)$student['student_id'] ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =====================================
             FINANCIAL SUMMARY
        ====================================== -->

        <div class="row mb-4">

            <div class="col-md-4 mb-3">

                <div class="card summary-card">

                    <div class="card-body">

                        <h6>Total Fees Charged</h6>

                        <h3>
                            KSh <?= number_format($totalFees, 2) ?>
                        </h3>

                    </div>

                </div>

            </div>


            <div class="col-md-4 mb-3">

                <div class="card summary-card">

                    <div class="card-body">

                        <h6>Total Fees Paid</h6>

                        <h3>
                            KSh <?= number_format($totalPaid, 2) ?>
                        </h3>

                    </div>

                </div>

            </div>


            <div class="col-md-4 mb-3">

                <div class="card summary-card">

                    <div class="card-body">

                        <h6>Outstanding Balance</h6>

                        <h3>
                            KSh <?= number_format($balance, 2) ?>
                        </h3>

                    </div>

                </div>

            </div>

        </div>


        <!-- =====================================
             PAYMENT STATUS
        ====================================== -->

        <div class="alert alert-<?= $statusClass ?> payment-status">

            <strong>Payment Status:</strong>

            <?= htmlspecialchars($status) ?>

        </div>


        <!-- =====================================
             PAYMENT HISTORY
        ====================================== -->

        <div class="card mb-4">

            <div class="card-header">

                <h5 class="mb-0">
                    Payment History
                </h5>

            </div>

            <div class="card-body table-responsive">

                <table class="table table-bordered table-striped">

                    <thead>

                        <tr>

                            <th>Payment ID</th>

                            <th>Payment Date</th>

                            <th>Amount Paid</th>

                            <th>Payment Method</th>

                            <th>Reference Number</th>

                            <th>Remarks</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($payments) > 0): ?>

                        <?php while ($payment = mysqli_fetch_assoc($payments)): ?>

                            <tr>

                                <td>
                                    <?= (int)$payment['payment_id'] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($payment['payment_date']) ?>
                                </td>

                                <td>

                                    KSh <?= number_format(
                                        (float)$payment['amount'], 2
                                    ) ?>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $payment['payment_method'] ?? ''
                                    ) ?>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $payment['reference_number'] ?? ''
                                    ) ?>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $payment['remarks'] ?? ''
                                    ) ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="6" class="text-center text-muted">

                                No payments recorded for this student.

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>


        <!-- =====================================
             PRINT BUTTON
        ====================================== -->

        <div class="text-center mb-4 no-print">

            <button
                onclick="window.print()"
                class="btn btn-primary btn-lg"
            >

                Print / Save PDF

            </button>

        </div>


    <?php elseif ($role === 'admin' && $student_id === 0): ?>

        <div class="card">

            <div class="card-body text-center">

                <h5>Please Select a Student</h5>

                <p class="text-muted mb-0">

                    Choose a student above to view their fee statement.

                </p>

            </div>

        </div>

    <?php endif; ?>


    <!-- FOOTER -->

    <div class="footer-text">

        Student Management System | Fee Management

    </div>

</div>

</body>

</html>