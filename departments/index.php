
<?php
require_once "../config/db.php";

$message = "";
$error = "";
$editDepartment = null;

// ==================================
// ADD NEW DEPARTMENT
// ==================================
if (isset($_POST["add_department"])) {

    $name = trim($_POST["department_name"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($name === "") {
        $error = "Please enter the department name.";
    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO departments (department_name, description)
             VALUES (?, ?)"
        );

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "ss", $name, $description);

            if (mysqli_stmt_execute($stmt)) {
                header("Location: index.php?added=1");
                exit;
            } else {
                $error = "Unable to add department. Check whether the department already exists.";
            }

            mysqli_stmt_close($stmt);

        } else {
            $error = "Database error: " . mysqli_error($conn);
        }
    }
}

// ==================================
// UPDATE DEPARTMENT
// ==================================
if (isset($_POST["update_department"])) {

    $id = (int)($_POST["department_id"] ?? 0);
    $name = trim($_POST["department_name"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($id <= 0 || $name === "") {

        $error = "Please provide a valid department name.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE departments
             SET department_name = ?, description = ?
             WHERE department_id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "ssi",
                $name,
                $description,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: index.php?updated=1");
                exit;
            } else {
                $error = "Unable to update department.";
            }

            mysqli_stmt_close($stmt);

        } else {
            $error = "Database error: " . mysqli_error($conn);
        }
    }
}

// ==================================
// DELETE DEPARTMENT
// ==================================
if (isset($_POST["delete_department"])) {

    $id = (int)($_POST["department_id"] ?? 0);

    if ($id > 0) {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM departments WHERE department_id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "i", $id);

            if (mysqli_stmt_execute($stmt)) {
                header("Location: index.php?deleted=1");
                exit;
            } else {
                $error = "Department could not be deleted. It may be connected to existing courses.";
            }

            mysqli_stmt_close($stmt);

        } else {
            $error = "Database error: " . mysqli_error($conn);
        }
    }
}

// ==================================
// SUCCESS MESSAGES
// ==================================
if (isset($_GET["added"])) {

    $message = "Department added successfully.";

} elseif (isset($_GET["updated"])) {

    $message = "Department updated successfully.";

} elseif (isset($_GET["deleted"])) {

    $message = "Department deleted successfully.";

}

// ==================================
// GET DEPARTMENT FOR EDITING
// ==================================
if (isset($_GET["edit"])) {

    $id = (int)$_GET["edit"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM departments WHERE department_id = ?"
    );

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        $editDepartment = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$editDepartment) {
            $error = "Department not found.";
        }

    } else {
        $error = "Unable to retrieve department.";
    }
}

// ==================================
// GET ALL DEPARTMENTS
// ==================================
$departments = mysqli_query(
    $conn,
    "SELECT * FROM departments ORDER BY department_id DESC"
);

if (!$departments) {
    die("Database error: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Departments Management | Student Management System</title>

<style>

/* GENERAL STYLING */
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
    max-width: 1150px;
    margin: 20px auto;
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

/* HEADINGS */
h1 {
    color: #243b55;
    margin-bottom: 10px;
}

h2 {
    color: #243b55;
    margin-top: 30px;
    margin-bottom: 18px;
}

/* BACK TO DASHBOARD */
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

/* FORM */
.department-form {
    display: grid;
    gap: 15px;
    max-width: 600px;
}

input,
textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
    font-family: Arial, sans-serif;
}

input:focus,
textarea:focus {
    outline: none;
    border-color: #1769aa;
}

textarea {
    min-height: 100px;
    resize: vertical;
}

/* ADD AND UPDATE BUTTON */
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

/* CANCEL EDITING */
.cancel {
    display: inline-block;
    margin-top: 15px;
    color: #1769aa;
    text-decoration: none;
}

.cancel:hover {
    text-decoration: underline;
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

/* TABLE */
.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

th,
td {
    padding: 15px;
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

/* ACTION BUTTON CONTAINER */
.action-buttons {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 12px;
    flex-wrap: nowrap;
}

/* BOTH BUTTONS */
.edit-btn,
.delete-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 85px;
    height: 38px;
    padding: 0 16px;
    border: none;
    border-radius: 6px;
    color: white;
    font-size: 14px;
    font-weight: bold;
    text-decoration: none;
    cursor: pointer;
    transition: background 0.2s;
}

/* EDIT BUTTON */
.edit-btn {
    background: #e6a700;
}

.edit-btn:hover {
    background: #c58f00;
}

/* DELETE BUTTON */
.delete-btn {
    background: #dc3545;
}

.delete-btn:hover {
    background: #bd2130;
}

/* DELETE FORM */
.delete-form {
    margin: 0;
    padding: 0;
}

/* MOBILE RESPONSIVENESS */
@media (max-width: 700px) {

    .container {
        padding: 15px;
    }

    .table-wrapper {
        overflow-x: auto;
    }

    table {
        min-width: 800px;
    }

}

</style>


<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

<div class="container">

    <!-- BACK TO DASHBOARD -->
    <a href="../index.php" class="back">
        ← Back to Dashboard
    </a>

    <h1>Departments Management</h1>

    <p>
        Register, view, edit and manage academic departments.
    </p>

    <!-- SUCCESS MESSAGE -->
    <?php if ($message): ?>

        <div class="success">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <!-- ERROR MESSAGE -->
    <?php if ($error): ?>

        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <!-- ADD OR EDIT FORM -->
    <h2>
        <?= $editDepartment ? "Edit Department" : "Add New Department" ?>
    </h2>

    <form method="POST" class="department-form">

        <?php if ($editDepartment): ?>

            <input
                type="hidden"
                name="department_id"
                value="<?= (int)$editDepartment["department_id"] ?>"
            >

        <?php endif; ?>

        <input
            type="text"
            name="department_name"
            placeholder="Department Name"
            value="<?= htmlspecialchars($editDepartment["department_name"] ?? "") ?>"
            required
        >

        <textarea
            name="description"
            placeholder="Department Description"
        ><?= htmlspecialchars($editDepartment["description"] ?? "") ?></textarea>

        <button
            type="submit"
            name="<?= $editDepartment ? "update_department" : "add_department" ?>"
            class="submit-btn"
        >

            <?= $editDepartment ? "Update Department" : "Add Department" ?>

        </button>

    </form>

    <?php if ($editDepartment): ?>

        <a href="index.php" class="cancel">
            Cancel Editing
        </a>

    <?php endif; ?>

    <!-- DEPARTMENTS TABLE -->
    <h2>Existing Departments</h2>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Department Name</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

                <?php if (mysqli_num_rows($departments) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($departments)): ?>

                        <tr>

                            <td>
                                <?= (int)$row["department_id"] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["department_name"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["description"] ?? "") ?>
                            </td>

                            <td>

                                <div class="action-buttons">

                                    <!-- EDIT BUTTON -->
                                    <a
                                        href="index.php?edit=<?= (int)$row["department_id"] ?>"
                                        class="edit-btn"
                                    >
                                        Edit
                                    </a>

                                    <!-- DELETE BUTTON -->
                                    <form
                                        method="POST"
                                        class="delete-form"
                                        onsubmit="return confirm('Are you sure you want to delete this department?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="department_id"
                                            value="<?= (int)$row["department_id"] ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="delete_department"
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
                        <td colspan="4">
                            No departments found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
