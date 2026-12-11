<?php

session_start();

require_once "../config/db.php";

$error = "";

// Redirect users who are already logged in
if (isset($_SESSION['user_id'])) {

    if ($_SESSION['role'] === 'admin') {
        header("Location: ../index.php");
        exit;
    }

    if ($_SESSION['role'] === 'lecturer') {
        header("Location: ../lectures/dashboard.php");
        exit;
    }

    if ($_SESSION['role'] === 'student') {
        header("Location: ../student/dashboard.php");
        exit;
    }
}

// Process login
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === "" || $password === "") {

        $error = "Please enter your username and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, username, password, role,
                    student_id, lecture_id
             FROM users
             WHERE username = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $username);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password'])) {

                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['student_id'] = $user['student_id'];
                $_SESSION['lecture_id'] = $user['lecture_id'];

                // Redirect according to user role

                if ($user['role'] === 'admin') {

                    header("Location: ../index.php");
                    exit;

                } elseif ($user['role'] === 'lecturer') {

                    header("Location: ../lectures/dashboard.php");
                    exit;

                } elseif ($user['role'] === 'student') {

                    header("Location: ../student/dashboard.php");
                    exit;

                } else {

                    session_destroy();
                    $error = "Invalid account role.";

                }

            } else {

                $error = "Incorrect username or password.";

            }

        } else {

            $error = "Incorrect username or password.";

        }

        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>System Login</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f3f5f9;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.login-container {
    width: 100%;
    max-width: 420px;
    background: #ffffff;
    padding: 40px;
    border-radius: 10px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.07);
}

.login-header {
    text-align: center;
    margin-bottom: 30px;
}

.logo {
    width: 58px;
    height: 58px;
    background: #17243a;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    font-size: 21px;
    font-weight: bold;
    margin: 0 auto 18px;
}

.login-header h1 {
    color: #17243a;
    font-size: 23px;
    margin-bottom: 9px;
}

.login-header p {
    color: #8290a3;
    font-size: 14px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    color: #263449;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 9px;
}

.form-group input {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce2eb;
    border-radius: 5px;
    font-size: 14px;
    outline: none;
}

.form-group input:focus {
    border-color: #315b9c;
}

.password-wrapper {
    position: relative;
}

.password-wrapper input {
    padding-right: 65px;
}

.toggle-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: none;
    color: #315b9c;
    cursor: pointer;
    font-size: 12px;
}

.login-button {
    width: 100%;
    padding: 14px;
    background: #315b9c;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
}

.login-button:hover {
    background: #244879;
}

.error-message {
    background: #fff0f0;
    color: #c0392b;
    padding: 12px;
    border-radius: 5px;
    font-size: 13px;
    margin-bottom: 20px;
}

.login-footer {
    text-align: center;
    margin-top: 25px;
    color: #929cab;
    font-size: 12px;
}

</style>


<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

<div class="login-container">

    <div class="login-header">

        <div class="logo">SMS</div>

        <h1>Welcome Back</h1>

        <p>Sign in to access your account</p>

    </div>

    <?php if ($error !== ""): ?>

        <div class="error-message">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <form method="POST" action="">

        <div class="form-group">

            <label>Username</label>

            <input
                type="text"
                name="username"
                placeholder="Enter your username"
                required
                autocomplete="username"
            >

        </div>

        <div class="form-group">

            <label>Password</label>

            <div class="password-wrapper">

                <input
                    type="password"
                    name="password"
                    id="password"
                    placeholder="Enter your password"
                    required
                    autocomplete="current-password"
                >

                <button
                    type="button"
                    class="toggle-password"
                    onclick="togglePassword()"
                >
                    Show
                </button>

            </div>

        </div>

        <button type="submit" class="login-button">
            Sign In
        </button>

    </form>

    <div class="login-footer">
        Student Management System
    </div>

</div>

<script>

function togglePassword() {

    const password = document.getElementById("password");

    const button = document.querySelector(".toggle-password");

    if (password.type === "password") {

        password.type = "text";
        button.textContent = "Hide";

    } else {

        password.type = "password";
        button.textContent = "Show";

    }

}

</script>

</body>
</html>