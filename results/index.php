
<?php
require_once "../config/db.php";

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        s.student_id,
        s.first_name,
        s.last_name,
        s.email,
        s.phone,
        d.department_name,
        COUNT(ar.record_id) AS total_courses,
        ROUND(AVG(ar.marks), 2) AS average_marks
    FROM students s

    LEFT JOIN departments d
        ON s.department_id = d.department_id

    LEFT JOIN academic_records ar
        ON s.student_id = ar.student_id
";

if ($search !== '') {
    $sql .= "
        WHERE
            CAST(s.student_id AS CHAR) LIKE ?
            OR s.first_name LIKE ?
            OR s.last_name LIKE ?
            OR s.email LIKE ?
            OR d.department_name LIKE ?
    ";
}

$sql .= "
    GROUP BY
        s.student_id,
        s.first_name,
        s.last_name,
        s.email,
        s.phone,
        d.department_name
    ORDER BY s.student_id DESC
";

$stmt = mysqli_prepare($conn, $sql);

if ($search !== '') {
    $term = "%$search%";

    mysqli_stmt_bind_param(
        $stmt,
        "sssss",
        $term,
        $term,
        $term,
        $term,
        $term
    );
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$totalStudentsQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM students"
);

$totalStudents = mysqli_fetch_assoc($totalStudentsQuery)['total'];

$totalResultsQuery = mysqli_query(
    $conn,
    "SELECT COUNT(DISTINCT student_id) AS total
     FROM academic_records"
);

$totalStudentsWithResults = mysqli_fetch_assoc($totalResultsQuery)['total'];
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Results Management</title>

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

        .page-header {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .dashboard-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            margin-bottom: 20px;
        }

        .dashboard-card h3 {
            font-weight: bold;
            margin: 0;
        }

        .dashboard-card p {
            color: #6c757d;
            margin-bottom: 8px;
        }

        .table th {
            background: #212529;
            color: white;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
        }

        .results-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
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
                    Student Results Management
                </h2>

                <p class="text-muted mb-0">
                    View student academic performance and generate transcripts.
                </p>

            </div>

            <div>

                <a href="../index.php" class="btn btn-secondary">
                    Back to Dashboard
                </a>

            </div>

        </div>

    </div>


    <!-- STATISTICS -->

    <div class="row">

        <div class="col-md-6">

            <div class="dashboard-card">

                <p>Total Registered Students</p>

                <h3 class="text-primary">
                    <?= number_format($totalStudents) ?>
                </h3>

            </div>

        </div>


        <div class="col-md-6">

            <div class="dashboard-card">

                <p>Students With Academic Results</p>

                <h3 class="text-success">
                    <?= number_format($totalStudentsWithResults) ?>
                </h3>

            </div>

        </div>

    </div>


    <!-- STUDENT RESULTS TABLE -->

    <div class="results-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

            <h5 class="fw-bold mb-0">
                Student Academic Performance
            </h5>

            <form method="GET" class="d-flex gap-2">

                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Search student..."
                    value="<?= htmlspecialchars($search) ?>"
                >

                <button type="submit" class="btn btn-dark">
                    Search
                </button>

                <a href="index.php" class="btn btn-outline-secondary">
                    Reset
                </a>

            </form>

        </div>


        <div class="table-responsive">

            <table class="table table-bordered table-hover">

                <thead>

                    <tr>

                        <th>#</th>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Email</th>
                        <th>Department</th>
                        <th>Total Courses</th>
                        <th>Average Marks</th>
                        <th>Action</th>

                    </tr>

                </thead>


                <tbody>

                <?php if (mysqli_num_rows($result) > 0): ?>

                    <?php $number = 1; ?>

                    <?php while ($student = mysqli_fetch_assoc($result)): ?>

                        <tr>

                            <td>
                                <?= $number++ ?>
                            </td>

                            <td>
                                <?= (int)$student['student_id'] ?>
                            </td>

                            <td>

                                <strong>
                                    <?= htmlspecialchars(
                                        $student['first_name'] . ' ' .
                                        $student['last_name']
                                    ) ?>
                                </strong>

                            </td>

                            <td>
                                <?= htmlspecialchars($student['email']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($student['department_name'] ?? 'Not Assigned') ?>
                            </td>

                            <td>

                                <span class="badge bg-info text-dark">
                                    <?= (int)$student['total_courses'] ?>
                                </span>

                            </td>

                            <td>

                                <?php if ($student['total_courses'] > 0): ?>

                                    <strong>
                                        <?= number_format((float)$student['average_marks'], 2) ?>%
                                    </strong>

                                <?php else: ?>

                                    <span class="text-muted">
                                        No Results
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <a
                                    href="view.php?id=<?= (int)$student['student_id'] ?>"
                                    class="btn btn-sm btn-primary"
                                >
                                    View Results
                                </a>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="8" class="text-center text-muted py-4">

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
