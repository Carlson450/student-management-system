<?php
session_start();

// LECTURER ACCESS ONLY
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'lecturer' ||
    empty($_SESSION['lecture_id'])
) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/db.php";

$lecture_id = (int) $_SESSION['lecture_id'];

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// GET LECTURER PROFILE
$stmt = mysqli_prepare(
    $conn,
    "SELECT lectures.*, departments.department_name
     FROM lectures
     LEFT JOIN departments
     ON lectures.department_id = departments.department_id
     WHERE lectures.lecture_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $lecture_id);
mysqli_stmt_execute($stmt);

$profile = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$profile) {
    die("Lecturer profile not found. Please contact the administrator.");
}

$lecturerName = $profile['first_name'] . ' ' . $profile['last_name'];

// COUNT ASSIGNED COURSES
$stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM lecture_courses
     WHERE lecture_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $lecture_id);
mysqli_stmt_execute($stmt);

$totalCourses = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

// COUNT ENROLLED STUDENTS
$stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(DISTINCT e.student_id) AS total
     FROM lecture_courses lc
     INNER JOIN enrolments e ON lc.course_id = e.course_id
     WHERE lc.lecture_id = ?
     AND e.status = 'Active'"
);

mysqli_stmt_bind_param($stmt, "i", $lecture_id);
mysqli_stmt_execute($stmt);

$totalStudents = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

// COUNT ACADEMIC RECORDS
$stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM academic_records ar
     INNER JOIN lecture_courses lc ON ar.course_id = lc.course_id
     WHERE lc.lecture_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $lecture_id);
mysqli_stmt_execute($stmt);

$totalResults = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

// CALCULATE AVERAGE MARKS
$stmt = mysqli_prepare(
    $conn,
    "SELECT AVG(ar.marks) AS average
     FROM academic_records ar
     INNER JOIN lecture_courses lc ON ar.course_id = lc.course_id
     WHERE lc.lecture_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $lecture_id);
mysqli_stmt_execute($stmt);

$averageMarks = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['average'];
mysqli_stmt_close($stmt);

// GET ASSIGNED COURSES
$stmt = mysqli_prepare(
    $conn,
    "SELECT courses.course_id,
            courses.course_code,
            courses.course_name,
            COUNT(DISTINCT CASE
                WHEN enrolments.status = 'Active'
                THEN enrolments.student_id
            END) AS student_count
     FROM lecture_courses
     INNER JOIN courses
     ON lecture_courses.course_id = courses.course_id
     LEFT JOIN enrolments
     ON courses.course_id = enrolments.course_id
     WHERE lecture_courses.lecture_id = ?
     GROUP BY courses.course_id,
              courses.course_code,
              courses.course_name
     ORDER BY courses.course_code ASC"
);

mysqli_stmt_bind_param($stmt, "i", $lecture_id);
mysqli_stmt_execute($stmt);

$courses = mysqli_stmt_get_result($stmt);

// GET STUDENTS
$stmt = mysqli_prepare(
    $conn,
    "SELECT students.student_id,
            students.first_name,
            students.last_name,
            students.email,
            GROUP_CONCAT(
                DISTINCT courses.course_code
                ORDER BY courses.course_code
                SEPARATOR ', '
            ) AS course_codes
     FROM lecture_courses lc
     INNER JOIN enrolments e ON lc.course_id = e.course_id
     INNER JOIN students ON e.student_id = students.student_id
     INNER JOIN courses ON e.course_id = courses.course_id
     WHERE lc.lecture_id = ?
     AND e.status = 'Active'
     GROUP BY students.student_id,
              students.first_name,
              students.last_name,
              students.email
     ORDER BY students.first_name ASC"
);

mysqli_stmt_bind_param($stmt, "i", $lecture_id);
mysqli_stmt_execute($stmt);

$students = mysqli_stmt_get_result($stmt);

// GET RECENT ACADEMIC RESULTS
$stmt = mysqli_prepare(
    $conn,
    "SELECT students.first_name,
            students.last_name,
            courses.course_code,
            courses.course_name,
            academic_records.academic_year,
            academic_records.semester,
            academic_records.marks,
            academic_records.grade,
            academic_records.remarks
     FROM academic_records
     INNER JOIN students
     ON academic_records.student_id = students.student_id
     INNER JOIN courses
     ON academic_records.course_id = courses.course_id
     INNER JOIN lecture_courses
     ON academic_records.course_id = lecture_courses.course_id
     WHERE lecture_courses.lecture_id = ?
     ORDER BY academic_records.record_id DESC
     LIMIT 10"
);

mysqli_stmt_bind_param($stmt, "i", $lecture_id);
mysqli_stmt_execute($stmt);

$results = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Lecturer Dashboard | Student Management System</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6fa;
    color: #263238;
}

.dashboard {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 250px;
    background: #17243a;
    color: white;
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0;
    bottom: 0;
    left: 0;
    overflow-y: auto;
}

.sidebar-header {
    padding: 25px 20px;
    border-bottom: 1px solid #344158;
}

.sidebar-header h2 {
    font-size: 21px;
    margin-bottom: 6px;
}

.sidebar-header p {
    color: #aab6c8;
    font-size: 12px;
}

.sidebar-menu {
    padding: 20px 12px;
    flex: 1;
}

.sidebar-menu a {
    display: block;
    padding: 14px 16px;
    color: #dce4ef;
    text-decoration: none;
    border-radius: 6px;
    margin-bottom: 7px;
    font-size: 14px;
    transition: 0.3s;
}

.sidebar-menu a:hover,
.sidebar-menu a.active {
    background: #315b9c;
    color: white;
}

.sidebar-bottom {
    padding: 18px;
    border-top: 1px solid #344158;
}

.lecturer-profile {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 15px;
}

.avatar {
    width: 40px;
    height: 40px;
    background: #315b9c;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 18px;
}

.profile-details strong {
    display: block;
    font-size: 13px;
}

.profile-details small {
    display: block;
    color: #aab6c8;
    margin-top: 4px;
    font-size: 11px;
}

.logout-link {
    display: block;
    background: #dc3545;
    color: white;
    text-align: center;
    padding: 11px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
}

.logout-link:hover {
    background: #bd2130;
}

/* MAIN CONTENT */

.main-content {
    margin-left: 250px;
    width: calc(100% - 250px);
    padding: 30px;
}

.topbar {
    background: white;
    padding: 22px 25px;
    border-radius: 8px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    margin-bottom: 25px;
}

.topbar h1 {
    color: #17243a;
    font-size: 25px;
}

.topbar p {
    color: #718096;
    margin-top: 6px;
    font-size: 13px;
}

.date-label {
    color: #64748b;
    font-size: 13px;
}

/* WELCOME */

.welcome {
    background: linear-gradient(120deg, #315b9c, #17243a);
    color: white;
    padding: 28px;
    border-radius: 9px;
    margin-bottom: 25px;
}

.welcome h2 {
    font-size: 23px;
    margin-bottom: 9px;
}

.welcome p {
    color: #e1e9f5;
    font-size: 14px;
}

/* STATISTICS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 23px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    border-left: 4px solid #315b9c;
}

.stat-card h3 {
    font-size: 13px;
    color: #718096;
    margin-bottom: 13px;
}

.stat-card strong {
    font-size: 28px;
    color: #17243a;
}

/* SECTIONS */

.section {
    background: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    scroll-margin-top: 20px;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.section-heading h2 {
    color: #17243a;
    font-size: 19px;
}

/* TABLES */

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th {
    background: #edf2f8;
    color: #263b55;
    text-align: left;
    padding: 14px;
    font-size: 13px;
}

td {
    padding: 14px;
    border-bottom: 1px solid #edf0f4;
    font-size: 13px;
}

tbody tr:hover {
    background: #f8fafc;
}

.badge {
    display: inline-block;
    padding: 5px 9px;
    background: #e3edfb;
    color: #315b9c;
    border-radius: 4px;
    font-size: 11px;
    font-weight: bold;
}

.empty {
    text-align: center;
    color: #718096;
    padding: 25px;
}

/* PROFILE */

.profile-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.profile-item {
    padding: 15px;
    background: #f7f9fc;
    border-radius: 6px;
}

.profile-item small {
    display: block;
    color: #718096;
    margin-bottom: 7px;
}

.profile-item strong {
    color: #263b55;
    font-size: 14px;
}

/* RESPONSIVE */

@media(max-width: 1000px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 700px) {

    .sidebar {
        width: 200px;
    }

    .main-content {
        margin-left: 200px;
        width: calc(100% - 200px);
        padding: 15px;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .profile-grid {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
        gap: 10px;
    }
}

@media(max-width: 480px) {

    .sidebar {
        width: 65px;
    }

    .sidebar-header h2,
    .sidebar-header p,
    .sidebar-menu a span,
    .profile-details,
    .logout-link {
        display: none;
    }

    .sidebar-header {
        padding: 20px 5px;
    }

    .sidebar-menu {
        padding: 10px 5px;
    }

    .sidebar-menu a {
        padding: 13px 5px;
        text-align: center;
        font-size: 12px;
    }

    .sidebar-bottom {
        padding: 10px 5px;
    }

    .lecturer-profile {
        justify-content: center;
    }

    .main-content {
        margin-left: 65px;
        width: calc(100% - 65px);
        padding: 12px;
    }

    .topbar h1 {
        font-size: 19px;
    }

    .welcome h2 {
        font-size: 19px;
    }

    .section {
        padding: 15px;
    }
}

</style>


<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

<div class="dashboard">

<!-- SIDEBAR -->

<aside class="sidebar">

    <div class="sidebar-header">
        <h2>LECTURER PORTAL</h2>
        <p>Student Management System</p>
    </div>

    <nav class="sidebar-menu">

        <a href="#dashboard" class="active">
            🏠 <span>Dashboard</span>
        </a>

        <a href="#profile">
            👤 <span>My Profile</span>
        </a>

        <a href="#courses">
            📚 <span>My Courses</span>
        </a>

        <a href="#students">
            👨‍🎓 <span>My Students</span>
        </a>

        <a href="marks.php">
            📝 <span>Marks Entry</span>
        </a>

        <a href="results.php">
            📊 <span>Results Management</span>
        </a>

        <a href="#results">
            📋 <span>Recent Academic Results</span>
        </a>

    </nav>

    <div class="sidebar-bottom">

        <div class="lecturer-profile">

            <div class="avatar">
                <?= e(strtoupper(substr($profile['first_name'], 0, 1))) ?>
            </div>

            <div class="profile-details">
                <strong><?= e($lecturerName) ?></strong>
                <small>Lecturer</small>
            </div>

        </div>

        <a href="../logout.php" class="logout-link">Logout</a>

    </div>

</aside>


<!-- MAIN CONTENT -->

<main class="main-content" id="dashboard">

    <div class="topbar">

        <div>
            <h1>Lecturer Dashboard</h1>
            <p>Welcome to your academic management portal.</p>
        </div>

        <div class="date-label">
            <?= date("l, d F Y") ?>
        </div>

    </div>


    <!-- WELCOME -->

    <div class="welcome">

        <h2>Welcome, <?= e($lecturerName) ?>!</h2>

        <p>
            Manage your courses, monitor your students
            and review academic performance from one place.
        </p>

    </div>


    <!-- STATISTICS -->

    <div class="stats-grid">

        <div class="stat-card">
            <h3>ASSIGNED COURSES</h3>
            <strong><?= (int)$totalCourses ?></strong>
        </div>

        <div class="stat-card">
            <h3>MY STUDENTS</h3>
            <strong><?= (int)$totalStudents ?></strong>
        </div>

        <div class="stat-card">
            <h3>ACADEMIC RECORDS</h3>
            <strong><?= (int)$totalResults ?></strong>
        </div>

        <div class="stat-card">
            <h3>AVERAGE MARKS</h3>
            <strong>
                <?= $averageMarks !== null ? number_format((float)$averageMarks, 1) . '%' : 'N/A' ?>
            </strong>
        </div>

    </div>


    <!-- COURSES -->

    <section class="section" id="courses">

        <div class="section-heading">
            <h2>My Assigned Courses</h2>
        </div>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Registered Students</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($courses) > 0): ?>

                    <?php while ($course = mysqli_fetch_assoc($courses)): ?>

                        <tr>

                            <td>
                                <span class="badge">
                                    <?= e($course['course_code']) ?>
                                </span>
                            </td>

                            <td><?= e($course['course_name']) ?></td>

                            <td><?= (int)$course['student_count'] ?></td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="3" class="empty">
                            No courses have been assigned to you yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- STUDENTS -->

    <section class="section" id="students">

        <div class="section-heading">
            <h2>My Students</h2>
        </div>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Email Address</th>
                        <th>Assigned Courses</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($students) > 0): ?>

                    <?php while ($student = mysqli_fetch_assoc($students)): ?>

                        <tr>

                            <td><?= (int)$student['student_id'] ?></td>

                            <td>
                                <?= e($student['first_name'] . ' ' . $student['last_name']) ?>
                            </td>

                            <td><?= e($student['email']) ?></td>

                            <td><?= e($student['course_codes']) ?></td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="empty">
                            No students are currently enrolled in your courses.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- ACADEMIC RESULTS -->

    <section class="section" id="results">

        <div class="section-heading">
            <h2>Recent Academic Results</h2>
        </div>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Academic Year</th>
                        <th>Semester</th>
                        <th>Marks</th>
                        <th>Grade</th>
                        <th>Remarks</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($results) > 0): ?>

                    <?php while ($result = mysqli_fetch_assoc($results)): ?>

                        <tr>

                            <td>
                                <?= e($result['first_name'] . ' ' . $result['last_name']) ?>
                            </td>

                            <td><?= e($result['course_code']) ?></td>

                            <td><?= e($result['academic_year']) ?></td>

                            <td><?= e($result['semester']) ?></td>

                            <td><?= e($result['marks']) ?></td>

                            <td>
                                <span class="badge">
                                    <?= e($result['grade'] ?? 'Pending') ?>
                                </span>
                            </td>

                            <td><?= e($result['remarks'] ?? '-') ?></td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty">
                            No academic records are available for your courses yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- PROFILE -->

    <section class="section" id="profile">

        <div class="section-heading">
            <h2>My Lecturer Profile</h2>
        </div>

        <div class="profile-grid">

            <div class="profile-item">
                <small>First Name</small>
                <strong><?= e($profile['first_name']) ?></strong>
            </div>

            <div class="profile-item">
                <small>Last Name</small>
                <strong><?= e($profile['last_name']) ?></strong>
            </div>

            <div class="profile-item">
                <small>Email Address</small>
                <strong><?= e($profile['email']) ?></strong>
            </div>

            <div class="profile-item">
                <small>Phone Number</small>
                <strong><?= e($profile['phone'] ?: 'Not provided') ?></strong>
            </div>

            <div class="profile-item">
                <small>Department</small>
                <strong><?= e($profile['department_name'] ?: 'Not assigned') ?></strong>
            </div>

            <div class="profile-item">
                <small>Hire Date</small>
                <strong><?= e($profile['hire_date'] ?: 'Not provided') ?></strong>
            </div>

            <div class="profile-item">
                <small>Lecturer ID</small>
                <strong><?= (int)$profile['lecture_id'] ?></strong>
            </div>

        </div>

    </section>

</main>

</div>

</body>
</html>