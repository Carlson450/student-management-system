```php
<?php
session_start();

require_once __DIR__ . '/../config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// STUDENT ACCESS CONTROL
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'student' ||
    empty($_SESSION['student_id'])
) {
    header("Location: ../auth/login.php");
    exit;
}

$student_id = (int) $_SESSION['student_id'];

// FETCH STUDENT INFORMATION
$stmt = $conn->prepare("
    SELECT first_name, last_name
    FROM students
    WHERE student_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $student_id);
$stmt->execute();

$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    die("Student record not found.");
}

$studentName = $student['first_name'] . " " . $student['last_name'];

// FETCH ONLY THE LOGGED-IN STUDENT'S RESULTS
$stmt = $conn->prepare("
    SELECT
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
    ORDER BY ar.updated_at DESC
");

$stmt->bind_param("i", $student_id);
$stmt->execute();

$results = $stmt->get_result();

function clean($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$totalResults = $results->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Results - Student Portal</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            background: #f4f6fa;
            color: #263449;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            background: #17243a;
            position: fixed;
            left: 0;
            top: 0;
            padding: 25px 18px;
        }

        .sidebar h2 {
            text-align: center;
            color: white;
            margin-bottom: 35px;
            font-size: 22px;
        }

        .sidebar a {
            display: block;
            color: #d5deeb;
            text-decoration: none;
            padding: 14px;
            margin-bottom: 8px;
            border-radius: 6px;
            font-size: 14px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #315b9c;
            color: white;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .header {
            background: #315b9c;
            color: white;
            padding: 28px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .header h1 {
            margin-bottom: 10px;
        }

        .summary {
            background: white;
            padding: 22px;
            border-radius: 9px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .summary h3 {
            color: #8290a3;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .summary h2 {
            color: #17243a;
            font-size: 28px;
        }

        .section {
            background: white;
            padding: 25px;
            border-radius: 9px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .section h2 {
            margin-bottom: 20px;
            color: #17243a;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #edf0f5;
            font-size: 13px;
        }

        th {
            background: #f7f9fc;
            color: #526174;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #8290a3;
        }

        .grade {
            background: #e5f7ed;
            color: #218c52;
            padding: 6px 12px;
            border-radius: 15px;
            font-weight: bold;
        }

        .back-button {
            display: inline-block;
            margin-top: 20px;
            background: #315b9c;
            color: white;
            padding: 11px 18px;
            text-decoration: none;
            border-radius: 5px;
        }

        @media(max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main-content {
                margin-left: 0;
                padding: 15px;
            }
        }
    </style>

<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

<div class="sidebar">

    <h2>STUDENT PORTAL</h2>

    <a href="dashboard.php">Dashboard</a>

    <a href="profile.php">My Profile</a>

    <a href="dashboard.php#courses">My Courses</a>

    <a href="results.php" class="active">My Results</a>

    <a href="../fees/statement.php">Fee Statement</a>

    <a href="../results/transcript.php">My Transcript</a>

    <a href="../auth/change_password.php">Change Password</a>

    <a href="../logout.php">Logout</a>

</div>

<div class="main-content">

    <div class="header">

        <h1>My Academic Results</h1>

        <p>
            Welcome, <?= clean($studentName) ?>.
            View your published academic performance here.
        </p>

    </div>

    <div class="summary">

        <h3>TOTAL ACADEMIC RECORDS</h3>

        <h2><?= $totalResults ?></h2>

    </div>

    <div class="section">

        <h2>Academic Performance</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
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

                <?php if ($totalResults > 0): ?>

                    <?php while ($result = $results->fetch_assoc()): ?>

                        <tr>
                            <td><?= clean($result['course_code']) ?></td>

                            <td><?= clean($result['course_name']) ?></td>

                            <td><?= clean($result['academic_year']) ?></td>

                            <td><?= clean($result['semester']) ?></td>

                            <td><?= clean($result['marks']) ?></td>

                            <td>
                                <span class="grade">
                                    <?= clean($result['grade'] ?: 'Pending') ?>
                                </span>
                            </td>

                            <td><?= clean($result['remarks'] ?: 'Not provided') ?></td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty">
                            No academic results have been published yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <a href="dashboard.php" class="back-button">
            Back to Dashboard
        </a>

    </div>

</div>

</body>
</html>
```