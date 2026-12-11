
<?php
require_once "../config/db.php";

$message = "";
$error = "";
$editEnrolment = null;

$allowedStatuses = ["Active", "Completed", "Cancelled"];

// ========================================
// ADD ENROLMENT
// ========================================
if (isset($_POST["add_enrolment"])) {

    $student_id = (int)($_POST["student_id"] ?? 0);
    $course_id = (int)($_POST["course_id"] ?? 0);
    $enrolment_date = $_POST["enrolment_date"] ?? "";
    $status = $_POST["status"] ?? "Active";

    if (
        $student_id <= 0 ||
        $course_id <= 0 ||
        $enrolment_date === "" ||
        !in_array($status, $allowedStatuses, true)
    ) {
        $error = "Please fill in all required fields correctly.";

    } else {

        // Check for an existing student-course combination
        $check = mysqli_prepare(
            $conn,
            "SELECT enrolment_id FROM enrolments
             WHERE student_id = ? AND course_id = ?"
        );

        if (!$check) {
            $error = "Database error: " . mysqli_error($conn);
        } else {

            mysqli_stmt_bind_param(
                $check,
                "ii",
                $student_id,
                $course_id
            );

            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);

            if (mysqli_stmt_num_rows($check) > 0) {

                $error = "This student is already enrolled in the selected course.";

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO enrolments
                    (student_id, course_id, enrolment_date, status)
                    VALUES (?, ?, ?, ?)"
                );

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "iiss",
                        $student_id,
                        $course_id,
                        $enrolment_date,
                        $status
                    );

                    try {

                        mysqli_stmt_execute($stmt);

                        mysqli_stmt_close($stmt);
                        mysqli_stmt_close($check);

                        header("Location: index.php?added=1");
                        exit;

                    } catch (mysqli_sql_exception $e) {

                        if ($e->getCode() == 1062) {
                            $error = "This student is already enrolled in the selected course.";
                        } else {
                            $error = "Unable to add enrolment. Please try again.";
                        }

                        mysqli_stmt_close($stmt);
                    }

                } else {
                    $error = "Unable to prepare enrolment: " . mysqli_error($conn);
                }
            }

            mysqli_stmt_close($check);
        }
    }
}

// ========================================
// UPDATE ENROLMENT
// ========================================
if (isset($_POST["update_enrolment"])) {

    $enrolment_id = (int)($_POST["enrolment_id"] ?? 0);
    $student_id = (int)($_POST["student_id"] ?? 0);
    $course_id = (int)($_POST["course_id"] ?? 0);
    $enrolment_date = $_POST["enrolment_date"] ?? "";
    $status = $_POST["status"] ?? "";

    if (
        $enrolment_id <= 0 ||
        $student_id <= 0 ||
        $course_id <= 0 ||
        $enrolment_date === "" ||
        !in_array($status, $allowedStatuses, true)
    ) {
        $error = "Please provide valid enrolment details.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE enrolments
             SET student_id = ?,
                 course_id = ?,
                 enrolment_date = ?,
                 status = ?
             WHERE enrolment_id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "iissi",
                $student_id,
                $course_id,
                $enrolment_date,
                $status,
                $enrolment_id
            );

            try {

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                header("Location: index.php?updated=1");
                exit;

            } catch (mysqli_sql_exception $e) {

                if ($e->getCode() == 1062) {
                    $error = "This student is already enrolled in the selected course.";
                } else {
                    $error = "Unable to update enrolment. Please try again.";
                }

                mysqli_stmt_close($stmt);
            }

        } else {
            $error = "Unable to prepare update: " . mysqli_error($conn);
        }
    }
}

// ========================================
// DELETE ENROLMENT
// ========================================
if (isset($_POST["delete_enrolment"])) {

    $enrolment_id = (int)($_POST["enrolment_id"] ?? 0);

    if ($enrolment_id > 0) {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM enrolments WHERE enrolment_id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $enrolment_id
            );

            try {

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                header("Location: index.php?deleted=1");
                exit;

            } catch (mysqli_sql_exception $e) {

                $error = "Unable to delete enrolment. Please try again.";
                mysqli_stmt_close($stmt);
            }

        } else {
            $error = "Unable to prepare delete: " . mysqli_error($conn);
        }

    } else {
        $error = "Invalid enrolment ID.";
    }
}

// ========================================
// SUCCESS MESSAGES
// ========================================
if (isset($_GET["added"])) {
    $message = "Student enrolled successfully.";

} elseif (isset($_GET["updated"])) {
    $message = "Enrolment updated successfully.";

} elseif (isset($_GET["deleted"])) {
    $message = "Enrolment deleted successfully.";
}

// ========================================
// GET ENROLMENT FOR EDITING
// ========================================
if (isset($_GET["edit"])) {

    $id = (int)$_GET["edit"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM enrolments WHERE enrolment_id = ?"
    );

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $editEnrolment = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$editEnrolment) {
            $error = "Enrolment record not found.";
        }

    } else {
        $error = "Unable to retrieve enrolment.";
    }
}

// ========================================
// GET STUDENTS
// ========================================
$students = mysqli_query(
    $conn,
    "SELECT student_id, first_name, last_name
     FROM students
     ORDER BY first_name ASC, last_name ASC"
);

if (!$students) {
    die("Unable to retrieve students: " . mysqli_error($conn));
}

// ========================================
// GET COURSES
// ========================================
$courses = mysqli_query(
    $conn,
    "SELECT course_id, course_code, course_name
     FROM courses
     ORDER BY course_name ASC"
);

if (!$courses) {
    die("Unable to retrieve courses: " . mysqli_error($conn));
}

// ========================================
// GET ALL ENROLMENTS
// ========================================
$enrolments = mysqli_query(
    $conn,
    "SELECT
        enrolments.enrolment_id,
        enrolments.enrolment_date,
        enrolments.status,
        students.student_id,
        students.first_name,
        students.last_name,
        courses.course_id,
        courses.course_code,
        courses.course_name
     FROM enrolments
     INNER JOIN students
        ON enrolments.student_id = students.student_id
     INNER JOIN courses
        ON enrolments.course_id = courses.course_id
     ORDER BY enrolments.enrolment_id DESC"
);

if (!$enrolments) {
    die("Unable to retrieve enrolments: " . mysqli_error($conn));
}

$totalEnrolments = mysqli_num_rows($enrolments);

// ========================================
// COUNT ENROLMENT STATUSES
// ========================================
$statusCounts = [
    "Active" => 0,
    "Completed" => 0,
    "Cancelled" => 0
];

$countResult = mysqli_query(
    $conn,
    "SELECT status, COUNT(*) AS total
     FROM enrolments
     GROUP BY status"
);

if ($countResult) {

    while ($count = mysqli_fetch_assoc($countResult)) {

        if (isset($statusCounts[$count["status"]])) {
            $statusCounts[$count["status"]] = (int)$count["total"];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Enrolments Management</title>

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
    max-width: 1250px;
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

.enrolment-form {
    display: grid;
    gap: 15px;
    max-width: 650px;
}

input, select {
    width: 100%;
    padding: 13px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
}

input:focus, select:focus {
    outline: none;
    border-color: #1769aa;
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

.success {
    background: #d4edda;
    color: #155724;
    padding: 13px;
    border-radius: 6px;
    margin: 15px 0;
}

.error {
    background: #f8d7da;
    color: #721c24;
    padding: 13px;
    border-radius: 6px;
    margin: 15px 0;
    overflow-wrap: anywhere;
}

.summary {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin: 25px 0;
}

.summary-card {
    background: #eef4fa;
    border-left: 5px solid #1769aa;
    padding: 18px;
    border-radius: 7px;
}

.summary-card h3 {
    margin: 0 0 10px;
    font-size: 15px;
}

.summary-card p {
    font-size: 25px;
    font-weight: bold;
    color: #1769aa;
    margin: 0;
}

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
    padding: 13px;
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

.status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.active {
    background: #d4edda;
    color: #155724;
}

.completed {
    background: #cce5ff;
    color: #004085;
}

.cancelled {
    background: #f8d7da;
    color: #721c24;
}

.action-buttons {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: nowrap;
}

.edit-btn, .delete-btn {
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
}

@media(max-width: 800px) {

    .summary {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 500px) {

    .container {
        padding: 15px;
    }

    .summary {
        grid-template-columns: 1fr;
    }

    table {
        min-width: 1000px;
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

<h1>Enrolments Management</h1>

<p>
Register students into courses and manage their enrolment records.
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

<!-- SUMMARY CARDS -->

<div class="summary">

    <div class="summary-card">
        <h3>Total Enrolments</h3>
        <p><?= $totalEnrolments ?></p>
    </div>

    <div class="summary-card">
        <h3>Active</h3>
        <p><?= $statusCounts["Active"] ?></p>
    </div>

    <div class="summary-card">
        <h3>Completed</h3>
        <p><?= $statusCounts["Completed"] ?></p>
    </div>

    <div class="summary-card">
        <h3>Cancelled</h3>
        <p><?= $statusCounts["Cancelled"] ?></p>
    </div>

</div>

<!-- ENROLMENT FORM -->

<h2>
    <?= $editEnrolment ? "Edit Enrolment" : "Register New Enrolment" ?>
</h2>

<form method="POST" class="enrolment-form">

    <?php if ($editEnrolment): ?>

        <input
            type="hidden"
            name="enrolment_id"
            value="<?= (int)$editEnrolment["enrolment_id"] ?>"
        >

    <?php endif; ?>

    <label><strong>Select Student</strong></label>

    <select name="student_id" required>

        <option value="">Choose Student</option>

        <?php while ($student = mysqli_fetch_assoc($students)): ?>

            <option
                value="<?= (int)$student["student_id"] ?>"
                <?= (
                    isset($editEnrolment["student_id"]) &&
                    $editEnrolment["student_id"] == $student["student_id"]
                ) ? "selected" : "" ?>
            >

                <?= htmlspecialchars(
                    $student["first_name"] . " " .
                    $student["last_name"] .
                    " (ID: " . $student["student_id"] . ")"
                ) ?>

            </option>

        <?php endwhile; ?>

    </select>

    <label><strong>Select Course</strong></label>

    <select name="course_id" required>

        <option value="">Choose Course</option>

        <?php while ($course = mysqli_fetch_assoc($courses)): ?>

            <option
                value="<?= (int)$course["course_id"] ?>"
                <?= (
                    isset($editEnrolment["course_id"]) &&
                    $editEnrolment["course_id"] == $course["course_id"]
                ) ? "selected" : "" ?>
            >

                <?= htmlspecialchars(
                    $course["course_code"] . " - " .
                    $course["course_name"]
                ) ?>

            </option>

        <?php endwhile; ?>

    </select>

    <label><strong>Enrolment Date</strong></label>

    <input
        type="date"
        name="enrolment_date"
        value="<?= htmlspecialchars($editEnrolment["enrolment_date"] ?? date("Y-m-d")) ?>"
        required
    >

    <label><strong>Enrolment Status</strong></label>

    <select name="status" required>

        <option
            value="Active"
            <?= (
                ($editEnrolment["status"] ?? "Active") === "Active"
            ) ? "selected" : "" ?>
        >
            Active
        </option>

        <option
            value="Completed"
            <?= (
                ($editEnrolment["status"] ?? "") === "Completed"
            ) ? "selected" : "" ?>
        >
            Completed
        </option>

        <option
            value="Cancelled"
            <?= (
                ($editEnrolment["status"] ?? "") === "Cancelled"
            ) ? "selected" : "" ?>
        >
            Cancelled
        </option>

    </select>

    <button
        type="submit"
        name="<?= $editEnrolment ? "update_enrolment" : "add_enrolment" ?>"
        class="submit-btn"
    >
        <?= $editEnrolment ? "Update Enrolment" : "Enrol Student" ?>
    </button>

</form>

<?php if ($editEnrolment): ?>

    <a href="index.php" class="cancel">
        Cancel Editing
    </a>

<?php endif; ?>

<!-- EXISTING ENROLMENTS -->

<h2>Existing Enrolments</h2>

<div class="table-wrapper">

<table>

<thead>

<tr>
    <th>Enrolment ID</th>
    <th>Student ID</th>
    <th>Student Name</th>
    <th>Course Code</th>
    <th>Course Name</th>
    <th>Enrolment Date</th>
    <th>Status</th>
    <th>Actions</th>
</tr>

</thead>

<tbody>

<?php if (mysqli_num_rows($enrolments) > 0): ?>

    <?php while ($row = mysqli_fetch_assoc($enrolments)): ?>

        <tr>

            <td>
                <?= (int)$row["enrolment_id"] ?>
            </td>

            <td>
                <?= (int)$row["student_id"] ?>
            </td>

            <td>
                <?= htmlspecialchars(
                    $row["first_name"] . " " . $row["last_name"]
                ) ?>
            </td>

            <td>
                <?= htmlspecialchars($row["course_code"]) ?>
            </td>

            <td>
                <?= htmlspecialchars($row["course_name"]) ?>
            </td>

            <td>
                <?= htmlspecialchars($row["enrolment_date"]) ?>
            </td>

            <td>

                <?php
                $statusClass = strtolower($row["status"] ?? "active");
                ?>

                <span class="status <?= htmlspecialchars($statusClass) ?>">
                    <?= htmlspecialchars($row["status"] ?? "Active") ?>
                </span>

            </td>

            <td>

                <div class="action-buttons">

                    <a
                        href="index.php?edit=<?= (int)$row["enrolment_id"] ?>"
                        class="edit-btn"
                    >
                        Edit
                    </a>

                    <form
                        method="POST"
                        class="delete-form"
                        onsubmit="return confirm('Are you sure you want to delete this enrolment?');"
                    >

                        <input
                            type="hidden"
                            name="enrolment_id"
                            value="<?= (int)$row["enrolment_id"] ?>"
                        >

                        <button
                            type="submit"
                            name="delete_enrolment"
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
        <td colspan="8">No enrolment records found.</td>
    </tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>

</body>
</html>
