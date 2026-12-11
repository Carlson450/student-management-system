<?php
session_start();

// ========================================
// ADMINISTRATOR ACCESS ONLY
// ========================================

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/db.php";

$message = "";
$error = "";
$editLecturer = null;

// Display generated login credentials once
$loginCredentials = $_SESSION['new_lecturer_login'] ?? null;
unset($_SESSION['new_lecturer_login']);


// ========================================
// ADD NEW LECTURER
// ========================================

if (isset($_POST["add_lecturer"])) {

    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $department_id = (int)($_POST["department_id"] ?? 0);
    $hire_date = $_POST["hire_date"] ?? "";
    $course_ids = $_POST["course_ids"] ?? [];

    if (
        $first_name === "" ||
        $last_name === "" ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $department_id <= 0
    ) {
        $error = "Please provide valid lecturer details.";
    } else {

        mysqli_begin_transaction($conn);

        try {

            $hire_date = $hire_date !== "" ? $hire_date : null;

            // Register lecturer
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO lectures
                (first_name, last_name, email, phone, department_id, hire_date)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            if (!$stmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "ssssis",
                $first_name,
                $last_name,
                $email,
                $phone,
                $department_id,
                $hire_date
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            $lecture_id = mysqli_insert_id($conn);

            mysqli_stmt_close($stmt);


            // ========================================
            // ASSIGN SELECTED COURSES
            // ========================================

            if (is_array($course_ids)) {

                $assign = mysqli_prepare(
                    $conn,
                    "INSERT INTO lecture_courses
                    (lecture_id, course_id)
                    VALUES (?, ?)"
                );

                if (!$assign) {
                    throw new Exception(mysqli_error($conn));
                }

                foreach ($course_ids as $course_id) {

                    $course_id = (int)$course_id;

                    if ($course_id > 0) {

                        mysqli_stmt_bind_param(
                            $assign,
                            "ii",
                            $lecture_id,
                            $course_id
                        );

                        if (!mysqli_stmt_execute($assign)) {
                            throw new Exception(mysqli_stmt_error($assign));
                        }
                    }
                }

                mysqli_stmt_close($assign);
            }


            // ========================================
            // GENERATE LECTURER USERNAME
            // ========================================

            $baseUsername = strtolower(
                preg_replace(
                    '/[^a-zA-Z0-9]+/',
                    '.',
                    trim($first_name . '.' . $last_name)
                )
            );

            $baseUsername = trim(substr($baseUsername, 0, 40), '.');

            if ($baseUsername === "") {
                $baseUsername = "lecturer";
            }

            $username = $baseUsername;
            $counter = 1;

            // Check whether username already exists
            while (true) {

                $checkUsername = mysqli_prepare(
                    $conn,
                    "SELECT user_id FROM users WHERE username = ?"
                );

                if (!$checkUsername) {
                    throw new Exception(mysqli_error($conn));
                }

                mysqli_stmt_bind_param(
                    $checkUsername,
                    "s",
                    $username
                );

                mysqli_stmt_execute($checkUsername);

                $usernameResult = mysqli_stmt_get_result($checkUsername);

                $exists = mysqli_num_rows($usernameResult) > 0;

                mysqli_stmt_close($checkUsername);

                if (!$exists) {
                    break;
                }

                $username = $baseUsername . $counter;
                $counter++;
            }


            // ========================================
            // GENERATE TEMPORARY PASSWORD
            // ========================================

            $temporaryPassword = bin2hex(random_bytes(6));

            $hashedPassword = password_hash(
                $temporaryPassword,
                PASSWORD_DEFAULT
            );


            // ========================================
            // CREATE LECTURER LOGIN ACCOUNT
            // ========================================

            $userStmt = mysqli_prepare(
                $conn,
                "INSERT INTO users
                (username, password, role, student_id, lecture_id)
                VALUES (?, ?, 'lecturer', NULL, ?)"
            );

            if (!$userStmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $userStmt,
                "ssi",
                $username,
                $hashedPassword,
                $lecture_id
            );

            if (!mysqli_stmt_execute($userStmt)) {
                throw new Exception(mysqli_stmt_error($userStmt));
            }

            mysqli_stmt_close($userStmt);


            // ========================================
            // SAVE ALL CHANGES
            // ========================================

            mysqli_commit($conn);

            // Store credentials temporarily for display
            $_SESSION['new_lecturer_login'] = [
                'username' => $username,
                'password' => $temporaryPassword
            ];

            header("Location: index.php?added=1");
            exit;

        } catch (Throwable $e) {

            mysqli_rollback($conn);

            $error = "Unable to register lecturer. Details: " . $e->getMessage();
        }
    }
}


// ========================================
// UPDATE LECTURER
// ========================================

if (isset($_POST["update_lecturer"])) {

    $lecture_id = (int)($_POST["lecture_id"] ?? 0);
    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $department_id = (int)($_POST["department_id"] ?? 0);
    $hire_date = $_POST["hire_date"] ?? "";
    $course_ids = $_POST["course_ids"] ?? [];

    if (
        $lecture_id <= 0 ||
        $first_name === "" ||
        $last_name === "" ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $department_id <= 0
    ) {
        $error = "Please provide all required lecturer details.";
    } else {

        mysqli_begin_transaction($conn);

        try {

            $hire_date = $hire_date !== "" ? $hire_date : null;

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE lectures
                 SET first_name = ?,
                     last_name = ?,
                     email = ?,
                     phone = ?,
                     department_id = ?,
                     hire_date = ?
                 WHERE lecture_id = ?"
            );

            if (!$stmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "ssssisi",
                $first_name,
                $last_name,
                $email,
                $phone,
                $department_id,
                $hire_date,
                $lecture_id
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_close($stmt);


            // Remove previous course assignments
            $deleteAssignments = mysqli_prepare(
                $conn,
                "DELETE FROM lecture_courses
                 WHERE lecture_id = ?"
            );

            if (!$deleteAssignments) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $deleteAssignments,
                "i",
                $lecture_id
            );

            if (!mysqli_stmt_execute($deleteAssignments)) {
                throw new Exception(mysqli_stmt_error($deleteAssignments));
            }

            mysqli_stmt_close($deleteAssignments);


            // Save new course assignments
            if (is_array($course_ids)) {

                $assign = mysqli_prepare(
                    $conn,
                    "INSERT INTO lecture_courses
                    (lecture_id, course_id)
                    VALUES (?, ?)"
                );

                if (!$assign) {
                    throw new Exception(mysqli_error($conn));
                }

                foreach ($course_ids as $course_id) {

                    $course_id = (int)$course_id;

                    if ($course_id > 0) {

                        mysqli_stmt_bind_param(
                            $assign,
                            "ii",
                            $lecture_id,
                            $course_id
                        );

                        if (!mysqli_stmt_execute($assign)) {
                            throw new Exception(mysqli_stmt_error($assign));
                        }
                    }
                }

                mysqli_stmt_close($assign);
            }

            mysqli_commit($conn);

            header("Location: index.php?updated=1");
            exit;

        } catch (Throwable $e) {

            mysqli_rollback($conn);

            $error = "Unable to update lecturer. Details: " . $e->getMessage();
        }
    }
}


// ========================================
// DELETE LECTURER
// ========================================

if (isset($_POST["delete_lecturer"])) {

    $lecture_id = (int)($_POST["lecture_id"] ?? 0);

    if ($lecture_id > 0) {

        mysqli_begin_transaction($conn);

        try {

            // Delete lecturer login account
            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM users WHERE lecture_id = ?"
            );

            if (!$stmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param($stmt, "i", $lecture_id);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_close($stmt);


            // Delete course assignments
            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM lecture_courses
                 WHERE lecture_id = ?"
            );

            if (!$stmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param($stmt, "i", $lecture_id);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_close($stmt);


            // Delete lecturer
            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM lectures
                 WHERE lecture_id = ?"
            );

            if (!$stmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param($stmt, "i", $lecture_id);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_close($stmt);

            mysqli_commit($conn);

            header("Location: index.php?deleted=1");
            exit;

        } catch (Throwable $e) {

            mysqli_rollback($conn);

            $error = "Unable to delete lecturer. Details: " . $e->getMessage();
        }
    }
}


// ========================================
// SUCCESS MESSAGES
// ========================================

if (isset($_GET["added"])) {

    $message = "Lecturer registered successfully.";

} elseif (isset($_GET["updated"])) {

    $message = "Lecturer updated successfully.";

} elseif (isset($_GET["deleted"])) {

    $message = "Lecturer deleted successfully.";
}


// ========================================
// GET LECTURER FOR EDITING
// ========================================

if (isset($_GET["edit"])) {

    $id = (int)$_GET["edit"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM lectures WHERE lecture_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $editLecturer = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$editLecturer) {
        $error = "Lecturer not found.";
    }
}


// ========================================
// GET DEPARTMENTS
// ========================================

$departments = mysqli_query(
    $conn,
    "SELECT * FROM departments
     ORDER BY department_name ASC"
);

if (!$departments) {
    die("Unable to retrieve departments: " . mysqli_error($conn));
}

$departmentList = [];

while ($department = mysqli_fetch_assoc($departments)) {
    $departmentList[] = $department;
}


// ========================================
// GET COURSES
// ========================================

$courses = mysqli_query(
    $conn,
    "SELECT * FROM courses
     ORDER BY course_name ASC"
);

if (!$courses) {
    die("Unable to retrieve courses: " . mysqli_error($conn));
}

$courseList = [];

while ($course = mysqli_fetch_assoc($courses)) {
    $courseList[] = $course;
}


// ========================================
// GET EXISTING COURSE ASSIGNMENTS
// ========================================

$selectedCourses = [];

if ($editLecturer) {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT course_id
         FROM lecture_courses
         WHERE lecture_id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $editLecturer["lecture_id"]
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $selectedCourses[] = (int)$row["course_id"];
    }

    mysqli_stmt_close($stmt);
}


// ========================================
// GET ALL LECTURERS
// ========================================

$lecturers = mysqli_query(
    $conn,
    "SELECT lectures.*, departments.department_name
     FROM lectures
     LEFT JOIN departments
     ON lectures.department_id = departments.department_id
     ORDER BY lectures.lecture_id DESC"
);

if (!$lecturers) {
    die("Unable to retrieve lecturers: " . mysqli_error($conn));
}


// ========================================
// GET ALL LECTURER-COURSE ASSIGNMENTS
// ========================================

$allAssignments = mysqli_query(
    $conn,
    "SELECT lecture_courses.lecture_id,
            courses.course_code,
            courses.course_name
     FROM lecture_courses
     INNER JOIN courses
     ON lecture_courses.course_id = courses.course_id
     ORDER BY courses.course_code ASC"
);

$assignmentList = [];

if ($allAssignments) {

    while ($assignment = mysqli_fetch_assoc($allAssignments)) {

        $id = (int)$assignment["lecture_id"];

        $assignmentList[$id][] =
            $assignment["course_code"] . " - " . $assignment["course_name"];
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Lecturers Management | Student Management System</title>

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

.lecturer-form {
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

.course-select {
    min-height: 140px;
}

.hint {
    color: #666;
    font-size: 13px;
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
    margin-top: 15px;
}

.error {
    background: #f8d7da;
    color: #721c24;
    padding: 13px;
    border-radius: 6px;
    margin-top: 15px;
    overflow-wrap: anywhere;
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

@media(max-width: 700px) {

    .container {
        padding: 15px;
    }

    table {
        min-width: 1100px;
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

<h1>Lecturers Management</h1>

<p>
Register, view, edit and manage lecturers and their teaching assignments.
</p>


<?php if ($message): ?>

    <div class="success">
        <?= htmlspecialchars($message) ?>
    </div>

<?php endif; ?>


<?php if ($loginCredentials): ?>

    <div class="success">

        <h3>Lecturer Login Account Created Successfully!</h3>

        <p>
            <strong>Username:</strong>
            <?= htmlspecialchars($loginCredentials['username']) ?>
        </p>

        <p>
            <strong>Temporary Password:</strong>
            <?= htmlspecialchars($loginCredentials['password']) ?>
        </p>

        <p>
            Please provide these login details securely to the lecturer.
        </p>

    </div>

<?php endif; ?>


<?php if ($error): ?>

    <div class="error">
        <?= htmlspecialchars($error) ?>
    </div>

<?php endif; ?>


<h2>
    <?= $editLecturer ? "Edit Lecturer" : "Register New Lecturer" ?>
</h2>


<form method="POST" class="lecturer-form">

    <?php if ($editLecturer): ?>

        <input
            type="hidden"
            name="lecture_id"
            value="<?= (int)$editLecturer["lecture_id"] ?>"
        >

    <?php endif; ?>


    <input
        type="text"
        name="first_name"
        placeholder="First Name"
        value="<?= htmlspecialchars($editLecturer["first_name"] ?? "") ?>"
        required
    >


    <input
        type="text"
        name="last_name"
        placeholder="Last Name"
        value="<?= htmlspecialchars($editLecturer["last_name"] ?? "") ?>"
        required
    >


    <input
        type="email"
        name="email"
        placeholder="Email Address"
        value="<?= htmlspecialchars($editLecturer["email"] ?? "") ?>"
        required
    >


    <input
        type="text"
        name="phone"
        placeholder="Phone Number"
        value="<?= htmlspecialchars($editLecturer["phone"] ?? "") ?>"
    >


    <label><strong>Department</strong></label>

    <select name="department_id" required>

        <option value="">Select Department</option>

        <?php foreach ($departmentList as $department): ?>

            <option
                value="<?= (int)$department["department_id"] ?>"
                <?= (
                    isset($editLecturer["department_id"]) &&
                    $editLecturer["department_id"] == $department["department_id"]
                ) ? "selected" : "" ?>
            >
                <?= htmlspecialchars($department["department_name"]) ?>
            </option>

        <?php endforeach; ?>

    </select>


    <label><strong>Hire Date</strong></label>

    <input
        type="date"
        name="hire_date"
        value="<?= htmlspecialchars($editLecturer["hire_date"] ?? "") ?>"
    >


    <label><strong>Assign Courses</strong></label>

    <select
        name="course_ids[]"
        class="course-select"
        multiple
    >

        <?php foreach ($courseList as $course): ?>

            <option
                value="<?= (int)$course["course_id"] ?>"
                <?= in_array(
                    (int)$course["course_id"],
                    $selectedCourses,
                    true
                ) ? "selected" : "" ?>
            >
                <?= htmlspecialchars(
                    $course["course_code"] . " - " . $course["course_name"]
                ) ?>
            </option>

        <?php endforeach; ?>

    </select>


    <span class="hint">
        Hold CTRL (Windows) while clicking to select multiple courses.
    </span>


    <button
        type="submit"
        name="<?= $editLecturer ? "update_lecturer" : "add_lecturer" ?>"
        class="submit-btn"
    >
        <?= $editLecturer ? "Update Lecturer" : "Register Lecturer" ?>
    </button>

</form>


<?php if ($editLecturer): ?>

    <a href="index.php" class="cancel">
        Cancel Editing
    </a>

<?php endif; ?>


<h2>Existing Lecturers</h2>


<div class="table-wrapper">

<table>

<thead>

<tr>
    <th>ID</th>
    <th>First Name</th>
    <th>Last Name</th>
    <th>Email</th>
    <th>Phone</th>
    <th>Department</th>
    <th>Hire Date</th>
    <th>Assigned Courses</th>
    <th>Actions</th>
</tr>

</thead>


<tbody>

<?php if (mysqli_num_rows($lecturers) > 0): ?>

    <?php while ($row = mysqli_fetch_assoc($lecturers)): ?>

        <tr>

            <td><?= (int)$row["lecture_id"] ?></td>

            <td><?= htmlspecialchars($row["first_name"]) ?></td>

            <td><?= htmlspecialchars($row["last_name"]) ?></td>

            <td><?= htmlspecialchars($row["email"]) ?></td>

            <td><?= htmlspecialchars($row["phone"] ?? "") ?></td>

            <td>
                <?= htmlspecialchars($row["department_name"] ?? "Not assigned") ?>
            </td>

            <td>
                <?= htmlspecialchars($row["hire_date"] ?? "Not provided") ?>
            </td>

            <td>

                <?php if (!empty($assignmentList[(int)$row["lecture_id"]])): ?>

                    <?= htmlspecialchars(
                        implode(", ", $assignmentList[(int)$row["lecture_id"]])
                    ) ?>

                <?php else: ?>

                    Not assigned

                <?php endif; ?>

            </td>

            <td>

                <div class="action-buttons">

                    <a
                        href="index.php?edit=<?= (int)$row["lecture_id"] ?>"
                        class="edit-btn"
                    >
                        Edit
                    </a>


                    <form
                        method="POST"
                        class="delete-form"
                        onsubmit="return confirm('Are you sure you want to delete this lecturer and their course assignments?');"
                    >

                        <input
                            type="hidden"
                            name="lecture_id"
                            value="<?= (int)$row["lecture_id"] ?>"
                        >


                        <button
                            type="submit"
                            name="delete_lecturer"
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
        <td colspan="9">No lecturers found.</td>
    </tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>

</body>
</html>