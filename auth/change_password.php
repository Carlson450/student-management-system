<?php

session_start();

require_once "../config/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (
        $currentPassword === "" ||
        $newPassword === "" ||
        $confirmPassword === ""
    ) {
        $error = "Please fill in all fields.";

    } elseif (strlen($newPassword) < 8) {

        $error = "Your new password must have at least 8 characters.";

    } elseif ($newPassword !== $confirmPassword) {

        $error = "The new passwords do not match.";

    } else {

        // Get current password
        $stmt = $conn->prepare(
            "SELECT password FROM users WHERE user_id = ?"
        );

        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($currentPassword, $user['password'])) {

            $error = "Your current password is incorrect.";

        } else {

            // Hash the new password
            $hashedPassword = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            // Update database
            $stmt = $conn->prepare(
                "UPDATE users SET password = ? WHERE user_id = ?"
            );

            $stmt->bind_param(
                "si",
                $hashedPassword,
                $_SESSION['user_id']
            );

            $stmt->execute();
            $stmt->close();

            $message = "Your password has been changed successfully!";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Change Password</title>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f5f9;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin: 0;
    padding: 20px;
}

.container {
    background: white;
    width: 100%;
    max-width: 430px;
    padding: 35px;
    border-radius: 10px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.08);
}

h2 {
    color: #17243a;
    text-align: center;
    margin-bottom: 25px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    font-size: 14px;
}

input {
    width: 100%;
    padding: 13px;
    margin-bottom: 20px;
    border: 1px solid #dce2eb;
    border-radius: 5px;
    font-size: 14px;
}

button {
    width: 100%;
    padding: 14px;
    background: #315b9c;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 15px;
}

button:hover {
    background: #244879;
}

.message {
    background: #e5f7ed;
    color: #218c52;
    padding: 12px;
    margin-bottom: 18px;
}

.error {
    background: #fff0f0;
    color: #c0392b;
    padding: 12px;
    margin-bottom: 18px;
}

.back {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #315b9c;
    text-decoration: none;
}

</style>


<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

<div class="container">

    <h2>Change Password</h2>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Current Password</label>

        <input
            type="password"
            name="current_password"
            required
        >

        <label>New Password</label>

        <input
            type="password"
            name="new_password"
            required
            minlength="8"
        >

        <label>Confirm New Password</label>

        <input
            type="password"
            name="confirm_password"
            required
            minlength="8"
        >

        <button type="submit">
            Update Password
        </button>

    </form>

    <a href="javascript:history.back()" class="back">
        Go Back
    </a>

</div>

</body>
</html>