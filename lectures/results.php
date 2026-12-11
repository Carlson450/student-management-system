<?php
session_start();

require_once "../config/db.php";

// ========================================
// LECTURER ACCESS ONLY
// ========================================

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'lecturer' ||
    empty($_SESSION['lecture_id'])
) {
    header("Location: ../auth/login.php");
    exit;
}

$lecture_id = (int) $_SESSION['lecture_id'];

// ========================================
// FILTERS
// ========================================

$selectedCourse = (int) ($_GET['course_id'] ?? 0);

$academic_year = trim($_GET['academic_year'] ?? "");

$semester = trim($_GET['semester'] ?? "");

// ========================================
// GET ASSIGNED COURSES
// ========================================

$courseStmt = $conn->prepare("
    SELECT c.course_id, c.course_code, c.course_name
    FROM lecture_courses lc
    INNER JOIN courses c ON lc.course_id = c.course_id
    WHERE lc.lecture_id = ?
    ORDER BY c.course_name
");

$courseStmt->bind_param("i", $lecture_id);
$courseStmt->execute();

$courses = $courseStmt->get_result();

// ========================================
// VERIFY SELECTED COURSE
// ========================================

$validCourse = true;

if ($selectedCourse > 0) {

    $check = $conn->prepare("
        SELECT course_id
        FROM lecture_courses
        WHERE lecture_id = ?
        AND course_id = ?
        LIMIT 1
    ");

    $check->bind_param("ii", $lecture_id, $selectedCourse);
    $check->execute();

    $validCourse = $check->get_result()->num_rows > 0;

    $check->close();
}

// ========================================
// GET ACADEMIC RESULTS
// ========================================

$results = null;

$totalStudents = 0;
$totalMarks = 0;
$classAverage = 0;

if ($validCourse) {

    $sql = "
        SELECT
            ar.record_id,
            ar.student_id,
            s.first_name,
            s.last_name,
            s.email,
            c.course_code,
            c.course_name,
            ar.academic_year,
            ar.semester,
            ar.marks,
            ar.grade,
            ar.remarks

        FROM academic_records ar

        INNER JOIN students s
            ON ar.student_id = s.student_id

        INNER JOIN courses c
            ON ar.course_id = c.course_id

        INNER JOIN lecture_courses lc
            ON ar.course_id = lc.course_id

        WHERE lc.lecture_id = ?
    ";

    $types = "i";
    $params = [$lecture_id];

    if ($selectedCourse > 0) {
        $sql .= " AND ar.course_id = ?";
        $types .= "i";
        $params[] = $selectedCourse;
    }

    if ($academic_year !== "") {
        $sql .= " AND ar.academic_year = ?";
        $types .= "s";
        $params[] = $academic_year;
    }

    if ($semester !== "") {
        $sql .= " AND ar.semester = ?";
        $types .= "s";
        $params[] = $semester;
    }

    $sql .= "
        ORDER BY ar.academic_year DESC,
        ar.semester ASC,
        s.first_name ASC
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param($types, ...$params);

    $stmt->execute();

    $results = $stmt->get_result();

    $totalStudents = $results->num_rows;

    // Calculate class average
    $averageStmt = $conn->prepare("
        SELECT AVG(ar.marks) AS class_average

        FROM academic_records ar

        INNER JOIN lecture_courses lc
            ON ar.course_id = lc.course_id

        WHERE lc.lecture_id = ?
    ");

    $averageStmt->close();

    // Calculate average using the same filters
    $averageSql = "
        SELECT AVG(ar.marks) AS class_average

        FROM academic_records ar

        INNER JOIN lecture_courses lc
            ON ar.course_id = lc.course_id

        WHERE lc.lecture_id = ?
    ";

    $averageTypes = "i";
    $averageParams = [$lecture_id];

    if ($selectedCourse > 0) {
        $averageSql .= " AND ar.course_id = ?";
        $averageTypes .= "i";
        $averageParams[] = $selectedCourse;
    }

    if ($academic_year !== "") {
        $averageSql .= " AND ar.academic_year = ?";
        $averageTypes .= "s";
        $averageParams[] = $academic_year;
    }

    if ($semester !== "") {
        $averageSql .= " AND ar.semester = ?";
        $averageTypes .= "s";
        $averageParams[] = $semester;
    }

    $averageQuery = $conn->prepare($averageSql);

    $averageQuery->bind_param($averageTypes, ...$averageParams);

    $averageQuery->execute();

    $averageResult = $averageQuery->get_result()->fetch_assoc();

    $classAverage = $averageResult['class_average'] ?? 0;

    $averageQuery->close();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Results Management | Lecturer Portal</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f5f9;
    color: #263445;
}

.header {
    background: #17243a;
    color: white;
    padding: 22px 35px;
}

.header h2 {
    font-size: 25px;
}

.header p {
    margin-top: 7px;
    color: #d5deeb;
}

.container {
    width: 95%;
    max-width: 1250px;
    margin: 30px auto;
}

.back-link {
    display: inline-block;
    margin-bottom: 22px;
    color: #315b9c;
    text-decoration: none;
    font-weight: bold;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 9px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

.card h3 {
    font-size: 21px;
    margin-bottom: 20px;
}

.filters {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input, select {
    width: 100%;
    padding: 11px;
    border: 1px solid #ccd3dd;
    border-radius: 5px;
    font-size: 15px;
}

button {
    background: #315b9c;
    color: white;
    padding: 11px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
    margin-top: 20px;
}

button:hover {
    background: #244777;
}

.stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.stat-box {
    background: #f3f6fb;
    padding: 20px;
    border-left: 5px solid #315b9c;
    border-radius: 6px;
}

.stat-box h4 {
    color: #667085;
    margin-bottom: 10px;
}

.stat-box p {
    font-size: 27px;
    font-weight: bold;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
}

th {
    background: #17243a;
    color: white;
    padding: 14px;
    text-align: left;
}

td {
    padding: 13px;
    border-bottom: 1px solid #e2e6ed;
}

tr:hover {
    background: #f7f9fc;
}

.grade {
    font-weight: bold;
    color: #315b9c;
}

.no-results {
    padding: 20px;
    background: #f1f4f8;
    border-radius: 5px;
}

@media(max-width: 750px) {

    .filters,
    .stats {
        grid-template-columns: 1fr;
    }

    .header {
        padding: 20px;
    }

}

</style>


<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

<div class="header">

    <h2>Results Management</h2>

    <p>Lecturer Academic Management Portal</p>

</div>

<div class="container">

    <a href="dashboard.php" class="back-link">
        &larr; Back to Lecturer Dashboard
    </a>

    <div class="card">

        <h3>Filter Academic Results</h3>

        <form method="GET">

            <div class="filters">

                <div>

                    <label>Course</label>

                    <select name="course_id">

                        <option value="0">All Assigned Courses</option>

                        <?php while ($course = $courses->fetch_assoc()): ?>

                            <option
                                value="<?= (int)$course['course_id'] ?>"
                                <?= $selectedCourse == $course['course_id'] ? 'selected' : '' ?>
                            >

                                <?= htmlspecialchars($course['course_code']) ?>
                                -
                                <?= htmlspecialchars($course['course_name']) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div>

                    <label>Academic Year</label>

                    <input
                        type="text"
                        name="academic_year"
                        value="<?= htmlspecialchars($academic_year) ?>"
                        maxlength="20"
                        placeholder="e.g. 2026/2027"
                    >

                </div>

                <div>

                    <label>Semester</label>

                    <select name="semester">

                        <option value="">All Semesters</option>

                        <option value="Semester 1"
                            <?= $semester === "Semester 1" ? 'selected' : '' ?>>
                            Semester 1
                        </option>

                        <option value="Semester 2"
                            <?= $semester === "Semester 2" ? 'selected' : '' ?>>
                            Semester 2
                        </option>

                        <option value="Semester 3"
                            <?= $semester === "Semester 3" ? 'selected' : '' ?>>
                            Semester 3
                        </option>

                    </select>

                </div>

            </div>

            <button type="submit">
                Apply Filters
            </button>

        </form>

    </div>

    <?php if (!$validCourse): ?>

        <div class="card no-results">
            You are not assigned to the selected course.
        </div>

    <?php else: ?>

        <div class="card">

            <h3>Results Overview</h3>

            <div class="stats">

                <div class="stat-box">

                    <h4>Recorded Results</h4>

                    <p><?= $totalStudents ?></p>

                </div>

                <div class="stat-box">

                    <h4>Class Average</h4>

                    <p><?= number_format((float)$classAverage, 2) ?>%</p>

                </div>

            </div>

        </div>

        <div class="card">

            <h3>Student Academic Results</h3>

            <?php if ($results->num_rows > 0): ?>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>
                                <th>Student ID</th>
                                <th>Student Name</th>
                                <th>Course</th>
                                <th>Academic Year</th>
                                <th>Semester</th>
                                <th>Marks</th>
                                <th>Grade</th>
                                <th>Remarks</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php while ($row = $results->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?= (int)$row['student_id'] ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $row['first_name'] . " " . $row['last_name']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['course_code']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['academic_year']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['semester']) ?>
                                    </td>

                                    <td>
                                        <?= number_format((float)$row['marks'], 2) ?>
                                    </td>

                                    <td class="grade">
                                        <?= htmlspecialchars($row['grade']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['remarks'] ?? '') ?>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="no-results">
                    No academic results were found for the selected filters.
                </div>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>