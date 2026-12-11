
<?php
require_once "../config/db.php";

$error = "";
$success = "";

// Get payment ID
$payment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($payment_id <= 0) {
    die("Invalid payment ID.");
}

// Update payment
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
            UPDATE fee_payments
            SET student_id = ?,
                amount = ?,
                payment_date = ?,
                payment_method = ?,
                reference_number = ?,
                remarks = ?
            WHERE payment_id = ?
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "idssssi",
            $student_id,
            $amount,
            $payment_date,
            $payment_method,
            $reference_number,
            $remarks,
            $payment_id
        );

        if (mysqli_stmt_execute($stmt)) {
            $success = "Payment updated successfully!";
        } else {
            $error = "Unable to update payment: " . mysqli_stmt_error($stmt);
        }

        mysqli_stmt_close($stmt);
    }
}

// Get payment details
$stmt = mysqli_prepare($conn, "
    SELECT *
    FROM fee_payments
    WHERE payment_id = ?
");

mysqli_stmt_bind_param($stmt, "i", $payment_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$payment = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$payment) {
    die("Payment record not found.");
}

// Get students
$students = mysqli_query($conn, "
    SELECT student_id, first_name, last_name
    FROM students
    ORDER BY first_name ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Fee Payment - Chuka University</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body class="bg-light">

<div class="container mt-5 mb-5">

    <div class="card shadow">

        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Edit Student Fee Payment</h4>
        </div>

        <div class="card-body">

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">

                    <label class="form-label">Select Student</label>

                    <select name="student_id" class="form-select" required>

                        <?php while ($student = mysqli_fetch_assoc($students)): ?>

                            <option value="<?= (int)$student['student_id'] ?>"
                                <?= (int)$payment['student_id'] === (int)$student['student_id'] ? 'selected' : '' ?>>

                                <?= htmlspecialchars(
                                    $student['first_name'] . " " . $student['last_name']
                                ) ?>

                                (ID: <?= (int)$student['student_id'] ?>)

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="mb-3">

                    <label class="form-label">Amount Paid (KSh)</label>

                    <input type="number"
                           name="amount"
                           class="form-control"
                           min="0.01"
                           step="0.01"
                           value="<?= htmlspecialchars($payment['amount']) ?>"
                           required>

                </div>

                <div class="mb-3">

                    <label class="form-label">Payment Date</label>

                    <input type="date"
                           name="payment_date"
                           class="form-control"
                           value="<?= htmlspecialchars($payment['payment_date']) ?>"
                           required>

                </div>

                <div class="mb-3">

                    <label class="form-label">Payment Method</label>

                    <select name="payment_method" class="form-select">

                        <option value="">Select Method</option>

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
                                <?= $payment['payment_method'] === $method ? 'selected' : '' ?>>

                                <?= htmlspecialchars($method) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="mb-3">

                    <label class="form-label">Reference Number</label>

                    <input type="text"
                           name="reference_number"
                           class="form-control"
                           value="<?= htmlspecialchars($payment['reference_number'] ?? '') ?>">

                </div>

                <div class="mb-3">

                    <label class="form-label">Remarks</label>

                    <textarea name="remarks"
                              class="form-control"
                              rows="3"><?= htmlspecialchars($payment['remarks'] ?? '') ?></textarea>

                </div>

                <button type="submit" class="btn btn-primary">
                    Update Payment
                </button>

                <a href="index.php" class="btn btn-secondary">
                    Cancel
                </a>

            </form>

        </div>

    </div>

</div>

</body>
</html>
