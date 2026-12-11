
<?php
require_once "../config/db.php";

$message = "";

// Date filters
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$payment_method = $_GET['payment_method'] ?? '';

// Build query conditions
$conditions = [];
$params = [];
$types = "";

if (!empty($start_date)) {
    $conditions[] = "fee_payments.payment_date >= ?";
    $params[] = $start_date;
    $types .= "s";
}

if (!empty($end_date)) {
    $conditions[] = "fee_payments.payment_date <= ?";
    $params[] = $end_date;
    $types .= "s";
}

if (!empty($payment_method)) {
    $conditions[] = "fee_payments.payment_method = ?";
    $params[] = $payment_method;
    $types .= "s";
}

$where = "";

if (!empty($conditions)) {
    $where = "WHERE " . implode(" AND ", $conditions);
}

// Get filtered payment records
$sql = "
    SELECT
        fee_payments.*,
        students.first_name,
        students.last_name
    FROM fee_payments
    INNER JOIN students
        ON fee_payments.student_id = students.student_id
    $where
    ORDER BY fee_payments.payment_date DESC,
             fee_payments.payment_id DESC
";

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$payments = mysqli_stmt_get_result($stmt);

// Calculate report totals using the same filters
$summarySql = "
    SELECT
        COUNT(*) AS total_payments,
        COALESCE(SUM(amount), 0) AS total_amount
    FROM fee_payments
    $where
";

$summaryStmt = mysqli_prepare($conn, $summarySql);

if (!empty($params)) {
    mysqli_stmt_bind_param($summaryStmt, $types, ...$params);
}

mysqli_stmt_execute($summaryStmt);
$summaryResult = mysqli_stmt_get_result($summaryStmt);
$summary = mysqli_fetch_assoc($summaryResult);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Fee Reports - Chuka University</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <style>
        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: white !important;
            }

            .card {
                box-shadow: none !important;
            }
        }
    </style>

<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body class="bg-light">

<div class="container mt-4 mb-5">

    <div class="d-flex justify-content-between align-items-center mb-4 no-print">

        <div>
            <h2>Chuka University</h2>
            <h4>Fee Payment Reports</h4>
        </div>

        <a href="../index.php" class="btn btn-secondary">
            Back to Dashboard
        </a>

    </div>

    <!-- Filters -->
    <div class="card shadow-sm mb-4 no-print">

        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Filter Fee Payments</h5>
        </div>

        <div class="card-body">

            <form method="GET">

                <div class="row">

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Start Date</label>

                        <input type="date"
                               name="start_date"
                               class="form-control"
                               value="<?= htmlspecialchars($start_date) ?>">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">End Date</label>

                        <input type="date"
                               name="end_date"
                               class="form-control"
                               value="<?= htmlspecialchars($end_date) ?>">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Payment Method</label>

                        <select name="payment_method" class="form-select">

                            <option value="">All Payment Methods</option>

                            <?php
                            $methods = [
                                "M-Pesa",
                                "Bank Transfer",
                                "Cash",
                                "Cheque",
                                "Other"
                            ];

                            foreach ($methods as $method):
                            ?>

                                <option value="<?= htmlspecialchars($method) ?>"
                                    <?= $payment_method === $method ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($method) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

                <button type="submit" class="btn btn-primary">
                    Generate Report
                </button>

                <a href="fees.php" class="btn btn-secondary">
                    Clear Filters
                </a>

            </form>

        </div>
    </div>

    <!-- Report Summary -->
    <div class="row mb-4">

        <div class="col-md-6 mb-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Total Payments</h6>
                    <h3><?= (int)$summary['total_payments'] ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Total Amount Collected</h6>
                    <h3>
                        KSh <?= number_format((float)$summary['total_amount'], 2) ?>
                    </h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Report Table -->
    <div class="card shadow-sm">

        <div class="card-header bg-dark text-white">
            <h5 class="mb-0">Fee Payment Report</h5>
        </div>

        <div class="card-body">

            <div class="mb-3 no-print">
                <button onclick="window.print()" class="btn btn-success">
                    Print / Save PDF
                </button>
            </div>

            <div class="text-center mb-4">
                <h3>CHUKA UNIVERSITY</h3>
                <h5>STUDENT FEE PAYMENT REPORT</h5>

                <p>
                    Report Period:
                    <?= $start_date ? htmlspecialchars($start_date) : 'All Dates' ?>
                    to
                    <?= $end_date ? htmlspecialchars($end_date) : 'All Dates' ?>
                </p>
            </div>

            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead class="table-dark">
                        <tr>
                            <th>Payment ID</th>
                            <th>Student Name</th>
                            <th>Student ID</th>
                            <th>Amount Paid</th>
                            <th>Payment Date</th>
                            <th>Payment Method</th>
                            <th>Reference Number</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($payments) > 0): ?>

                        <?php while ($payment = mysqli_fetch_assoc($payments)): ?>

                            <tr>
                                <td><?= (int)$payment['payment_id'] ?></td>

                                <td>
                                    <?= htmlspecialchars(
                                        $payment['first_name'] . " " . $payment['last_name']
                                    ) ?>
                                </td>

                                <td><?= (int)$payment['student_id'] ?></td>

                                <td>
                                    KSh <?= number_format((float)$payment['amount'], 2) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($payment['payment_date']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($payment['payment_method'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($payment['reference_number'] ?? '') ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="text-center">
                                No payment records found for the selected filters.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                    <tfoot class="table-secondary">
                        <tr>
                            <th colspan="3">TOTAL</th>
                            <th>
                                KSh <?= number_format((float)$summary['total_amount'], 2) ?>
                            </th>
                            <th colspan="3"></th>
                        </tr>
                    </tfoot>

                </table>

            </div>

        </div>
    </div>

</div>

</body>
</html>
