
<?php
require_once "../config/db.php";

// Get student fee balances
$balances = mysqli_query($conn, "
    SELECT
        s.student_id,
        s.first_name,
        s.last_name,

        COALESCE(f.total_fees, 0) AS total_fees,

        COALESCE(p.total_paid, 0) AS total_paid,

        GREATEST(
            COALESCE(f.total_fees, 0) - COALESCE(p.total_paid, 0),
            0
        ) AS balance

    FROM students s

    LEFT JOIN student_fee_structure f
        ON s.student_id = f.student_id

    LEFT JOIN (
        SELECT
            student_id,
            SUM(amount) AS total_paid
        FROM fee_payments
        GROUP BY student_id
    ) p ON s.student_id = p.student_id

    ORDER BY s.first_name ASC
");

$totalFees = 0;
$totalPaid = 0;
$totalBalance = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Fee Balances - Chuka University</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body class="bg-light">

<div class="container mt-4 mb-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Chuka University</h2>
            <h4>Student Fee Balances</h4>
        </div>

        <a href="index.php" class="btn btn-secondary">
            Back to Fees
        </a>
    </div>

    <div class="card shadow-sm">

        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Student Financial Statements</h5>
        </div>

        <div class="card-body table-responsive">

            <table class="table table-bordered table-striped">

                <thead class="table-dark">
                    <tr>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Total Fees (KSh)</th>
                        <th>Total Paid (KSh)</th>
                        <th>Balance (KSh)</th>
                        <th>Payment Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($balances && mysqli_num_rows($balances) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($balances)): ?>

                        <?php
                        $fees = (float)$row['total_fees'];
                        $paid = (float)$row['total_paid'];
                        $balance = (float)$row['balance'];

                        $totalFees += $fees;
                        $totalPaid += $paid;
                        $totalBalance += $balance;

                        if ($fees <= 0) {
                            $status = "Fee Not Assigned";
                            $badge = "bg-secondary";
                        } elseif ($balance <= 0 && $paid >= $fees) {
                            $status = "Paid";
                            $badge = "bg-success";
                        } elseif ($paid > 0) {
                            $status = "Partially Paid";
                            $badge = "bg-warning text-dark";
                        } else {
                            $status = "Unpaid";
                            $badge = "bg-danger";
                        }
                        ?>

                        <tr>
                            <td><?= (int)$row['student_id'] ?></td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['first_name'] . " " . $row['last_name']
                                ) ?>
                            </td>

                            <td>
                                KSh <?= number_format($fees, 2) ?>
                            </td>

                            <td>
                                KSh <?= number_format($paid, 2) ?>
                            </td>

                            <td>
                                KSh <?= number_format($balance, 2) ?>
                            </td>

                            <td>
                                <span class="badge <?= $badge ?>">
                                    <?= htmlspecialchars($status) ?>
                                </span>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="text-center">
                            No student records found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

                <tfoot class="table-secondary">
                    <tr>
                        <th colspan="2">TOTAL</th>

                        <th>
                            KSh <?= number_format($totalFees, 2) ?>
                        </th>

                        <th>
                            KSh <?= number_format($totalPaid, 2) ?>
                        </th>

                        <th>
                            KSh <?= number_format($totalBalance, 2) ?>
                        </th>

                        <th></th>
                    </tr>
                </tfoot>

            </table>

        </div>
    </div>

</div>

</body>
</html>
