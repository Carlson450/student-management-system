
<?php
require_once "../config/db.php";

$errors = [];

$id = $_GET['id'] ?? $_POST['record_id'] ?? '';

if (!ctype_digit((string)$id) || (int)$id < 1) {
    die("Invalid academic record ID.");
}

$id = (int)$id;

// Fetch existing record
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM academic_records WHERE record_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$record = mysqli_fetch_assoc($result);

if (!$record) {
    die("Academic record not found.");
}

$student_id = $record['student_id'];
$course_id = $record['course_id'];
$academic_year = $record['academic_year'];
$semester = $record['semester'];
$marks = $record['marks'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $student_id = trim($_POST['student_id'] ?? '');
    $course_id = trim($_POST['course_id'] ?? '');
    $academic_year = trim($_POST['academic_year'] ?? '');
    $semester = trim($_POST['semester'] ?? '');
    $marks = trim($_POST['marks'] ?? '');

    if ($student_id === '' || !ctype_digit($student_id)) {
        $errors[] = "Please select a valid student.";
    }

    if ($course_id === '' || !ctype_digit($course_id)) {
        $errors[] = "Please select a valid course.";
    }

    if ($academic_year === '') {
        $errors[] = "Please enter the academic year.";
    }

    if ($semester === '') {
        $errors[] = "Please select a semester.";
    }

    if ($marks === '' || !is_numeric($marks) || $marks < 0 || $marks > 100) {
        $errors[] = "Marks must be between 0 and 100.";
    }

    // Check student exists
    if (!$errors) {
        $checkStudent = mysqli_prepare(
            $conn,
            "SELECT student_id FROM students WHERE student_id = ?"
        );

        mysqli_stmt_bind_param($checkStudent, "i", $student_id);
        mysqli_stmt_execute($checkStudent);

        if (mysqli_stmt_get_result($checkStudent)->num_rows === 0) {
            $errors[] = "Selected student does not exist.";
        }
    }

    // Check course exists
    if (!$errors) {
        $checkCourse = mysqli_prepare(
            $conn,
            "SELECT course_id FROM courses WHERE course_id = ?"
        );

        mysqli_stmt_bind_param($checkCourse, "i", $course_id);
        mysqli_stmt_execute($checkCourse);

        if (mysqli_stmt_get_result($checkCourse)->num_rows === 0) {
            $errors[] = "Selected course does not exist.";
        }
    }

    // Calculate grade and remarks
    if (!$errors) {

        $score = (float)$marks;

        if ($score >= 70) {
            $grade = "A";
            $remarks = "Excellent";
        } elseif ($score >= 60) {
            $grade = "B";
            $remarks = "Very Good";
        } elseif ($score >= 50) {
            $grade = "C";
            $remarks = "Good";
        } elseif ($score >= 40) {
            $grade = "D";
            $remarks = "Pass";
        } else {
            $grade = "F";
            $remarks = "Fail";
        }

        $update = mysqli_prepare(
            $conn,
            "UPDATE academic_records
             SET student_id = ?,
                 course_id = ?,
                 academic_year = ?,
                 semester = ?,
                 marks = ?,
                 grade = ?,
                 remarks = ?
             WHERE record_id = ?"
        );

        mysqli_stmt_bind_param(
            $update,
            "iissdssi",
            $student_id,
            $course_id,
            $academic_year,
            $semester,
            $score,
            $grade,
            $remarks,
            $id
        );

        if (mysqli_stmt_execute($update)) {

            if (mysqli_stmt_affected_rows($update) >= 0) {
                header("Location: index.php?updated=1");
                exit;
            }

        } else {

            if (mysqli_stmt_errno($update) == 1062) {
                $errors[] = "A record already exists for this student, course, academic year and semester.";
            } else {
                $errors[] = "Failed to update academic record.";
            }
        }
    }
}

// Fetch students
$students = mysqli_query(
    $conn,
    "SELECT student_id, first_name, last_name
     FROM students ORDER BY first_name ASC"
);

// Fetch courses
$courses = mysqli_query(
    $conn,
    "SELECT course_id, course_code, course_name
     FROM courses ORDER BY course_name ASC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Academic Record</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
        }

        .form-container {
            max-width: 750px;
            margin: 45px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .form-title {
            font-weight: bold;
        }

        .form-label {
            font-weight: 600;
        }
    </style>

<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

<div class="container">

    <div class="form-container">

        <h3 class="form-title">Edit Academic Record</h3>

        <p class="text-muted mb-4">
            Update student marks and academic performance details.
        </p>

        <?php if (!empty($errors)): ?>

            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="record_id" value="<?= $id ?>">

            <div class="mb-3">

                <label class="form-label">Select Student</label>

                <select name="student_id" class="form-select" required>

                    <?php while ($student = mysqli_fetch_assoc($students)): ?>

                        <option
                            value="<?= (int)$student['student_id'] ?>"
                            <?= $student_id == $student['student_id'] ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars(
                                $student['first_name'] . ' ' .
                                $student['last_name'] .
                                ' (ID: ' . $student['student_id'] . ')'
                            ) ?>
                        </option>

                    <?php endwhile; ?>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">Select Course</label>

                <select name="course_id" class="form-select" required>

                    <?php while ($course = mysqli_fetch_assoc($courses)): ?>

                        <option
                            value="<?= (int)$course['course_id'] ?>"
                            <?= $course_id == $course['course_id'] ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars(
                                $course['course_code'] . ' - ' .
                                $course['course_name']
                            ) ?>
                        </option>

                    <?php endwhile; ?>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">Academic Year</label>

                <input
                    type="text"
                    name="academic_year"
                    class="form-control"
                    maxlength="20"
                    value="<?= htmlspecialchars($academic_year) ?>"
                    required
                >

            </div>

            <div class="mb-3">

                <label class="form-label">Semester</label>

                <select name="semester" class="form-select" required>

                    <?php foreach (['Semester 1', 'Semester 2', 'Semester 3'] as $option): ?>

                        <option
                            value="<?= $option ?>"
                            <?= $semester === $option ? 'selected' : '' ?>
                        >
                            <?= $option ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="mb-4">

                <label class="form-label">Marks (0 - 100)</label>

                <input
                    type="number"
                    name="marks"
                    class="form-control"
                    min="0"
                    max="100"
                    step="0.01"
                    value="<?= htmlspecialchars($marks) ?>"
                    required
                >

                <small class="text-muted">
                    Grade and remarks will be recalculated automatically.
                </small>

            </div>

            <div class="d-flex gap-2">

                <button type="submit" class="btn btn-primary">
                    Update Academic Record
                </button>

                <a href="index.php" class="btn btn-secondary">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
