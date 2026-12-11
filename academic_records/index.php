
<?php
require_once "../config/db.php";

$search = trim($_GET['search'] ?? '');

// Count academic records
$countQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM academic_records"
);

$totalRecords = mysqli_fetch_assoc($countQuery)['total'];

// Fetch academic records
$sql = "
    SELECT
        ar.record_id,
        ar.student_id,
        ar.course_id,
        ar.academic_year,
        ar.semester,
        ar.marks,
        ar.grade,
        ar.remarks,
        s.first_name,
        s.last_name,
        c.course_code,
        c.course_name
    FROM academic_records ar
    INNER JOIN students s ON ar.student_id = s.student_id
    INNER JOIN courses c ON ar.course_id = c.course_id
";

if ($search !== '') {
    $sql .= "
        WHERE
            CAST(ar.student_id AS CHAR) LIKE ?
            OR s.first_name LIKE ?
            OR s.last_name LIKE ?
            OR c.course_code LIKE ?
            OR c.course_name LIKE ?
            OR ar.academic_year LIKE ?
            OR ar.semester LIKE ?
    ";
}

$sql .= " ORDER BY ar.record_id DESC";

$stmt = mysqli_prepare($conn, $sql);

if ($search !== '') {
    $term = "%$search%";

    mysqli_stmt_bind_param(
        $stmt,
        "sssssss",
        $term,
        $term,
        $term,
        $term,
        $term,
        $term,
        $term
    );
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Academic Records</title>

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
            background: #ffffff;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .records-card {
            background: #ffffff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .table th {
            background: #212529;
            color: white;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
        }

        .count-card {
            background: #e8f0ff;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .count-card h3 {
            color: #0d6efd;
            margin: 0;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            align-items: center;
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
                    Student Academic Records
                </h2>

                <p class="text-muted mb-0">
                    Manage student marks, grades and academic performance.
                </p>

            </div>

            <div>

                <a href="add.php" class="btn btn-primary">
                    + Add Academic Record
                </a>

                <a href="../index.php" class="btn btn-secondary">
                    Back to Dashboard
                </a>

            </div>

        </div>

    </div>


    <!-- TOTAL RECORDS -->

    <div class="count-card">

        <div class="row align-items-center">

            <div class="col-md-6">

                <h6 class="text-muted mb-1">
                    Total Academic Records
                </h6>

                <h3>
                    <?= number_format($totalRecords) ?>
                </h3>

            </div>

            <div class="col-md-6 text-md-end">

                <span class="text-muted">
                    Academic performance management
                </span>

            </div>

        </div>

    </div>


    <!-- SUCCESS MESSAGES -->

    <?php if (isset($_GET['success'])): ?>

        <div class="alert alert-success">
            Academic record saved successfully!
        </div>

    <?php endif; ?>


    <?php if (isset($_GET['updated'])): ?>

        <div class="alert alert-success">
            Academic record updated successfully!
        </div>

    <?php endif; ?>


    <?php if (isset($_GET['deleted'])): ?>

        <div class="alert alert-success">
            Academic record deleted successfully!
        </div>

    <?php endif; ?>


    <!-- ERROR MESSAGES -->

    <?php if (isset($_GET['error'])): ?>

        <div class="alert alert-danger">

            <?php if ($_GET['error'] === 'invalid'): ?>

                Invalid academic record ID.

            <?php elseif ($_GET['error'] === 'notfound'): ?>

                Academic record was not found.

            <?php else: ?>

                Unable to delete the academic record. Please try again.

            <?php endif; ?>

        </div>

    <?php endif; ?>


    <!-- ACADEMIC RECORDS TABLE -->

    <div class="records-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

            <h5 class="fw-bold mb-0">
                Academic Records List
            </h5>

            <!-- SEARCH FORM -->

            <form method="GET" class="d-flex gap-2">

                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Search student, course..."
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
                        <th>Course</th>
                        <th>Academic Year</th>
                        <th>Semester</th>
                        <th>Marks</th>
                        <th>Grade</th>
                        <th>Remarks</th>
                        <th>Action</th>

                    </tr>

                </thead>


                <tbody>

                <?php if (mysqli_num_rows($result) > 0): ?>

                    <?php $number = 1; ?>

                    <?php while ($record = mysqli_fetch_assoc($result)): ?>

                        <tr>

                            <td>
                                <?= $number++ ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($record['student_id']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $record['first_name'] . ' ' .
                                    $record['last_name']
                                ) ?>
                            </td>

                            <td>

                                <strong>
                                    <?= htmlspecialchars($record['course_code']) ?>
                                </strong>

                                <br>

                                <small class="text-muted">
                                    <?= htmlspecialchars($record['course_name']) ?>
                                </small>

                            </td>

                            <td>
                                <?= htmlspecialchars($record['academic_year']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($record['semester']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($record['marks']) ?>%
                            </td>

                            <td>

                                <span class="badge bg-primary">
                                    <?= htmlspecialchars($record['grade'] ?? '') ?>
                                </span>

                            </td>

                            <td>
                                <?= htmlspecialchars($record['remarks'] ?? '') ?>
                            </td>

                            <!-- ACTION BUTTONS -->

                            <td>

                                <div class="action-buttons">

                                    <!-- EDIT BUTTON -->

                                    <a
                                        href="edit.php?id=<?= (int)$record['record_id'] ?>"
                                        class="btn btn-sm btn-warning"
                                    >
                                        Edit
                                    </a>


                                    <!-- DELETE BUTTON -->

                                    <form
                                        method="POST"
                                        action="delete.php"
                                        onsubmit="return confirm('Are you sure you want to delete this academic record?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="record_id"
                                            value="<?= (int)$record['record_id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-danger"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="10" class="text-center text-muted py-4">

                            <?php if ($search !== ''): ?>

                                No academic records match your search.

                            <?php else: ?>

                                No academic records have been added yet.

                            <?php endif; ?>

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
