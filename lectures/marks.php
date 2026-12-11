<?php
session_start();

require_once "../config/db.php";

// ============================================
// LECTURER ACCESS ONLY
// ============================================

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

$message = "";
$messageType = "";

// ============================================
// GRADING FUNCTION
// ============================================

function calculateGrade($marks)
{
    if ($marks >= 70) {
        return "A";
    } elseif ($marks >= 60) {
        return "B";
    } elseif ($marks >= 50) {
        return "C";
    } elseif ($marks >= 40) {
        return "D";
    }

    return "E";
}

// ============================================
// DEFAULT ACADEMIC YEAR AND SEMESTER
// ============================================

$defaultYear = date("Y") . "/" . (date("Y") + 1);

$academic_year = $_POST['academic_year']
    ?? $_GET['academic_year']
    ?? $defaultYear;

$semester = $_POST['semester']
    ?? $_GET['semester']
    ?? "Semester 1";

$selectedCourse = (int) (
    $_POST['course_id']
    ?? $_GET['course_id']
    ?? 0
);

// ============================================
// VERIFY THAT COURSE BELONGS TO LECTURER
// ============================================

function lecturerOwnsCourse($conn, $lecture_id, $course_id)
{
    $stmt = $conn->prepare("
        SELECT course_id
        FROM lecture_courses
        WHERE lecture_id = ? AND course_id = ?
        LIMIT 1
    ");

    $stmt->bind_param("ii", $lecture_id, $course_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;

    $stmt->close();

    return $exists;
}

// ============================================
// SAVE OR UPDATE MARKS
// ============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_marks'])) {

    $student_id = (int) ($_POST['student_id'] ?? 0);
    $course_id = (int) ($_POST['course_id'] ?? 0);

    $marksInput = $_POST['marks'] ?? "";
    $remarks = trim($_POST['remarks'] ?? "");

    if (
        $student_id <= 0 ||
        $course_id <= 0 ||
        !is_numeric($marksInput) ||
        $marksInput < 0 ||
        $marksInput > 100
    ) {
        $message = "Please enter valid marks between 0 and 100.";
        $messageType = "error";

    } elseif (strlen($remarks) > 100) {

        $message = "Remarks cannot exceed 100 characters.";
        $messageType = "error";

    } elseif (!lecturerOwnsCourse($conn, $lecture_id, $course_id)) {

        $message = "You are not assigned to this course.";
        $messageType = "error";

    } else {

        // Confirm that the student is actively enrolled
        $check = $conn->prepare("
            SELECT enrolment_id
            FROM enrolments
            WHERE student_id = ?
            AND course_id = ?
            AND status = 'Active'
            LIMIT 1
        ");

        $check->bind_param("ii", $student_id, $course_id);
        $check->execute();

        $enrolmentResult = $check->get_result();
        $isEnrolled = $enrolmentResult->num_rows > 0;

        $check->close();

        if (!$isEnrolled) {

            $message = "This student is not actively enrolled in the selected course.";
            $messageType = "error";

        } else {

            $marks = (float) $marksInput;
            $grade = calculateGrade($marks);

            // Find an existing academic record
            $find = $conn->prepare("
                SELECT record_id
                FROM academic_records
                WHERE student_id = ?
                AND course_id = ?
                AND academic_year = ?
                AND semester = ?
                LIMIT 1
            ");

            $find->bind_param(
                "iiss",
                $student_id,
                $course_id,
                $academic_year,
                $semester
            );

            $find->execute();

            $existing = $find->get_result();
            $record = $existing->fetch_assoc();

            $find->close();

            if ($record) {

                // Update existing marks
                $record_id = (int) $record['record_id'];

                $update = $conn->prepare("
                    UPDATE academic_records
                    SET marks = ?, grade = ?, remarks = ?
                    WHERE record_id = ?
                ");

                $update->bind_param(
                    "dssi",
                    $marks,
                    $grade,
                    $remarks,
                    $record_id
                );

                $update->execute();
                $update->close();

                $message = "Marks updated successfully. Grade awarded: " . $grade;
                $messageType = "success";

            } else {

                // Insert a new academic record
                $insert = $conn->prepare("
                    INSERT INTO academic_records
                    (
                        student_id,
                        course_id,
                        academic_year,
                        semester,
                        marks,
                        grade,
                        remarks
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");

                $insert->bind_param(
                    "iissdss",
                    $student_id,
                    $course_id,
                    $academic_year,
                    $semester,
                    $marks,
                    $grade,
                    $remarks
                );

                $insert->execute();
                $insert->close();

                $message = "Marks saved successfully. Grade awarded: " . $grade;
                $messageType = "success";
            }
        }
    }
}

// ============================================
// GET LECTURER'S ASSIGNED COURSES
// ============================================

$courseStmt = $conn->prepare("
    SELECT c.course_id, c.course_code, c.course_name
    FROM lecture_courses lc
    INNER JOIN courses c ON lc.course_id = c.course_id
    WHERE lc.lecture_id = ?
    ORDER BY c.course_name ASC
");

$courseStmt->bind_param("i", $lecture_id);
$courseStmt->execute();

$courses = $courseStmt->get_result();

// ============================================
// GET ENROLLED STUDENTS AND EXISTING MARKS
// ============================================

$students = null;

if (
    $selectedCourse > 0 &&
    lecturerOwnsCourse($conn, $lecture_id, $selectedCourse)
) {

    $studentStmt = $conn->prepare("
        SELECT
            s.student_id,
            s.first_name,
            s.last_name,
            s.email,
            ar.marks,
            ar.grade,
            ar.remarks

        FROM enrolments e

        INNER JOIN students s
            ON e.student_id = s.student_id

        LEFT JOIN academic_records ar
            ON ar.student_id = e.student_id
            AND ar.course_id = e.course_id
            AND ar.academic_year = ?
            AND ar.semester = ?

        WHERE e.course_id = ?
        AND e.status = 'Active'

        ORDER BY s.first_name ASC, s.last_name ASC
    ");

    $studentStmt->bind_param(
        "ssi",
        $academic_year,
        $semester,
        $selectedCourse
    );

    $studentStmt->execute();

    $students = $studentStmt->get_result();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Marks Entry | Lecturer Portal</title>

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
    margin-top: 6px;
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
    margin-bottom: 20px;
    font-size: 21px;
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
    font-size: 14px;
    font-weight: bold;
}

button:hover {
    background: #244777;
}

.filter-button {
    margin-top: 25px;
}

.message {
    padding: 14px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.success {
    background: #d9f3e3;
    color: #176b37;
}

.error {
    background: #fce0e0;
    color: #a32222;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th {
    background: #17243a;
    color: white;
    padding: 14px;
    text-align: left;
}

td {
    padding: 12px;
    border-bottom: 1px solid #e2e6ed;
}

tr:hover {
    background: #f7f9fc;
}

.marks-input {
    width: 100px;
}

.remarks-input {
    width: 180px;
}

.save-button {
    background: #198754;
    padding: 10px 16px;
}

.save-button:hover {
    background: #12683f;
}

.grade {
    font-weight: bold;
    color: #315b9c;
}

.no-students {
    padding: 20px;
    background: #f1f4f8;
    border-radius: 5px;
}

@media(max-width: 750px) {

    .filters {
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

    <h2>Marks Entry and Results Management</h2>

    <p>Lecturer Academic Management Portal</p>

</div>

<div class="container">

    <a href="dashboard.php" class="back-link">
        &larr; Back to Lecturer Dashboard
    </a>

    <?php if ($message !== ""): ?>

        <div class="message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <div class="card">

        <h3>Select Course and Academic Period</h3>

        <form method="GET">

            <div class="filters">

                <div>

                    <label>Assigned Course</label>

                    <select name="course_id" required>

                        <option value="">Select Course</option>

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
                        required
                    >

                </div>

                <div>

                    <label>Semester</label>

                    <select name="semester" required>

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

            <button type="submit" class="filter-button">
                View Enrolled Students
            </button>

        </form>

    </div>

    <?php if ($selectedCourse > 0 && $students !== null): ?>

        <div class="card">

            <h3>Enter Student Marks</h3>

            <p style="margin-bottom:20px; color:#667085;">

                Academic Year:
                <strong><?= htmlspecialchars($academic_year) ?></strong>

                &nbsp; | &nbsp;

                Semester:
                <strong><?= htmlspecialchars($semester) ?></strong>

            </p>

            <?php if ($students->num_rows > 0): ?>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>
                                <th>Student ID</th>
                                <th>Student Name</th>
                                <th>Email</th>
                                <th>Marks / 100</th>
                                <th>Grade</th>
                                <th>Remarks</th>
                                <th>Action</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php while ($student = $students->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?= (int)$student['student_id'] ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $student['first_name'] . " " . $student['last_name']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($student['email']) ?>
                                    </td>

                                    <td>

                                        <form method="POST" action="marks.php">

                                            <input
                                                type="hidden"
                                                name="student_id"
                                                value="<?= (int)$student['student_id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="course_id"
                                                value="<?= $selectedCourse ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="academic_year"
                                                value="<?= htmlspecialchars($academic_year) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="semester"
                                                value="<?= htmlspecialchars($semester) ?>"
                                            >

                                            <input
                                                type="number"
                                                name="marks"
                                                class="marks-input"
                                                min="0"
                                                max="100"
                                                step="0.01"
                                                value="<?= htmlspecialchars(
                                                    $student['marks'] === null
                                                        ? ''
                                                        : (string)$student['marks']
                                                ) ?>"
                                                placeholder="0-100"
                                                required
                                            >

                                    </td>

                                    <td class="grade">

                                        <?= htmlspecialchars(
                                            $student['grade'] ?? 'Not entered'
                                        ) ?>

                                    </td>

                                    <td>

                                            <input
                                                type="text"
                                                name="remarks"
                                                class="remarks-input"
                                                maxlength="100"
                                                value="<?= htmlspecialchars(
                                                    $student['remarks'] ?? ''
                                                ) ?>"
                                                placeholder="Optional remarks"
                                            >

                                    </td>

                                    <td>

                                            <button
                                                type="submit"
                                                name="save_marks"
                                                class="save-button"
                                            >
                                                Save Marks
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="no-students">

                    No active students are currently enrolled in this course.

                </div>

            <?php endif; ?>

        </div>

    <?php endif; ?>

    <div class="card">

        <h3>Grading Scale</h3>

        <table>

            <thead>

                <tr>
                    <th>Marks</th>
                    <th>Grade</th>
                </tr>

            </thead>

            <tbody>

                <tr><td>70 - 100</td><td>A</td></tr>
                <tr><td>60 - 69.99</td><td>B</td></tr>
                <tr><td>50 - 59.99</td><td>C</td></tr>
                <tr><td>40 - 49.99</td><td>D</td></tr>
                <tr><td>0 - 39.99</td><td>E</td></tr>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>