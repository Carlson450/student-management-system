
<?php
require_once "../config/db.php";

// Count students
$students = mysqli_query($conn, "SELECT COUNT(*) AS total FROM students");
$studentCount = mysqli_fetch_assoc($students)['total'];

// Count academic records
$records = mysqli_query($conn, "SELECT COUNT(*) AS total FROM academic_records");
$recordCount = mysqli_fetch_assoc($records)['total'];

// Count fee payments
$payments = mysqli_query($conn, "SELECT COUNT(*) AS total FROM fee_payments");
$paymentCount = mysqli_fetch_assoc($payments)['total'];

// Count courses
$courses = mysqli_query($conn, "SELECT COUNT(*) AS total FROM courses");
$courseCount = mysqli_fetch_assoc($courses)['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>System Reports - Chuka University</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body class="bg-light">

<div class="container mt-4 mb-5">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2>Chuka University</h2>
            <h4>System Reports Dashboard</h4>
            <p class="text-muted">
                Access student, academic and financial reports.
            </p>
        </div>

        <a href="../index.php" class="btn btn-secondary">
            Back to Dashboard
        </a>

    </div>

    <!-- Statistics -->
    <div class="row mb-4">

        <div class="col-md-3 mb-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Total Students</h6>
                    <h3><?= (int)$studentCount ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Academic Records</h6>
                    <h3><?= (int)$recordCount ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Fee Payments</h6>
                    <h3><?= (int)$paymentCount ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Total Courses</h6>
                    <h3><?= (int)$courseCount ?></h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Available Reports -->
    <h4 class="mb-3">Available Reports</h4>

    <div class="row">

        <!-- Student Reports -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5>Student Reports</h5>

                    <p class="text-muted">
                        View and manage registered student records.
                    </p>

                    <a href="../students/index.php"
                       class="btn btn-primary">
                        View Student Records
                    </a>
                </div>
            </div>
        </div>

        <!-- Academic Reports -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5>Academic Records</h5>

                    <p class="text-muted">
                        Access students' academic records and marks.
                    </p>

                    <a href="../academic_records/index.php"
                       class="btn btn-primary">
                        View Academic Records
                    </a>
                </div>
            </div>
        </div>

        <!-- Results Reports -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5>Student Results</h5>

                    <p class="text-muted">
                        View student examination results and transcripts.
                    </p>

                    <a href="../results/index.php"
                       class="btn btn-primary">
                        View Student Results
                    </a>
                </div>
            </div>
        </div>

        <!-- Fee Reports -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5>Fee Payment Reports</h5>

                    <p class="text-muted">
                        Generate and print student fee payment reports.
                    </p>

                    <a href="fees.php"
                       class="btn btn-success">
                        View Fee Reports
                    </a>
                </div>
            </div>
        </div>

        <!-- Fees Management -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5>Fees Management</h5>

                    <p class="text-muted">
                        Record payments and check student fee balances.
                    </p>

                    <a href="../fees/index.php"
                       class="btn btn-success">
                        Manage Student Fees
                    </a>
                </div>
            </div>
        </div>

    </div>

</div>

</body>
</html>
