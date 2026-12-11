
<?php
require_once "../config/db.php";

$message = "";
$error = "";

// Save or update student fee structure
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $student_id = (int)($_POST['student_id'] ?? 0);
    $total_fees = (float)($_POST['total_fees'] ?? 0);

    if ($student_id <= 0 || $total_fees <= 0) {
        $error = "Please select a student and enter a valid fee amount.";
    } else {

        $check = mysqli_prepare($conn,
            "SELECT student_id FROM students WHERE student_id = ?"
        );

        mysqli_stmt_bind_param($check, "i", $student_id);
        mysqli_stmt_execute($check);
        $studentExists = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($studentExists) === 0) {
            $error = "Selected student does not exist.";
        } else {

            $stmt = mysqli_prepare($conn, "
                INSERT INTO student_fee_structure (student_id, total_fees)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE total_fees = VALUES(total_fees)
            ");

            mysqli_stmt_bind_param($stmt, "id", $student_id, $total_fees);

            if (mysqli_stmt_execute($stmt)) {
                $message = "Student fee structure saved successfully!";
            } else {
                $error = "Unable to save fee structure: " . mysqli_stmt_error($stmt);
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($check);
    }
}

// Get students for dropdown
$students = mysqli_query($conn, "
    SELECT student_id, first_name, last_name
    FROM students
    ORDER BY first_name ASC
");

// Get fee structures
$structures = mysqli_query($conn, "
    SELECT
        s.student_id,
        s.first_name,
        s.last_name,
        COALESCE(f.total_fees, 0) AS total_fees
    FROM students s
    LEFT JOIN student_fee_structure f
        ON s.student_id = f.student_id
    ORDER BY s.first_name ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Fee Structure - Chuka University</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body class="bg-light">

<div class="container mt-4 mb-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Chuka University</h2>
            <h4>Student Fee Structure</h4>
        </div>

        <a href="index.php" class="btn btn-secondary">
            Back to Fees
        </a>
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

    <!-- Fee Structure Form -->
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Assign Student Fees</h5>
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
                        <label class="form-label">Total Fees (KSh)</label>

                        <input type="number"
                               name="total_fees"
                               class="form-control"
                               min="0.01"
                               step="0.01"
                               placeholder="Enter total fees"
                               required>
                    </div>

                </div>

                <button type="submit" class="btn btn-primary">
                    Save Fee Structure
                </button>

            </form>

        </div>
    </div>

    <!-- Fee Structure Records -->
    <div class="card shadow-sm">

        <div class="card-header bg-dark text-white">
            <h5 class="mb-0">Student Fee Structures</h5>
        </div>

        <div class="card-body table-responsive">

            <table class="table table-bordered table-striped">

                <thead class="table-dark">
                    <tr>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Total Fees (KSh)</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($structures) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($structures)): ?>

                        <tr>
                            <td><?= (int)$row['student_id'] ?></td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['first_name'] . " " . $row['last_name']
                                ) ?>
                            </td>

                            <td>
                                <?php if ((float)$row['total_fees'] > 0): ?>
                                    KSh <?= number_format((float)$row['total_fees'], 2) ?>
                                <?php else: ?>
                                    Not Assigned
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ((float)$row['total_fees'] > 0): ?>
                                    <span class="badge bg-success">Assigned</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Pending</span>
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="text-center">
                            No students found.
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
