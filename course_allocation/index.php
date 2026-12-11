<?php
session_start();

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../auth/login.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../config/db.php';
$conn->set_charset("utf8mb4");

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['allocation_token'])) {
    $_SESSION['allocation_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

/* -------------------------------------------------------
   ALLOCATE ONE OR MORE COURSES TO AN EXISTING STUDENT
------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['allocate_student'])) {
    if (!hash_equals($_SESSION['allocation_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Your session token is invalid. Refresh the page and try again.";
    } else {
        $student_id = (int)($_POST['student_id'] ?? 0);
        $course_ids = $_POST['student_course_ids'] ?? [];
        $enrolment_date = $_POST['student_enrolment_date'] ?? date('Y-m-d');

        $date = DateTime::createFromFormat('Y-m-d', $enrolment_date);
        if ($student_id < 1 || !is_array($course_ids) || !$course_ids ||
            !$date || $date->format('Y-m-d') !== $enrolment_date) {
            $error = "Select a student, at least one course and a valid enrolment date.";
        } else {
            $studentCheck = $conn->prepare("SELECT student_id FROM students WHERE student_id = ?");
            $studentCheck->bind_param("i", $student_id);
            $studentCheck->execute();
            $studentExists = $studentCheck->get_result()->num_rows === 1;
            $studentCheck->close();

            if (!$studentExists) {
                $error = "The selected student could not be found.";
            } else {
                $added = 0;
                $reactivated = 0;
                $already = 0;
                $conn->begin_transaction();

                try {
                    $courseCheck = $conn->prepare("SELECT course_id FROM courses WHERE course_id = ?");
                    $existing = $conn->prepare(
                        "SELECT enrolment_id, status FROM enrolments
                         WHERE student_id = ? AND course_id = ? LIMIT 1"
                    );
                    $insert = $conn->prepare(
                        "INSERT INTO enrolments (student_id, course_id, enrolment_date, status)
                         VALUES (?, ?, ?, 'Active')"
                    );
                    $reactivate = $conn->prepare(
                        "UPDATE enrolments
                         SET enrolment_date = ?, status = 'Active'
                         WHERE enrolment_id = ?"
                    );

                    foreach (array_unique(array_map('intval', $course_ids)) as $course_id) {
                        if ($course_id < 1) {
                            continue;
                        }

                        $courseCheck->bind_param("i", $course_id);
                        $courseCheck->execute();
                        if ($courseCheck->get_result()->num_rows !== 1) {
                            throw new RuntimeException("One of the selected courses does not exist.");
                        }

                        $existing->bind_param("ii", $student_id, $course_id);
                        $existing->execute();
                        $old = $existing->get_result()->fetch_assoc();

                        if ($old) {
                            if ($old['status'] === 'Cancelled') {
                                $reactivate->bind_param("si", $enrolment_date, $old['enrolment_id']);
                                $reactivate->execute();
                                $reactivated++;
                            } else {
                                $already++;
                            }
                        } else {
                            $insert->bind_param("iis", $student_id, $course_id, $enrolment_date);
                            $insert->execute();
                            $added++;
                        }
                    }

                    $courseCheck->close();
                    $existing->close();
                    $insert->close();
                    $reactivate->close();
                    $conn->commit();

                    $message = "Student allocation completed: {$added} new enrolment(s), {$reactivated} reactivated, {$already} already enrolled.";
                } catch (Throwable $ex) {
                    $conn->rollback();
                    $error = "Student allocation was not completed: " . $ex->getMessage();
                }
            }
        }
    }
}

/* -------------------------------------------------------
   ASSIGN ONE OR MORE COURSES TO AN EXISTING LECTURER
------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['allocate_lecturer'])) {
    if (!hash_equals($_SESSION['allocation_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Your session token is invalid. Refresh the page and try again.";
    } else {
        $lecture_id = (int)($_POST['lecture_id'] ?? 0);
        $course_ids = $_POST['lecturer_course_ids'] ?? [];

        if ($lecture_id < 1 || !is_array($course_ids) || !$course_ids) {
            $error = "Select a lecturer and at least one course.";
        } else {
            $lecturerCheck = $conn->prepare("SELECT lecture_id FROM lectures WHERE lecture_id = ?");
            $lecturerCheck->bind_param("i", $lecture_id);
            $lecturerCheck->execute();
            $lecturerExists = $lecturerCheck->get_result()->num_rows === 1;
            $lecturerCheck->close();

            if (!$lecturerExists) {
                $error = "The selected lecturer could not be found.";
            } else {
                $added = 0;
                $already = 0;
                $conn->begin_transaction();

                try {
                    $courseCheck = $conn->prepare("SELECT course_id FROM courses WHERE course_id = ?");
                    $existing = $conn->prepare(
                        "SELECT lecture_id FROM lecture_courses
                         WHERE lecture_id = ? AND course_id = ? LIMIT 1"
                    );
                    $insert = $conn->prepare(
                        "INSERT INTO lecture_courses (lecture_id, course_id) VALUES (?, ?)"
                    );

                    foreach (array_unique(array_map('intval', $course_ids)) as $course_id) {
                        if ($course_id < 1) {
                            continue;
                        }

                        $courseCheck->bind_param("i", $course_id);
                        $courseCheck->execute();
                        if ($courseCheck->get_result()->num_rows !== 1) {
                            throw new RuntimeException("One of the selected courses does not exist.");
                        }

                        $existing->bind_param("ii", $lecture_id, $course_id);
                        $existing->execute();

                        if ($existing->get_result()->num_rows > 0) {
                            $already++;
                        } else {
                            $insert->bind_param("ii", $lecture_id, $course_id);
                            $insert->execute();
                            $added++;
                        }
                    }

                    $courseCheck->close();
                    $existing->close();
                    $insert->close();
                    $conn->commit();

                    $message = "Lecturer allocation completed: {$added} new course assignment(s), {$already} already assigned.";
                } catch (Throwable $ex) {
                    $conn->rollback();
                    $error = "Lecturer allocation was not completed: " . $ex->getMessage();
                }
            }
        }
    }
}

/* -------------------------------------------------------
   CANCEL A STUDENT ENROLMENT (KEEPS THE RECORD)
------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_student_enrolment'])) {
    if (!hash_equals($_SESSION['allocation_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Your session token is invalid. Refresh the page and try again.";
    } else {
        $enrolment_id = (int)($_POST['enrolment_id'] ?? 0);
        $stmt = $conn->prepare(
            "UPDATE enrolments SET status = 'Cancelled'
             WHERE enrolment_id = ? AND status = 'Active'"
        );
        $stmt->bind_param("i", $enrolment_id);
        $stmt->execute();
        $message = $stmt->affected_rows
            ? "Student course enrolment cancelled. The record has been retained."
            : "No active enrolment was changed.";
        $stmt->close();
    }
}

/* -------------------------------------------------------
   REMOVE A LECTURER-COURSE ASSIGNMENT
------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_lecturer_course'])) {
    if (!hash_equals($_SESSION['allocation_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Your session token is invalid. Refresh the page and try again.";
    } else {
        $lecture_id = (int)($_POST['remove_lecture_id'] ?? 0);
        $course_id = (int)($_POST['remove_course_id'] ?? 0);
        $stmt = $conn->prepare(
            "DELETE FROM lecture_courses WHERE lecture_id = ? AND course_id = ?"
        );
        $stmt->bind_param("ii", $lecture_id, $course_id);
        $stmt->execute();
        $message = $stmt->affected_rows
            ? "Lecturer course assignment removed."
            : "No matching lecturer course assignment was found.";
        $stmt->close();
    }
}

/* DATA FOR FORMS AND TABLES */
$students = $conn->query(
    "SELECT student_id, first_name, last_name FROM students ORDER BY first_name, last_name"
);
$lecturers = $conn->query(
    "SELECT lecture_id, first_name, last_name FROM lectures ORDER BY first_name, last_name"
);
$courses = $conn->query(
    "SELECT course_id, course_code, course_name FROM courses ORDER BY course_code"
);
$studentCourseOptions = $conn->query(
    "SELECT course_id, course_code, course_name FROM courses ORDER BY course_code"
);
$lecturerCourseOptions = $conn->query(
    "SELECT course_id, course_code, course_name FROM courses ORDER BY course_code"
);

$studentAllocations = $conn->query(
    "SELECT e.enrolment_id, e.enrolment_date, e.status,
            s.student_id, s.first_name, s.last_name,
            c.course_code, c.course_name
     FROM enrolments e
     INNER JOIN students s ON s.student_id = e.student_id
     INNER JOIN courses c ON c.course_id = e.course_id
     ORDER BY e.enrolment_id DESC
     LIMIT 100"
);

$lecturerAllocations = $conn->query(
    "SELECT l.lecture_id, l.first_name, l.last_name,
            c.course_id, c.course_code, c.course_name
     FROM lecture_courses lc
     INNER JOIN lectures l ON l.lecture_id = lc.lecture_id
     INNER JOIN courses c ON c.course_id = lc.course_id
     ORDER BY l.first_name, l.last_name, c.course_code"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Course Allocation | Student Management System</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
body { font-family: Arial, Helvetica, sans-serif; font-size:15px; }
.allocation-page { margin-left:250px; padding:32px; min-height:100vh; background:#f5f6f8; }
.page-heading { margin-bottom:24px; }
.page-heading h1 { color:#17243a; font-size:28px; margin:0 0 7px; }
.page-heading p { color:#718096; font-size:15px; margin:0; }
.allocation-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:22px; margin-bottom:25px; }
.allocation-card,.table-card { background:#fff; border:1px solid #e2e7ef; border-radius:14px; padding:25px; box-shadow:0 3px 12px rgba(26,42,74,.04); min-width:0; }
.allocation-card h2,.table-card h2 { font-size:20px; color:#17243a; margin:0 0 8px; }
.card-description { color:#718096; font-size:14px; margin:0 0 20px; }
.form-group { margin-bottom:16px; }
.form-group label { display:block; font-weight:600; font-size:15px; color:#344054; margin-bottom:7px; }
.form-group select,.form-group input { width:100%; padding:11px 12px; border:1px solid #cfd7e3; border-radius:7px; font:inherit; color:#263449; background:#fff; }
.form-group select[multiple] { min-height:150px; }
.help-text { display:block; color:#718096; font-size:13px; margin-top:6px; }
.primary-button { border:0; border-radius:7px; padding:11px 18px; background:#315b9c; color:white; font-size:14px; font-weight:700; cursor:pointer; }
.primary-button:hover { background:#244879; }
.notice { padding:13px 16px; border-radius:8px; margin-bottom:18px; font-size:14px; }
.notice.success { color:#155724; background:#d4edda; }
.notice.error { color:#721c24; background:#f8d7da; }
.table-wrap { width:100%; overflow-x:auto; }
table { width:100%; border-collapse:collapse; min-width:650px; }
th { background:#edf2f8; color:#263b55; text-align:left; font-size:14px; font-weight:700; padding:13px 12px; white-space:nowrap; }
td { padding:12px; border-bottom:1px solid #edf0f4; font-size:14px; color:#344054; vertical-align:middle; }
tr:hover td { background:#fafbfd; }
.status { display:inline-block; padding:4px 9px; border-radius:20px; font-size:12px; font-weight:700; }
.status-active { color:#166534; background:#dcfce7; }
.status-completed { color:#1d4ed8; background:#dbeafe; }
.status-cancelled { color:#991b1b; background:#fee2e2; }
.small-danger { border:0; border-radius:5px; padding:7px 10px; background:#dc3545; color:#fff; font-size:13px; cursor:pointer; }
.section-gap { margin-top:24px; }
@media(max-width:1000px) { .allocation-grid { grid-template-columns:1fr; } }
@media(max-width:768px) { .allocation-page { margin-left:0; padding:18px; } }
</style>

<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>
<body>
<main class="allocation-page">
    <div class="page-heading">
        <p style="margin-bottom:12px;"><a href="../index.php" style="color:#315b9c;font-weight:700;text-decoration:none;">&larr; Back to Administrator Dashboard</a></p>
        <h1>Course Allocation</h1>
        <p>Allocate courses to existing students and lecturers without creating duplicate records.</p>
    </div>

    <?php if ($message): ?><div class="notice success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

    <div class="allocation-grid">
        <section class="allocation-card">
            <h2>Allocate Courses to a Student</h2>
            <p class="card-description">Choose an existing student and one or more courses. Hold Ctrl (Windows) to select multiple courses.</p>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['allocation_token']) ?>">
                <div class="form-group">
                    <label for="student_id">Select Student</label>
                    <select id="student_id" name="student_id" required>
                        <option value="">Choose a student</option>
                        <?php while ($student = $students->fetch_assoc()): ?>
                            <option value="<?= (int)$student['student_id'] ?>">
                                <?= e($student['first_name'] . ' ' . $student['last_name']) ?> (ID: <?= (int)$student['student_id'] ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="student_course_ids">Select Course(s)</label>
                    <select id="student_course_ids" name="student_course_ids[]" multiple required>
                        <?php while ($course = $studentCourseOptions->fetch_assoc()): ?>
                            <option value="<?= (int)$course['course_id'] ?>">
                                <?= e($course['course_code'] . ' - ' . $course['course_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <span class="help-text">Already-active or completed student-course records will not be duplicated. Cancelled enrolments can be reactivated.</span>
                </div>
                <div class="form-group">
                    <label for="student_enrolment_date">Enrolment Date</label>
                    <input type="date" id="student_enrolment_date" name="student_enrolment_date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <button class="primary-button" type="submit" name="allocate_student">Allocate Student to Course(s)</button>
            </form>
        </section>

        <section class="allocation-card">
            <h2>Assign Courses to a Lecturer</h2>
            <p class="card-description">Choose an existing lecturer and assign one or more courses to their teaching load.</p>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['allocation_token']) ?>">
                <div class="form-group">
                    <label for="lecture_id">Select Lecturer</label>
                    <select id="lecture_id" name="lecture_id" required>
                        <option value="">Choose a lecturer</option>
                        <?php while ($lecturer = $lecturers->fetch_assoc()): ?>
                            <option value="<?= (int)$lecturer['lecture_id'] ?>">
                                <?= e($lecturer['first_name'] . ' ' . $lecturer['last_name']) ?> (ID: <?= (int)$lecturer['lecture_id'] ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="lecturer_course_ids">Select Course(s)</label>
                    <select id="lecturer_course_ids" name="lecturer_course_ids[]" multiple required>
                        <?php while ($course = $lecturerCourseOptions->fetch_assoc()): ?>
                            <option value="<?= (int)$course['course_id'] ?>">
                                <?= e($course['course_code'] . ' - ' . $course['course_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <span class="help-text">Existing assignments are kept. Selecting a course already assigned to this lecturer will not create a duplicate.</span>
                </div>
                <button class="primary-button" type="submit" name="allocate_lecturer">Assign Lecturer to Course(s)</button>
            </form>
        </section>
    </div>

    <section class="table-card">
        <h2>Student Course Allocations</h2>
        <p class="card-description">The latest 100 enrolment records. Cancelling an active enrolment retains its history.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Student ID</th><th>Student Name</th><th>Course</th><th>Enrolment Date</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                <?php if ($studentAllocations->num_rows === 0): ?>
                    <tr><td colspan="6">No student course allocations found.</td></tr>
                <?php else: while ($row = $studentAllocations->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= (int)$row['student_id'] ?></td>
                        <td><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                        <td><?= e($row['course_code'] . ' - ' . $row['course_name']) ?></td>
                        <td><?= e($row['enrolment_date']) ?></td>
                        <td><span class="status status-<?= strtolower(e($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                        <td>
                            <?php if ($row['status'] === 'Active'): ?>
                            <form method="POST" onsubmit="return confirm('Cancel this student enrolment? The record will be retained.');">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['allocation_token']) ?>">
                                <input type="hidden" name="enrolment_id" value="<?= (int)$row['enrolment_id'] ?>">
                                <button class="small-danger" type="submit" name="cancel_student_enrolment">Cancel</button>
                            </form>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="table-card section-gap">
        <h2>Lecturer Course Assignments</h2>
        <p class="card-description">All current lecturer-to-course assignments.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Lecturer ID</th><th>Lecturer Name</th><th>Course</th><th>Action</th></tr></thead>
                <tbody>
                <?php if ($lecturerAllocations->num_rows === 0): ?>
                    <tr><td colspan="4">No lecturer course assignments found.</td></tr>
                <?php else: while ($row = $lecturerAllocations->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= (int)$row['lecture_id'] ?></td>
                        <td><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                        <td><?= e($row['course_code'] . ' - ' . $row['course_name']) ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Remove this lecturer from the selected course?');">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['allocation_token']) ?>">
                                <input type="hidden" name="remove_lecture_id" value="<?= (int)$row['lecture_id'] ?>">
                                <input type="hidden" name="remove_course_id" value="<?= (int)$row['course_id'] ?>">
                                <button class="small-danger" type="submit" name="remove_lecturer_course">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
