
<?php
require_once __DIR__ . '/../config/db.php';

$errors = [];

// Get student ID from URL or POST
$student_id = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['student_id'] ?? '')
    : ($_GET['id'] ?? $_GET['student_id'] ?? '');

$student_id = trim((string)$student_id);

// Validate student ID
if ($student_id === '' || !ctype_digit($student_id) || (int)$student_id < 1) {
    die("Invalid student ID. Please return to the students list and select a student.");
}

$student_id = (int)$student_id;

// Fetch existing student
$fetch = $conn->prepare("
    SELECT *
    FROM students
    WHERE student_id = ?
");

$fetch->bind_param("i", $student_id);
$fetch->execute();

$result = $fetch->get_result();

if ($result->num_rows === 0) {
    $fetch->close();
    die("Student record not found in the database.");
}

$student = $result->fetch_assoc();
$fetch->close();

// Load existing information
$first_name = $student['first_name'];
$last_name = $student['last_name'];
$email = $student['email'];
$phone = $student['phone'];
$date_of_birth = $student['date_of_birth'];
$department_id = $student['department_id'];

// Process update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $date_of_birth = trim($_POST['date_of_birth'] ?? '');
    $department_id = trim($_POST['department_id'] ?? '');

    // Validate first name
    if ($first_name === '' || strlen($first_name) > 50) {
        $errors[] = "Enter a valid first name (maximum 50 characters).";
    }

    // Validate last name
    if ($last_name === '' || strlen($last_name) > 50) {
        $errors[] = "Enter a valid last name (maximum 50 characters).";
    }

    // Validate email
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 100
    ) {
        $errors[] = "Enter a valid email address.";
    }

    // Validate phone
    if ($phone === '' || strlen($phone) > 20) {
        $errors[] = "Enter a valid phone number.";
    }

    // Validate date of birth
    $date = DateTime::createFromFormat('Y-m-d', $date_of_birth);

    if (!$date || $date->format('Y-m-d') !== $date_of_birth) {
        $errors[] = "Enter a valid date of birth.";
    } elseif ($date_of_birth > date('Y-m-d')) {
        $errors[] = "Date of birth cannot be in the future.";
    }

    // Validate department
    if (
        $department_id === '' ||
        !ctype_digit($department_id)
    ) {
        $errors[] = "Please select a department.";
    } else {

        $deptCheck = $conn->prepare("
            SELECT department_id
            FROM departments
            WHERE department_id = ?
        ");

        $deptCheck->bind_param("i", $department_id);
        $deptCheck->execute();

        if ($deptCheck->get_result()->num_rows === 0) {
            $errors[] = "Selected department does not exist.";
        }

        $deptCheck->close();
    }

    // Check duplicate email
    if (empty($errors)) {

        $emailCheck = $conn->prepare("
            SELECT student_id
            FROM students
            WHERE email = ?
            AND student_id != ?
        ");

        $emailCheck->bind_param(
            "si",
            $email,
            $student_id
        );

        $emailCheck->execute();

        if ($emailCheck->get_result()->num_rows > 0) {
            $errors[] = "This email is already used by another student.";
        }

        $emailCheck->close();
    }

    // Save changes
    if (empty($errors)) {

        $update = $conn->prepare("
            UPDATE students
            SET
                first_name = ?,
                last_name = ?,
                email = ?,
                phone = ?,
                date_of_birth = ?,
                department_id = ?
            WHERE student_id = ?
        ");

        $update->bind_param(
            "sssssii",
            $first_name,
            $last_name,
            $email,
            $phone,
            $date_of_birth,
            $department_id,
            $student_id
        );

        if ($update->execute()) {

            $update->close();

            header("Location: index.php?updated=1");
            exit;

        } else {

            $errors[] = "Unable to update student. Please try again.";

            $update->close();
        }
    }
}

// Fetch departments
$departments = $conn->query("
    SELECT department_id, department_name
    FROM departments
    ORDER BY department_name ASC
");
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Student | Student Management System</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f4f6fb;
            font-family: Arial, sans-serif;
            color: #263248;
        }

        .main-content {
            max-width: 1100px;
            margin: auto;
            padding: 35px;
        }

        .page-title {
            font-size: 27px;
            font-weight: 700;
        }

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            border: 1px solid #e9edf3;
            box-shadow: 0 3px 12px rgba(0,0,0,0.03);
        }

        .form-label {
            font-weight: 600;
            color: #344054;
        }

        .form-control,
        .form-select {
            padding: 12px;
            border-radius: 7px;
        }

        .required {
            color: red;
        }

        @media(max-width: 768px) {
            .main-content {
                padding: 18px;
            }
        }

    </style>

</head>

<body>

<div class="main-content">

    <!-- Page Header -->

    <div class="d-flex justify-content-between
                align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h2 class="page-title">
                Edit Student
            </h2>

            <p class="text-muted">
                Update student information and academic details.
            </p>

        </div>

        <a href="index.php"
           class="btn btn-outline-secondary">

            Back to Students

        </a>

    </div>


    <!-- Edit Form -->

    <div class="form-card">

        <h5 class="fw-bold mb-1">
            Student Information
        </h5>

        <p class="text-muted mb-4">
            Student ID: #<?= htmlspecialchars((string)$student_id) ?>
        </p>


        <!-- Error Messages -->

        <?php if (!empty($errors)): ?>

            <div class="alert alert-danger">

                <strong>Please correct the following:</strong>

                <ul class="mb-0 mt-2">

                    <?php foreach ($errors as $error): ?>

                        <li>
                            <?= htmlspecialchars($error) ?>
                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>


        <form method="POST"
              action="edit.php?id=<?= $student_id ?>">

            <input
                type="hidden"
                name="student_id"
                value="<?= $student_id ?>"
            >

            <div class="row g-4">


                <!-- First Name -->

                <div class="col-md-6">

                    <label class="form-label">
                        First Name <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        name="first_name"
                        class="form-control"
                        value="<?= htmlspecialchars($first_name) ?>"
                        maxlength="50"
                        required
                    >

                </div>


                <!-- Last Name -->

                <div class="col-md-6">

                    <label class="form-label">
                        Last Name <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        name="last_name"
                        class="form-control"
                        value="<?= htmlspecialchars($last_name) ?>"
                        maxlength="50"
                        required
                    >

                </div>


                <!-- Email -->

                <div class="col-md-6">

                    <label class="form-label">
                        Email Address <span class="required">*</span>
                    </label>

                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        value="<?= htmlspecialchars($email) ?>"
                        maxlength="100"
                        required
                    >

                </div>


                <!-- Phone -->

                <div class="col-md-6">

                    <label class="form-label">
                        Phone Number <span class="required">*</span>
                    </label>

                    <input
                        type="tel"
                        name="phone"
                        class="form-control"
                        value="<?= htmlspecialchars($phone) ?>"
                        maxlength="20"
                        required
                    >

                </div>


                <!-- Date of Birth -->

                <div class="col-md-6">

                    <label class="form-label">
                        Date of Birth <span class="required">*</span>
                    </label>

                    <input
                        type="date"
                        name="date_of_birth"
                        class="form-control"
                        value="<?= htmlspecialchars($date_of_birth) ?>"
                        max="<?= date('Y-m-d') ?>"
                        required
                    >

                </div>


                <!-- Department -->

                <div class="col-md-6">

                    <label class="form-label">
                        Department <span class="required">*</span>
                    </label>

                    <select
                        name="department_id"
                        class="form-select"
                        required
                    >

                        <option value="">
                            Select Department
                        </option>

                        <?php while ($dept = $departments->fetch_assoc()): ?>

                            <option
                                value="<?= (int)$dept['department_id'] ?>"
                                <?= (string)$department_id ===
                                    (string)$dept['department_id']
                                    ? 'selected' : '' ?>
                            >

                                <?= htmlspecialchars(
                                    $dept['department_name']
                                ) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

            </div>


            <!-- Buttons -->

            <div class="d-flex justify-content-end
                        gap-3 mt-5">

                <a href="index.php"
                   class="btn btn-light border px-4">

                    Cancel

                </a>

                <button
                    type="submit"
                    class="btn btn-primary px-4"
                >

                    Save Changes

                </button>

            </div>

        </form>

    </div>

</div>

</body>
</html>
