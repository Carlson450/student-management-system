
<?php
require_once "../config/db.php";

$message = "";
$error = "";

// Show success message after deleting a payment
if (isset($_GET['deleted']) && $_GET['deleted'] == '1') {
    $message = "Fee payment deleted successfully!";
}

// Record a new fee payment
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $student_id = (int)($_POST['student_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $payment_date = $_POST['payment_date'] ?? '';
    $payment_method = trim($_POST['payment_method'] ?? '');
    $reference_number = trim($_POST['reference_number'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');

    if ($student_id <= 0 || $amount <= 0 || empty($payment_date)) {
        $error = "Please enter valid payment details.";
    } else {

        $stmt = mysqli_prepare($conn, "
            INSERT INTO fee_payments
            (student_id, amount, payment_date, payment_method, reference_number, remarks)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "idssss",
            $student_id,
            $amount,
            $payment_date,
            $payment_method,
            $reference_number,
            $remarks
        );

        if (mysqli_stmt_execute($stmt)) {
            $message = "Fee payment recorded successfully!";
        } else {
            $error = "Unable to record payment: " . mysqli_stmt_error($stmt);
        }

        mysqli_stmt_close($stmt);
    }
}

// Get students
$students = mysqli_query($conn, "
    SELECT student_id, first_name, last_name
    FROM students
    ORDER BY first_name ASC
");

// Get payment summary
$summary = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_payments,
        COALESCE(SUM(amount), 0) AS total_amount
    FROM fee_payments
");

$summaryData = mysqli_fetch_assoc($summary);

// Get all fee payments
$payments = mysqli_query($conn, "
    SELECT
        fee_payments.*,
        students.first_name,
        students.last_name
    FROM fee_payments
    INNER JOIN students
        ON fee_payments.student_id = students.student_id
    ORDER BY fee_payments.payment_date DESC,
             fee_payments.payment_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Fees Management - Chuka University</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body class="bg-light">

<div class="container mt-4 mb-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">

        <div>
            <h2>Chuka University</h2>
            <h4>Fees Management</h4>
        </div>

        <div class="d-flex flex-wrap gap-2">

            <a href="../index.php" class="btn btn-secondary">
                Back to Dashboard
            </a>

            <a href="structure.php" class="btn btn-primary">
                Student Fee Structure
            </a>

            <a href="balances.php" class="btn btn-success">
                View Student Balances
            </a>

            <a href="statement.php" class="btn btn-info">
                Student Fee Statements
            </a>

        </div>

    </div>

    <?php if ($message): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- Payment Summary -->
    <div class="row mb-4">

        <div class="col-md-6 mb-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Total Payments</h6>
                    <h3><?= (int)$summaryData['total_payments'] ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Total Fees Collected</h6>
                    <h3>
                        KSh <?= number_format((float)$summaryData['total_amount'], 2) ?>
                    </h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Record Payment Form -->
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Record Student Fee Payment</h5>
        </div>

        <div class="card-body">

            <form method="POST">

                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Select Student</label>

                        <select name="student_id" class="form-select" required>
                            <option value="">Choose Student</option>

                            <?php while ($student = mysqli_fetch_assoc($students)): ?>
                                <option value="<?= (int)$student['student_id'] ?>">
                                    <?= htmlspecialchars(
                                        $student['first_name'] . " " . $student['last_name']
                                    ) ?>
                                    (ID: <?= (int)$student['student_id'] ?>)
                                </option>
                            <?php endwhile; ?>

                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Amount Paid (KSh)</label>

                        <input type="number"
                               name="amount"
                               class="form-control"
                               min="0.01"
                               step="0.01"
                               required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Payment Date</label>

                        <input type="date"
                               name="payment_date"
                               class="form-control"
                               value="<?= date('Y-m-d') ?>"
                               required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Payment Method</label>

                        <select name="payment_method" class="form-select">
                            <option value="">Select Method</option>
                            <option value="M-Pesa">M-Pesa</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Cash">Cash</option>
                            <option value="Cheque">Cheque</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Reference Number</label>

                        <input type="text"
                               name="reference_number"
                               class="form-control"
                               placeholder="Enter transaction reference">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Remarks</label>

                        <input type="text"
                               name="remarks"
                               class="form-control"
                               placeholder="Optional remarks">
                    </div>

                </div>

                <button type="submit" class="btn btn-primary">
                    Record Payment
                </button>

            </form>

        </div>
    </div>

    <!-- Payment Records -->
    <div class="card shadow-sm">

        <div class="card-header bg-dark text-white">
            <h5 class="mb-0">Student Fee Payment Records</h5>
        </div>

        <div class="card-body table-responsive">

            <table class="table table-bordered table-striped">

                <thead class="table-dark">
                    <tr>
                        <th>Payment ID</th>
                        <th>Student</th>
                        <th>Amount Paid</th>
                        <th>Payment Date</th>
                        <th>Payment Method</th>
                        <th>Reference Number</th>
                        <th>Remarks</th>
                        <th>Action</th>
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

                            <td>
                                <?= htmlspecialchars($payment['remarks'] ?? '') ?>
                            </td>

                            <td>
                                <div class="d-flex gap-2">

                                    <a href="edit_payment.php?id=<?= (int)$payment['payment_id'] ?>"
                                       class="btn btn-sm btn-primary">
                                        Edit
                                    </a>

                                    <a href="delete_payment.php?id=<?= (int)$payment['payment_id'] ?>"
                                       class="btn btn-sm btn-danger">
                                        Delete
                                    </a>

                                </div>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="text-center">
                            No fee payments recorded yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>
    </div>

</div>

</body>
</html>
