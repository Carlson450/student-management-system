
<?php
require_once __DIR__ . '/../config/db.php';

$errors = [];
$success = '';

$first_name = '';
$last_name = '';
$email = '';
$phone = '';
$date_of_birth = '';
$department_id = '';

// Fetch departments for dropdown
$departments = $conn->query("
    SELECT department_id, department_name
    FROM departments
    ORDER BY department_name ASC
");

// Process registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $date_of_birth = trim($_POST['date_of_birth'] ?? '');
    $department_id = trim($_POST['department_id'] ?? '');

    // Validate first name
    if ($first_name === '') {
        $errors[] = "First name is required.";
    }

    // Validate last name
    if ($last_name === '') {
        $errors[] = "Last name is required.";
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Validate phone
    if ($phone === '') {
        $errors[] = "Phone number is required.";
    }

    // Validate date of birth
    $date = DateTime::createFromFormat('Y-m-d', $date_of_birth);

    if (!$date || $date->format('Y-m-d') !== $date_of_birth) {
        $errors[] = "Please enter a valid date of birth.";
    } elseif ($date_of_birth > date('Y-m-d')) {
        $errors[] = "Date of birth cannot be in the future.";
    }

    // Validate department
    if ($department_id === '' || !ctype_digit($department_id)) {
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

        $checkEmail = $conn->prepare("
            SELECT student_id
            FROM students
            WHERE email = ?
        ");

        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();

        if ($checkEmail->get_result()->num_rows > 0) {
            $errors[] = "This email address is already registered.";
        }

        $checkEmail->close();
    }

    // Insert student
    if (empty($errors)) {

        $stmt = $conn->prepare("
            INSERT INTO students
            (
                first_name,
                last_name,
                email,
                phone,
                date_of_birth,
                department_id
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "sssssi",
            $first_name,
            $last_name,
            $email,
            $phone,
            $date_of_birth,
            $department_id
        );

        if ($stmt->execute()) {

            $stmt->close();

            header("Location: index.php?registered=1");
            exit;

        } else {
            $errors[] = "Registration failed. Please try again.";
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Register Student | Student Management System</title>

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
            padding: 35px;
            max-width: 1100px;
            margin: auto;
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

        .form-control:focus,
        .form-select:focus {
            border-color: #3157d5;
            box-shadow: 0 0 0 3px rgba(49,87,213,0.1);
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

    <!-- Header -->

    <div class="d-flex justify-content-between
                align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h2 class="page-title">
                Register New Student
            </h2>

            <p class="text-muted">
                Enter student information to create a new record.
            </p>

        </div>

        <a href="index.php"
           class="btn btn-outline-secondary">

            Back to Students

        </a>

    </div>


    <!-- Registration Form -->

    <div class="form-card">

        <h5 class="fw-bold mb-1">
            Student Information
        </h5>

        <p class="text-muted mb-4">
            Fields marked with * are required.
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


        <form method="POST" action="register.php">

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
                        placeholder="Enter first name"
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
                        placeholder="Enter last name"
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
                        placeholder="example@email.com"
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
                        placeholder="Enter phone number"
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
                                value="<?= $dept['department_id'] ?>"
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

                    Register Student

                </button>

            </div>

        </form>

    </div>

</div>

</body>
</html>
