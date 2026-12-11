<?php
session_start();

require_once __DIR__ . '/../config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ======================================
// STUDENT ACCESS CONTROL
// ======================================

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'student' ||
    empty($_SESSION['student_id'])
) {
    header("Location: ../auth/login.php");
    exit;
}

// Get the logged-in student's ID from the session
$student_id = (int) $_SESSION['student_id'];

$error = "";
$success = "";

// ======================================
// CREATE CSRF TOKEN
// ======================================

if (empty($_SESSION['profile_token'])) {
    $_SESSION['profile_token'] = bin2hex(random_bytes(32));
}

// ======================================
// UPDATE PROFILE
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['profile_token']) ||
        !hash_equals($_SESSION['profile_token'], $_POST['profile_token'])
    ) {
        $error = "Invalid request. Please refresh the page and try again.";

    } else {

        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";

        } else {

            // Check whether another student uses this email
            $check = $conn->prepare("
                SELECT student_id
                FROM students
                WHERE email = ? AND student_id != ?
            ");

            $check->bind_param("si", $email, $student_id);
            $check->execute();

            $duplicate = $check->get_result();

            if ($duplicate->num_rows > 0) {
                $error = "This email address is already being used.";

            } else {

                // Update only the logged-in student's profile
                $update = $conn->prepare("
                    UPDATE students
                    SET email = ?, phone = ?
                    WHERE student_id = ?
                ");

                $update->bind_param("ssi", $email, $phone, $student_id);
                $update->execute();

                $success = "Your profile has been updated successfully.";
            }
        }
    }
}

// ======================================
// FETCH STUDENT PROFILE
// ======================================

$stmt = $conn->prepare("
    SELECT
        s.student_id,
        s.first_name,
        s.last_name,
        s.email,
        s.phone,
        s.date_of_birth,
        d.department_name
    FROM students s
    LEFT JOIN departments d
        ON s.department_id = d.department_id
    WHERE s.student_id = ?
");

$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Student profile not found. Please contact the administrator.");
}

$student = $result->fetch_assoc();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile - Student Portal</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f0f4f8;
            color: #333;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            background: #17243a;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 15px;
        }

        .sidebar h2 {
            color: white;
            text-align: center;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: #ddd;
            text-decoration: none;
            padding: 14px;
            margin-bottom: 8px;
            border-radius: 6px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #315b9c;
            color: white;
        }

        .main {
            margin-left: 250px;
            padding: 35px;
        }

        .header {
            background: #315b9c;
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .header h1 {
            margin-bottom: 8px;
        }

        .profile-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 750px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        .profile-card h2 {
            margin-bottom: 25px;
            color: #17243a;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        input[readonly] {
            background: #eee;
            cursor: not-allowed;
        }

        button {
            background: #315b9c;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
        }

        button:hover {
            background: #17243a;
        }

        .message {
            padding: 13px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .success {
            background: #d4edda;
            color: #155724;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
        }

        @media(max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 20px;
            }
        }
    </style>

<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

<div class="sidebar">

    <h2>Student Portal</h2>

    <a href="dashboard.php">Dashboard</a>

    <a href="profile.php" class="active">My Profile</a>

    <a href="dashboard.php#results">My Results</a>

    <a href="../fees/statement.php">Fee Statement</a>

    <a href="../results/transcript.php">Transcript</a>

    <a href="../auth/change_password.php">Change Password</a>

    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <div class="header">
        <h1>My Profile</h1>
        <p>View and update your personal information.</p>
    </div>

    <div class="profile-card">

        <h2>Personal Information</h2>

        <?php if ($success): ?>
            <div class="message success">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <input
                type="hidden"
                name="profile_token"
                value="<?= htmlspecialchars($_SESSION['profile_token']) ?>"
            >

            <div class="form-group">
                <label>Student ID</label>

                <input
                    type="text"
                    value="<?= htmlspecialchars($student['student_id']) ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label>First Name</label>

                <input
                    type="text"
                    value="<?= htmlspecialchars($student['first_name']) ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label>Last Name</label>

                <input
                    type="text"
                    value="<?= htmlspecialchars($student['last_name']) ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label>Department</label>

                <input
                    type="text"
                    value="<?= htmlspecialchars($student['department_name'] ?? 'Not assigned') ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label>Date of Birth</label>

                <input
                    type="text"
                    value="<?= htmlspecialchars($student['date_of_birth'] ?? 'Not provided') ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    value="<?= htmlspecialchars($student['email'] ?? '') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Phone Number</label>

                <input
                    type="text"
                    name="phone"
                    value="<?= htmlspecialchars($student['phone'] ?? '') ?>"
                >
            </div>

            <button type="submit">Update Profile</button>

        </form>

    </div>

</div>

</body>
</html>