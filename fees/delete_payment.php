
<?php
require_once "../config/db.php";

$error = "";

// Check whether a payment ID was provided
$payment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($payment_id <= 0) {
    die("Invalid payment ID.");
}

// Get payment details
$stmt = mysqli_prepare($conn, "
    SELECT
        fee_payments.*,
        students.first_name,
        students.last_name
    FROM fee_payments
    INNER JOIN students
        ON fee_payments.student_id = students.student_id
    WHERE fee_payments.payment_id = ?
");

mysqli_stmt_bind_param($stmt, "i", $payment_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$payment = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$payment) {
    die("Payment record not found.");
}

// Delete payment after confirmation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $stmt = mysqli_prepare($conn, "
        DELETE FROM fee_payments
        WHERE payment_id = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $payment_id);

    if (mysqli_stmt_execute($stmt)) {

        mysqli_stmt_close($stmt);

        header("Location: index.php?deleted=1");
        exit;

    } else {

        $error = "Unable to delete payment: " . mysqli_stmt_error($stmt);

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Delete Fee Payment - Chuka University</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body class="bg-light">

<div class="container mt-5">

    <div class="card shadow">

        <div class="card-header bg-danger text-white">
            <h4 class="mb-0">Delete Student Fee Payment</h4>
        </div>

        <div class="card-body">

            <h5 class="text-danger">
                Are you sure you want to delete this payment?
            </h5>

            <p>
                This action will permanently remove the selected payment record.
            </p>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <table class="table table-bordered">

                <tr>
                    <th>Payment ID</th>
                    <td><?= (int)$payment['payment_id'] ?></td>
                </tr>

                <tr>
                    <th>Student Name</th>
                    <td>
                        <?= htmlspecialchars(
                            $payment['first_name'] . " " . $payment['last_name']
                        ) ?>
                    </td>
                </tr>

                <tr>
                    <th>Amount Paid</th>
                    <td>
                        KSh <?= number_format((float)$payment['amount'], 2) ?>
                    </td>
                </tr>

                <tr>
                    <th>Payment Date</th>
                    <td><?= htmlspecialchars($payment['payment_date']) ?></td>
                </tr>

                <tr>
                    <th>Payment Method</th>
                    <td>
                        <?= htmlspecialchars($payment['payment_method'] ?? '') ?>
                    </td>
                </tr>

                <tr>
                    <th>Reference Number</th>
                    <td>
                        <?= htmlspecialchars($payment['reference_number'] ?? '') ?>
                    </td>
                </tr>

            </table>

            <form method="POST"
                  onsubmit="return confirm('Are you absolutely sure you want to delete this payment?');">

                <button type="submit" class="btn btn-danger">
                    Yes, Delete Payment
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
