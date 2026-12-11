<?php
session_start();

require_once "../config/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// STUDENT ACCESS CONTROL
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'student' ||
    empty($_SESSION['student_id'])
) {
    header("Location: ../auth/login.php");
    exit;
}

$student_id = (int) $_SESSION['student_id'];

$message = "";
$messageType = "";

// CSRF TOKEN
if (empty($_SESSION['profile_token'])) {
    $_SESSION['profile_token'] = bin2hex(random_bytes(32));
}

// FETCH STUDENT INFORMATION
$stmt = $conn->prepare("
    SELECT student_id, first_name, last_name,
           email, phone, date_of_birth, department_id
    FROM students
    WHERE student_id = ?
");

$stmt->bind_param("i", $student_id);
$stmt->execute();

$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

// PROCESS PROFILE UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['profile_token'] ?? '';

    if (!hash_equals($_SESSION['profile_token'], $token)) {

        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";

    } else {

        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $message = "Please enter a valid email address.";
            $messageType = "error";

        } elseif (strlen($email) > 255 || strlen($phone) > 30) {

            $message = "The email or phone number is too long.";
            $messageType = "error";

        } else {

            // CHECK WHETHER ANOTHER STUDENT USES THIS EMAIL
            $check = $conn->prepare("
                SELECT student_id
                FROM students
                WHERE email = ? AND student_id != ?
                LIMIT 1
            ");

            $check->bind_param("si", $email, $student_id);
            $check->execute();

            $duplicate = $check->get_result()->num_rows > 0;
            $check->close();

            if ($duplicate) {

                $message = "This email address is already being used.";
                $messageType = "error";

            } else {

                $update = $conn->prepare("
                    UPDATE students
                    SET email = ?, phone = ?
                    WHERE student_id = ?
                ");

                $update->bind_param("ssi", $email, $phone, $student_id);
                $update->execute();
                $update->close();

                // REFRESH STUDENT INFORMATION
                $stmt = $conn->prepare("
                    SELECT student_id, first_name, last_name,
                           email, phone, date_of_birth, department_id
                    FROM students
                    WHERE student_id = ?
                ");

                $stmt->bind_param("i", $student_id);
                $stmt->execute();

                $student = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                $_SESSION['profile_token'] = bin2hex(random_bytes(32));

                $message = "Your profile has been updated successfully!";
                $messageType = "success";
            }
        }
    }
}

$studentName = $student['first_name'] . " " . $student['last_name'];

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Student Profile</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6fa;
    color: #263449;
}

.sidebar {
    width: 250px;
    height: 100vh;
    background: #17243a;
    position: fixed;
    left: 0;
    top: 0;
    padding: 25px 18px;
    color: white;
}

.sidebar h2 {
    text-align: center;
    margin-bottom: 35px;
    font-size: 23px;
}

.sidebar a {
    display: block;
    color: #d5deeb;
    text-decoration: none;
    padding: 14px;
    margin-bottom: 8px;
    border-radius: 6px;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #315b9c;
    color: white;
}

.main-content {
    margin-left: 250px;
    padding: 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.topbar h1 {
    font-size: 26px;
}

.topbar p {
    color: #8290a3;
    margin-top: 7px;
}

.logout {
    background: #c0392b;
    color: white;
    padding: 11px 18px;
    text-decoration: none;
    border-radius: 5px;
    font-size: 13px;
}

.profile-card {
    background: white;
    padding: 30px;
    border-radius: 10px;
    max-width: 850px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.profile-card h2 {
    margin-bottom: 10px;
}

.description {
    color: #8290a3;
    margin-bottom: 25px;
    line-height: 1.6;
}

.message {
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 6px;
}

.success {
    background: #e5f7ed;
    color: #218c52;
}

.error {
    background: #fdeaea;
    color: #c0392b;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    font-size: 14px;
}

.form-group input {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce2eb;
    border-radius: 6px;
    font-size: 15px;
}

.form-group input:focus {
    outline: none;
    border-color: #315b9c;
}

.form-group input[readonly] {
    background: #f1f3f6;
    cursor: not-allowed;
}

button {
    background: #315b9c;
    color: white;
    border: none;
    padding: 13px 22px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
}

button:hover {
    background: #244779;
}

.note {
    margin-top: 20px;
    color: #8290a3;
    font-size: 13px;
    line-height: 1.6;
}

@media(max-width: 700px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main-content {
        margin-left: 0;
        padding: 18px;
    }

    .topbar {
        align-items: flex-start;
        gap: 15px;
        flex-direction: column;
    }

}

</style>

</head>

<body>

<div class="sidebar">

    <h2>STUDENT PORTAL</h2>

    <a href="dashboard.php">Dashboard</a>

    <a href="profile.php" class="active">My Profile</a>

    <a href="dashboard.php#courses">My Courses</a>

    <a href="dashboard.php#results">My Results</a>

    <a href="../fees/statement.php">Fee Statement</a>

    <a href="../results/transcript.php">My Transcript</a>

    <a href="../logout.php">Logout</a>

</div>

<div class="main-content">

    <div class="topbar">

        <div>
            <h1>My Student Profile</h1>
            <p>Manage your personal information</p>
        </div>

        <a href="../logout.php" class="logout">Logout</a>

    </div>

    <div class="profile-card">

        <h2>Personal Information</h2>

        <p class="description">
            View your student details and update your email address
            and phone number.
        </p>

        <?php if ($message !== ""): ?>

            <div class="message <?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="profile_token"
                value="<?= htmlspecialchars($_SESSION['profile_token']) ?>"
            >

            <div class="form-group">

                <label>Student ID</label>

                <input
                    type="text"
                    value="<?= htmlspecialchars((string)$student['student_id']) ?>"
                    readonly
                >

            </div>

            <div class="form-group">

                <label>Full Name</label>

                <input
                    type="text"
                    value="<?= htmlspecialchars($studentName) ?>"
                    readonly
                >

            </div>

            <div class="form-group">

                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    value="<?= htmlspecialchars($student['email'] ?? '') ?>"
                    maxlength="255"
                    required
                >

            </div>

            <div class="form-group">

                <label>Phone Number</label>

                <input
                    type="text"
                    name="phone"
                    value="<?= htmlspecialchars($student['phone'] ?? '') ?>"
                    maxlength="30"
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

                <label>Department ID</label>

                <input
                    type="text"
                    value="<?= htmlspecialchars((string)($student['department_id'] ?? 'Not assigned')) ?>"
                    readonly
                >

            </div>

            <button type="submit">
                Save Changes
            </button>

        </form>

        <p class="note">
            Note: Your Student ID, full name, date of birth and department
            are protected from changes on this page. Contact the
            administrator if any of these details need correction.
        </p>

    </div>

</div>

</body>
</html>