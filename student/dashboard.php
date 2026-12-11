<?php
session_start();

require_once __DIR__ . '/../config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ==========================================
// STUDENT ACCESS CONTROL
// ==========================================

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

// ==========================================
// FETCH STUDENT INFORMATION
// ==========================================

$stmt = $conn->prepare("
    SELECT
        s.student_id,
        s.first_name,
        s.last_name,
        s.email,
        s.phone,
        s.date_of_birth,
        s.department_id,
        d.department_name
    FROM students s
    LEFT JOIN departments d
        ON s.department_id = d.department_id
    WHERE s.student_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $student_id);
$stmt->execute();

$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

$studentName = $student['first_name'] . " " . $student['last_name'];

// ==========================================
// COUNT ACTIVE COURSES
// ==========================================

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM enrolments
    WHERE student_id = ?
    AND status = 'Active'
");

$stmt->bind_param("i", $student_id);
$stmt->execute();

$totalCourses = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// ==========================================
// COUNT ACADEMIC RECORDS
// ==========================================

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM academic_records
    WHERE student_id = ?
");

$stmt->bind_param("i", $student_id);
$stmt->execute();

$totalResults = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// ==========================================
// CALCULATE AVERAGE MARKS
// ==========================================

$stmt = $conn->prepare("
    SELECT AVG(marks) AS average_marks
    FROM academic_records
    WHERE student_id = ?
");

$stmt->bind_param("i", $student_id);
$stmt->execute();

$average = $stmt->get_result()->fetch_assoc()['average_marks'];
$stmt->close();

$average = $average !== null
    ? number_format((float)$average, 2)
    : "N/A";

// ==========================================
// FETCH ENROLLED COURSES
// ==========================================

$stmt = $conn->prepare("
    SELECT
        c.course_code,
        c.course_name,
        e.enrolment_date,
        e.status
    FROM enrolments e
    INNER JOIN courses c
        ON e.course_id = c.course_id
    WHERE e.student_id = ?
    ORDER BY e.enrolment_date DESC
");

$stmt->bind_param("i", $student_id);
$stmt->execute();

$courses = $stmt->get_result();
$stmt->close();

// ==========================================
// FETCH RECENT RESULTS
// ==========================================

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
    LIMIT 10
");

$stmt->bind_param("i", $student_id);
$stmt->execute();

$results = $stmt->get_result();
$stmt->close();

// ==========================================
// SAFE OUTPUT FUNCTION
// ==========================================

function clean($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Dashboard</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f4f6fa;
    color: #263449;
}

/* SIDEBAR */

.sidebar {
    width: 250px;
    height: 100vh;
    background: #17243a;
    position: fixed;
    left: 0;
    top: 0;
    padding: 25px 18px;
    color: white;
    overflow-y: auto;
}

.sidebar h2 {
    text-align: center;
    margin-bottom: 35px;
    font-size: 23px;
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

/* MAIN CONTENT */

.main-content {
    margin-left: 250px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.topbar h1 {
    font-size: 25px;
}

.topbar p {
    color: #8290a3;
    margin-top: 7px;
}

.logout {
    background: #c0392b;
    color: white;
    padding: 11px 18px;
    text-decoration: none;
    border-radius: 5px;
    font-size: 13px;
}

/* WELCOME SECTION */

.welcome {
    background: #315b9c;
    color: white;
    padding: 28px;
    border-radius: 10px;
    margin-bottom: 25px;
}

.welcome h2 {
    margin-bottom: 10px;
}

/* STATISTICS */

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 9px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.card h3 {
    font-size: 14px;
    color: #8290a3;
    margin-bottom: 15px;
}

.card h2 {
    font-size: 27px;
    color: #17243a;
}

/* CONTENT SECTIONS */

.section {
    background: white;
    padding: 25px;
    border-radius: 9px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    scroll-margin-top: 20px;
}

.section h2 {
    margin-bottom: 20px;
    font-size: 19px;
}

/* TABLE */

.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
}

th {
    background: #f7f9fc;
    color: #526174;
}

.status {
    background: #e5f7ed;
    color: #218c52;
    padding: 6px 10px;
    border-radius: 15px;
    font-size: 11px;
}

.profile-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.profile-item {
    padding: 12px;
    background: #f7f9fc;
    border-radius: 6px;
}

.profile-item strong {
    display: block;
    font-size: 12px;
    color: #8290a3;
    margin-bottom: 7px;
}

.profile-item span {
    font-size: 14px;
}

.empty {
    color: #8290a3;
    padding: 20px;
    text-align: center;
}

/* PROFILE BUTTON */

.profile-button {
    display: inline-block;
    background: #315b9c;
    color: white;
    padding: 10px 16px;
    text-decoration: none;
    border-radius: 5px;
    font-size: 13px;
    margin-top: 20px;
}

.profile-button:hover {
    background: #244779;
}

/* RESULTS BUTTON */

.results-button {
    display: inline-block;
    background: #315b9c;
    color: white;
    padding: 10px 16px;
    text-decoration: none;
    border-radius: 5px;
    font-size: 13px;
    margin-top: 20px;
}

.results-button:hover {
    background: #244779;
}

/* RESPONSIVE DESIGN */

@media(max-width: 900px) {

    .sidebar {
        width: 190px;
    }

    .main-content {
        margin-left: 190px;
    }

    .stats {
        grid-template-columns: 1fr;
    }

}

@media(max-width: 600px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main-content {
        margin-left: 0;
        padding: 15px;
    }

    .profile-grid {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
        gap: 15px;
        flex-direction: column;
    }

}

</style>


<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <h2>STUDENT PORTAL</h2>

    <a href="dashboard.php" class="active">
        Dashboard
    </a>

    <a href="profile.php">
        My Profile
    </a>

    <a href="#courses">
        My Courses
    </a>

    <!-- UPDATED RESULTS LINK -->
    <a href="results.php">
        My Results
    </a>

    <a href="../fees/statement.php">
        Fee Statement
    </a>

    <a href="../results/transcript.php">
        My Transcript
    </a>

    <a href="../auth/change_password.php">
        Change Password
    </a>

    <a href="../logout.php">
        Logout
    </a>

</div>

<!-- MAIN CONTENT -->

<div class="main-content">

    <div class="topbar">

        <div>
            <h1>Student Dashboard</h1>
            <p>Student Management System</p>
        </div>

        <a href="../logout.php" class="logout">
            Logout
        </a>

    </div>

    <!-- WELCOME -->

    <div class="welcome">

        <h2>
            Welcome, <?= clean($studentName) ?>!
        </h2>

        <p>
            Welcome to your student portal.
            Here you can monitor your academic progress
            and access your student information.
        </p>

    </div>

    <!-- STATISTICS -->

    <div class="stats">

        <div class="card">

            <h3>ACTIVE COURSES</h3>

            <h2><?= $totalCourses ?></h2>

        </div>

        <div class="card">

            <h3>ACADEMIC RECORDS</h3>

            <h2><?= $totalResults ?></h2>

        </div>

        <div class="card">

            <h3>AVERAGE MARKS</h3>

            <h2><?= clean($average) ?></h2>

        </div>

    </div>

    <!-- STUDENT PROFILE -->

    <div class="section" id="profile">

        <h2>My Personal Information</h2>

        <div class="profile-grid">

            <div class="profile-item">
                <strong>Student ID</strong>
                <span><?= clean($student['student_id']) ?></span>
            </div>

            <div class="profile-item">
                <strong>Full Name</strong>
                <span><?= clean($studentName) ?></span>
            </div>

            <div class="profile-item">
                <strong>Email Address</strong>
                <span><?= clean($student['email']) ?></span>
            </div>

            <div class="profile-item">
                <strong>Phone Number</strong>
                <span><?= clean($student['phone'] ?: 'Not provided') ?></span>
            </div>

            <div class="profile-item">
                <strong>Date of Birth</strong>
                <span><?= clean($student['date_of_birth'] ?: 'Not provided') ?></span>
            </div>

            <div class="profile-item">
                <strong>Department</strong>
                <span><?= clean($student['department_name'] ?: 'Not assigned') ?></span>
            </div>

        </div>

        <a href="profile.php" class="profile-button">
            Manage My Profile
        </a>

    </div>

    <!-- COURSES -->

    <div class="section" id="courses">

        <h2>My Registered Courses</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Enrolment Date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($courses->num_rows > 0): ?>

                    <?php while ($course = $courses->fetch_assoc()): ?>

                        <tr>

                            <td><?= clean($course['course_code']) ?></td>

                            <td><?= clean($course['course_name']) ?></td>

                            <td><?= clean($course['enrolment_date']) ?></td>

                            <td>
                                <span class="status">
                                    <?= clean($course['status']) ?>
                                </span>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="empty">
                            No registered courses found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- RECENT RESULTS -->

    <div class="section" id="results">

        <h2>My Recent Academic Results</h2>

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
                    </tr>
                </thead>

                <tbody>

                <?php if ($results->num_rows > 0): ?>

                    <?php while ($result = $results->fetch_assoc()): ?>

                        <tr>

                            <td><?= clean($result['course_code']) ?></td>

                            <td><?= clean($result['course_name']) ?></td>

                            <td><?= clean($result['academic_year']) ?></td>

                            <td><?= clean($result['semester']) ?></td>

                            <td><?= clean($result['marks']) ?></td>

                            <td><?= clean($result['grade'] ?: 'Pending') ?></td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No academic results have been published yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <a href="results.php" class="results-button">
            View All My Results
        </a>

    </div>

</div>

</body>
</html>