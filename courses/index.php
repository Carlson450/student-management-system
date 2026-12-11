
<?php
require_once "../config/db.php";

$message = "";
$error = "";
$editCourse = null;

// ======================================
// ADD NEW COURSE
// ======================================
if (isset($_POST["add_course"])) {

    $course_code = trim($_POST["course_code"] ?? "");
    $course_name = trim($_POST["course_name"] ?? "");
    $department_id = (int)($_POST["department_id"] ?? 0);
    $description = trim($_POST["description"] ?? "");

    if ($course_code === "" || $course_name === "" || $department_id <= 0) {

        $error = "Please fill in all required course details.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO courses
            (course_code, course_name, department_id, description)
            VALUES (?, ?, ?, ?)"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "ssis",
                $course_code,
                $course_name,
                $department_id,
                $description
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: index.php?added=1");
                exit;
            } else {
                $error = "Unable to add course. The course code may already exist.";
            }

            mysqli_stmt_close($stmt);

        } else {
            $error = "Database error: " . mysqli_error($conn);
        }
    }
}

// ======================================
// UPDATE COURSE
// ======================================
if (isset($_POST["update_course"])) {

    $course_id = (int)($_POST["course_id"] ?? 0);
    $course_code = trim($_POST["course_code"] ?? "");
    $course_name = trim($_POST["course_name"] ?? "");
    $department_id = (int)($_POST["department_id"] ?? 0);
    $description = trim($_POST["description"] ?? "");

    if (
        $course_id <= 0 ||
        $course_code === "" ||
        $course_name === "" ||
        $department_id <= 0
    ) {

        $error = "Please provide all required course details.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE courses
             SET course_code = ?,
                 course_name = ?,
                 department_id = ?,
                 description = ?
             WHERE course_id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "ssisi",
                $course_code,
                $course_name,
                $department_id,
                $description,
                $course_id
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: index.php?updated=1");
                exit;
            } else {
                $error = "Unable to update course. Check whether the course code already exists.";
            }

            mysqli_stmt_close($stmt);

        } else {
            $error = "Database error: " . mysqli_error($conn);
        }
    }
}

// ======================================
// DELETE COURSE
// ======================================
if (isset($_POST["delete_course"])) {

    $course_id = (int)($_POST["course_id"] ?? 0);

    if ($course_id > 0) {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM courses WHERE course_id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "i", $course_id);

            if (mysqli_stmt_execute($stmt)) {
                header("Location: index.php?deleted=1");
                exit;
            } else {
                $error = "This course cannot be deleted because it may be connected to existing enrolments or other records.";
            }

            mysqli_stmt_close($stmt);

        } else {
            $error = "Database error: " . mysqli_error($conn);
        }
    }
}

// ======================================
// SUCCESS MESSAGES
// ======================================
if (isset($_GET["added"])) {
    $message = "Course added successfully.";
} elseif (isset($_GET["updated"])) {
    $message = "Course updated successfully.";
} elseif (isset($_GET["deleted"])) {
    $message = "Course deleted successfully.";
}

// ======================================
// GET COURSE FOR EDITING
// ======================================
if (isset($_GET["edit"])) {

    $id = (int)$_GET["edit"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM courses WHERE course_id = ?"
    );

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $editCourse = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$editCourse) {
            $error = "Course not found.";
        }

    } else {
        $error = "Unable to retrieve course details.";
    }
}

// ======================================
// GET ALL DEPARTMENTS
// ======================================
$departments = mysqli_query(
    $conn,
    "SELECT department_id, department_name
     FROM departments
     ORDER BY department_name ASC"
);

if (!$departments) {
    die("Unable to retrieve departments: " . mysqli_error($conn));
}

// ======================================
// GET ALL COURSES
// ======================================
$courses = mysqli_query(
    $conn,
    "SELECT courses.*, departments.department_name
     FROM courses
     LEFT JOIN departments
     ON courses.department_id = departments.department_id
     ORDER BY courses.course_id DESC"
);

if (!$courses) {
    die("Unable to retrieve courses: " . mysqli_error($conn));
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Courses Management | Student Management System</title>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    margin: 0;
    padding: 20px;
    color: #333;
}

.container {
    max-width: 1200px;
    margin: 20px auto;
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

h1, h2 {
    color: #243b55;
}

.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #1769aa;
    text-decoration: none;
    font-weight: bold;
}

.back:hover {
    text-decoration: underline;
}

/* COURSE FORM */

.course-form {
    display: grid;
    gap: 15px;
    max-width: 600px;
}

input, select, textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
    font-family: Arial, sans-serif;
}

input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #1769aa;
}

textarea {
    min-height: 100px;
    resize: vertical;
}

.submit-btn {
    background: #1769aa;
    color: white;
    padding: 13px;
    border: none;
    border-radius: 6px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

.submit-btn:hover {
    background: #12558b;
}

.cancel {
    display: inline-block;
    margin-top: 15px;
    color: #1769aa;
    text-decoration: none;
}

/* MESSAGES */

.success {
    background: #d4edda;
    color: #155724;
    padding: 13px;
    border-radius: 6px;
    margin-top: 15px;
}

.error {
    background: #f8d7da;
    color: #721c24;
    padding: 13px;
    border-radius: 6px;
    margin-top: 15px;
}

/* COURSES TABLE */

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

th, td {
    padding: 14px;
    border: 1px solid #ddd;
    text-align: left;
    vertical-align: middle;
}

th {
    background: #1769aa;
    color: white;
}

tbody tr:hover {
    background: #f5f8fc;
}

/* ACTION BUTTONS */

.action-buttons {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: nowrap;
}

.edit-btn,
.delete-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 85px;
    height: 38px;
    padding: 0 15px;
    border: none;
    border-radius: 6px;
    color: white;
    font-size: 14px;
    font-weight: bold;
    text-decoration: none;
    cursor: pointer;
}

.edit-btn {
    background: #e6a700;
}

.edit-btn:hover {
    background: #c58f00;
}

.delete-btn {
    background: #dc3545;
}

.delete-btn:hover {
    background: #bd2130;
}

.delete-form {
    margin: 0;
    padding: 0;
}

@media(max-width: 700px) {

    .container {
        padding: 15px;
    }

    table {
        min-width: 950px;
    }

}

</style>


<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

<div class="container">

    <a href="../index.php" class="back">
        ← Back to Dashboard
    </a>

    <h1>Courses Management</h1>

    <p>
        Register, view, edit and manage university courses.
    </p>

    <?php if ($message): ?>

        <div class="success">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <!-- ADD OR EDIT COURSE -->

    <h2>
        <?= $editCourse ? "Edit Course" : "Register New Course" ?>
    </h2>

    <form method="POST" class="course-form">

        <?php if ($editCourse): ?>

            <input
                type="hidden"
                name="course_id"
                value="<?= (int)$editCourse["course_id"] ?>"
            >

        <?php endif; ?>

        <input
            type="text"
            name="course_code"
            placeholder="Course Code (e.g. CS101)"
            value="<?= htmlspecialchars($editCourse["course_code"] ?? "") ?>"
            required
        >

        <input
            type="text"
            name="course_name"
            placeholder="Course Name"
            value="<?= htmlspecialchars($editCourse["course_name"] ?? "") ?>"
            required
        >

        <select name="department_id" required>

            <option value="">Select Department</option>

            <?php while ($department = mysqli_fetch_assoc($departments)): ?>

                <option
                    value="<?= (int)$department["department_id"] ?>"
                    <?= (
                        isset($editCourse["department_id"]) &&
                        $editCourse["department_id"] == $department["department_id"]
                    ) ? "selected" : "" ?>
                >

                    <?= htmlspecialchars($department["department_name"]) ?>

                </option>

            <?php endwhile; ?>

        </select>

        <textarea
            name="description"
            placeholder="Course Description"
        ><?= htmlspecialchars($editCourse["description"] ?? "") ?></textarea>

        <button
            type="submit"
            name="<?= $editCourse ? "update_course" : "add_course" ?>"
            class="submit-btn"
        >

            <?= $editCourse ? "Update Course" : "Add Course" ?>

        </button>

    </form>

    <?php if ($editCourse): ?>

        <a href="index.php" class="cancel">
            Cancel Editing
        </a>

    <?php endif; ?>

    <!-- EXISTING COURSES -->

    <h2>Existing Courses</h2>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Department</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

                <?php if (mysqli_num_rows($courses) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($courses)): ?>

                        <tr>

                            <td>
                                <?= (int)$row["course_id"] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["course_code"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["course_name"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["department_name"] ?? "Not assigned") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["description"] ?? "") ?>
                            </td>

                            <td>

                                <div class="action-buttons">

                                    <a
                                        href="index.php?edit=<?= (int)$row["course_id"] ?>"
                                        class="edit-btn"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        class="delete-form"
                                        onsubmit="return confirm('Are you sure you want to delete this course?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="course_id"
                                            value="<?= (int)$row["course_id"] ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="delete_course"
                                            class="delete-btn"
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
                        <td colspan="6">
                            No courses found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
