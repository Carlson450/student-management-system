
<?php
require_once "../config/db.php";

// Validate student ID
$id = $_GET['id'] ?? '';

if (!ctype_digit((string)$id) || (int)$id < 1) {
    die("Invalid student ID.");
}

$id = (int)$id;

// Fetch student details
$stmt = mysqli_prepare(
    $conn,
    "SELECT
        s.*,
        d.department_name
     FROM students s
     LEFT JOIN departments d
        ON s.department_id = d.department_id
     WHERE s.student_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$studentResult = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($studentResult);

if (!$student) {
    die("Student not found.");
}

// Fetch academic records
$recordsStmt = mysqli_prepare(
    $conn,
    "SELECT
        ar.record_id,
        ar.academic_year,
        ar.semester,
        ar.marks,
        ar.grade,
        ar.remarks,
        c.course_code,
        c.course_name
     FROM academic_records ar
     INNER JOIN courses c
        ON ar.course_id = c.course_id
     WHERE ar.student_id = ?
     ORDER BY ar.academic_year DESC, ar.semester ASC"
);

mysqli_stmt_bind_param($recordsStmt, "i", $id);
mysqli_stmt_execute($recordsStmt);

$recordsResult = mysqli_stmt_get_result($recordsStmt);

$records = [];
$totalMarks = 0;
$totalCourses = 0;

while ($row = mysqli_fetch_assoc($recordsResult)) {
    $records[] = $row;
    $totalMarks += (float)$row['marks'];
    $totalCourses++;
}

// Calculate average
$averageMarks = $totalCourses > 0
    ? $totalMarks / $totalCourses
    : 0;

// Calculate overall performance
if ($totalCourses === 0) {
    $overallGrade = "N/A";
    $overallRemarks = "No Academic Results";
} elseif ($averageMarks >= 70) {
    $overallGrade = "A";
    $overallRemarks = "Excellent";
} elseif ($averageMarks >= 60) {
    $overallGrade = "B";
    $overallRemarks = "Very Good";
} elseif ($averageMarks >= 50) {
    $overallGrade = "C";
    $overallRemarks = "Good";
} elseif ($averageMarks >= 40) {
    $overallGrade = "D";
    $overallRemarks = "Pass";
} else {
    $overallGrade = "F";
    $overallRemarks = "Fail";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Academic Results</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>

        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .main-container {
            margin-top: 35px;
            margin-bottom: 40px;
        }

        .profile-card,
        .results-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            margin-bottom: 25px;
        }

        .page-header {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .info-label {
            color: #6c757d;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .info-value {
            font-weight: bold;
            font-size: 16px;
        }

        .stat-card {
            background: #f1f5ff;
            padding: 20px;
            border-radius: 10px;
            height: 100%;
        }

        .stat-card h3 {
            font-weight: bold;
            color: #0d6efd;
        }

        .table th {
            background: #212529;
            color: white;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
        }

        @media print {

            body {
                background: white;
            }

            .no-print {
                display: none !important;
            }

            .profile-card,
            .results-card,
            .page-header {
                box-shadow: none;
                border: 1px solid #ddd;
            }

            .main-container {
                margin-top: 0;
            }

        }

    </style>


<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

<div class="container main-container">

    <!-- PAGE HEADER -->

    <div class="page-header">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

            <div>

                <h2 class="fw-bold mb-1">
                    Student Academic Results
                </h2>

                <p class="text-muted mb-0">
                    Complete academic performance report.
                </p>

            </div>

            <div class="d-flex gap-2 flex-wrap no-print">

                <!-- NEW TRANSCRIPT BUTTON -->

                <a href="transcript.php?id=<?= (int)$student['student_id'] ?>"
                   class="btn btn-primary">
                    Generate Academic Transcript
                </a>

                <button onclick="window.print()" class="btn btn-success">
                    Print Results
                </button>

                <a href="index.php" class="btn btn-secondary">
                    Back to Results
                </a>

            </div>

        </div>

    </div>


    <!-- STUDENT INFORMATION -->

    <div class="profile-card">

        <h5 class="fw-bold mb-4">
            Student Information
        </h5>

        <div class="row g-4">

            <div class="col-md-4">

                <p class="info-label">Student ID</p>

                <p class="info-value">
                    <?= htmlspecialchars($student['student_id']) ?>
                </p>

            </div>

            <div class="col-md-4">

                <p class="info-label">Full Name</p>

                <p class="info-value">
                    <?= htmlspecialchars(
                        $student['first_name'] . ' ' .
                        $student['last_name']
                    ) ?>
                </p>

            </div>

            <div class="col-md-4">

                <p class="info-label">Email Address</p>

                <p class="info-value">
                    <?= htmlspecialchars($student['email']) ?>
                </p>

            </div>

            <div class="col-md-4">

                <p class="info-label">Phone Number</p>

                <p class="info-value">
                    <?= htmlspecialchars($student['phone'] ?? 'Not Provided') ?>
                </p>

            </div>

            <div class="col-md-4">

                <p class="info-label">Department</p>

                <p class="info-value">
                    <?= htmlspecialchars($student['department_name'] ?? 'Not Assigned') ?>
                </p>

            </div>

            <div class="col-md-4">

                <p class="info-label">Date of Birth</p>

                <p class="info-value">
                    <?= htmlspecialchars($student['date_of_birth'] ?? 'Not Provided') ?>
                </p>

            </div>

        </div>

    </div>


    <!-- ACADEMIC SUMMARY -->

    <div class="row mb-4">

        <div class="col-md-3 mb-3">

            <div class="stat-card">

                <p class="text-muted mb-1">
                    Total Courses
                </p>

                <h3>
                    <?= $totalCourses ?>
                </h3>

            </div>

        </div>


        <div class="col-md-3 mb-3">

            <div class="stat-card">

                <p class="text-muted mb-1">
                    Average Marks
                </p>

                <h3>
                    <?= number_format($averageMarks, 2) ?>%
                </h3>

            </div>

        </div>


        <div class="col-md-3 mb-3">

            <div class="stat-card">

                <p class="text-muted mb-1">
                    Overall Grade
                </p>

                <h3>
                    <?= htmlspecialchars($overallGrade) ?>
                </h3>

            </div>

        </div>


        <div class="col-md-3 mb-3">

            <div class="stat-card">

                <p class="text-muted mb-1">
                    Performance
                </p>

                <h5 class="fw-bold text-primary mt-2">
                    <?= htmlspecialchars($overallRemarks) ?>
                </h5>

            </div>

        </div>

    </div>


    <!-- COURSE RESULTS -->

    <div class="results-card">

        <h5 class="fw-bold mb-4">
            Academic Results
        </h5>

        <div class="table-responsive">

            <table class="table table-bordered table-hover">

                <thead>

                    <tr>

                        <th>#</th>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Academic Year</th>
                        <th>Semester</th>
                        <th>Marks</th>
                        <th>Grade</th>
                        <th>Remarks</th>

                    </tr>

                </thead>

                <tbody>

                <?php if ($totalCourses > 0): ?>

                    <?php $number = 1; ?>

                    <?php foreach ($records as $record): ?>

                        <tr>

                            <td>
                                <?= $number++ ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($record['course_code']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($record['course_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($record['academic_year']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($record['semester']) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= number_format((float)$record['marks'], 2) ?>%
                                </strong>
                            </td>

                            <td>

                                <span class="badge bg-primary">
                                    <?= htmlspecialchars($record['grade'] ?? '') ?>
                                </span>

                            </td>

                            <td>
                                <?= htmlspecialchars($record['remarks'] ?? '') ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="8" class="text-center text-muted py-4">
                            No academic results available for this student.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

                <?php if ($totalCourses > 0): ?>

                    <tfoot>

                        <tr class="table-light">

                            <th colspan="5" class="text-end">
                                Overall Average
                            </th>

                            <th colspan="3">
                                <?= number_format($averageMarks, 2) ?>%
                            </th>

                        </tr>

                    </tfoot>

                <?php endif; ?>

            </table>

        </div>

    </div>


    <!-- FOOTER -->

    <div class="text-center text-muted mb-4">

        <p>
            End of Student Academic Results Report.
        </p>

    </div>

</div>

</body>

</html>
