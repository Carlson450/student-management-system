<?php
session_start();

require_once "../config/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ======================================
// ADMINISTRATOR ACCESS ONLY
// ======================================

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../auth/login.php");
    exit;
}

$message = "";
$error = "";

// ======================================
// CSRF PROTECTION
// ======================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// ======================================
// HANDLE FORM SUBMISSIONS
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrfToken, $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";

    } else {

        $action = $_POST['action'] ?? '';

        // ==================================
        // CREATE STUDENT OR LECTURER ACCOUNT
        // ==================================

        if ($action === "create") {

            $role = $_POST['role'] ?? '';
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $personId = (int)($_POST['person_id'] ?? 0);

            if (!in_array($role, ['student', 'lecturer'], true)) {

                $error = "Please select a valid account type.";

            } elseif (
                $username === '' ||
                !preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)
            ) {

                $error = "Username must be 3–50 characters and use letters, numbers, dots, underscores or hyphens.";

            } elseif (strlen($password) < 8) {

                $error = "Password must contain at least 8 characters.";

            } elseif ($personId <= 0) {

                $error = "Please select a student or lecturer.";

            } else {

                // Check selected person exists
                if ($role === 'student') {

                    $check = $conn->prepare(
                        "SELECT student_id FROM students WHERE student_id = ?"
                    );

                } else {

                    $check = $conn->prepare(
                        "SELECT lecture_id FROM lectures WHERE lecture_id = ?"
                    );
                }

                $check->bind_param("i", $personId);
                $check->execute();

                $personExists = $check->get_result()->num_rows > 0;
                $check->close();

                if (!$personExists) {

                    $error = "The selected student or lecturer does not exist.";

                } else {

                    // Check username is not already used
                    $check = $conn->prepare(
                        "SELECT user_id FROM users WHERE username = ?"
                    );

                    $check->bind_param("s", $username);
                    $check->execute();

                    $usernameExists = $check->get_result()->num_rows > 0;
                    $check->close();

                    // Check person does not already have an account
                    if ($role === 'student') {

                        $check = $conn->prepare(
                            "SELECT user_id FROM users WHERE student_id = ?"
                        );

                    } else {

                        $check = $conn->prepare(
                            "SELECT user_id FROM users WHERE lecture_id = ?"
                        );
                    }

                    $check->bind_param("i", $personId);
                    $check->execute();

                    $accountExists = $check->get_result()->num_rows > 0;
                    $check->close();

                    if ($usernameExists) {

                        $error = "That username is already in use.";

                    } elseif ($accountExists) {

                        $error = "This person already has a login account.";

                    } else {

                        $hashedPassword = password_hash(
                            $password,
                            PASSWORD_DEFAULT
                        );

                        if ($role === 'student') {

                            $stmt = $conn->prepare("
                                INSERT INTO users
                                (username, password, role, student_id, lecture_id)
                                VALUES (?, ?, 'student', ?, NULL)
                            ");

                        } else {

                            $stmt = $conn->prepare("
                                INSERT INTO users
                                (username, password, role, student_id, lecture_id)
                                VALUES (?, ?, 'lecturer', NULL, ?)
                            ");
                        }

                        $stmt->bind_param(
                            "ssi",
                            $username,
                            $hashedPassword,
                            $personId
                        );

                        $stmt->execute();
                        $stmt->close();

                        $message = "Account created successfully.";
                    }
                }
            }
        }

        // ==================================
        // RESET USER PASSWORD
        // ==================================

        elseif ($action === "reset") {

            $userId = (int)($_POST['user_id'] ?? 0);
            $newPassword = $_POST['new_password'] ?? '';

            if ($userId <= 0) {

                $error = "Invalid user account.";

            } elseif (strlen($newPassword) < 8) {

                $error = "The new password must contain at least 8 characters.";

            } else {

                $check = $conn->prepare(
                    "SELECT user_id FROM users WHERE user_id = ?"
                );

                $check->bind_param("i", $userId);
                $check->execute();

                $userExists = $check->get_result()->num_rows > 0;
                $check->close();

                if (!$userExists) {

                    $error = "User account not found.";

                } else {

                    $hashedPassword = password_hash(
                        $newPassword,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $conn->prepare(
                        "UPDATE users SET password = ? WHERE user_id = ?"
                    );

                    $stmt->bind_param(
                        "si",
                        $hashedPassword,
                        $userId
                    );

                    $stmt->execute();
                    $stmt->close();

                    $message = "Password reset successfully.";
                }
            }
        }

        else {

            $error = "Invalid action.";
        }
    }
}

// ======================================
// FETCH STUDENTS WITHOUT ACCOUNTS
// ======================================

$students = $conn->query("
    SELECT s.student_id, s.first_name, s.last_name
    FROM students s
    LEFT JOIN users u ON s.student_id = u.student_id
    WHERE u.user_id IS NULL
    ORDER BY s.first_name, s.last_name
");

// ======================================
// FETCH LECTURERS WITHOUT ACCOUNTS
// ======================================

$lecturers = $conn->query("
    SELECT l.lecture_id, l.first_name, l.last_name
    FROM lectures l
    LEFT JOIN users u ON l.lecture_id = u.lecture_id
    WHERE u.user_id IS NULL
    ORDER BY l.first_name, l.last_name
");

// ======================================
// FETCH EXISTING ACCOUNTS
// ======================================

$accounts = $conn->query("
    SELECT
        u.user_id,
        u.username,
        u.role,
        u.student_id,
        u.lecture_id,
        CASE
            WHEN u.role = 'student'
            THEN CONCAT(s.first_name, ' ', s.last_name)

            WHEN u.role = 'lecturer'
            THEN CONCAT(l.first_name, ' ', l.last_name)

            ELSE 'Administrator'
        END AS full_name

    FROM users u

    LEFT JOIN students s
        ON u.student_id = s.student_id

    LEFT JOIN lectures l
        ON u.lecture_id = l.lecture_id

    ORDER BY u.user_id DESC
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>User Account Management</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f5f9;
    color: #263449;
}

.container {
    max-width: 1250px;
    margin: 35px auto;
    padding: 20px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    gap: 15px;
}

.header h1 {
    color: #17243a;
    margin-bottom: 8px;
}

.header p {
    color: #8290a3;
}

.back {
    background: #17243a;
    color: white;
    text-decoration: none;
    padding: 12px 18px;
    border-radius: 5px;
}

.panel {
    background: white;
    padding: 28px;
    border-radius: 9px;
    margin-bottom: 28px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.panel h2 {
    margin-bottom: 22px;
    color: #17243a;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 9px;
    font-size: 14px;
    font-weight: bold;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce2eb;
    border-radius: 5px;
    font-size: 14px;
}

button {
    border: none;
    cursor: pointer;
}

.submit {
    margin-top: 22px;
    padding: 13px 22px;
    background: #315b9c;
    color: white;
    border-radius: 5px;
    font-weight: bold;
}

.submit:hover {
    background: #244879;
}

.message {
    padding: 14px;
    background: #e5f7ed;
    color: #218c52;
    margin-bottom: 20px;
    border-radius: 5px;
}

.error {
    padding: 14px;
    background: #fff0f0;
    color: #c0392b;
    margin-bottom: 20px;
    border-radius: 5px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
}

th {
    background: #f7f9fc;
}

.badge {
    padding: 6px 10px;
    border-radius: 15px;
    background: #e5edfa;
    color: #315b9c;
    font-size: 11px;
    font-weight: bold;
}

.reset-form {
    display: flex;
    gap: 7px;
    min-width: 230px;
}

.reset-form input {
    width: 140px;
    padding: 9px;
    border: 1px solid #dce2eb;
    border-radius: 4px;
}

.reset-form button {
    padding: 9px 12px;
    background: #315b9c;
    color: white;
    border-radius: 4px;
}

.table-wrapper {
    overflow-x: auto;
}

@media(max-width: 750px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .header {
        align-items: flex-start;
        flex-direction: column;
    }

}

</style>


<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

<div class="container">

    <div class="header">

        <div>
            <h1>User Account Management</h1>
            <p>Create accounts and manage student and lecturer passwords.</p>
        </div>

        <a href="../index.php" class="back">
            Back to Dashboard
        </a>

    </div>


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


    <!-- CREATE ACCOUNT -->

    <div class="panel">

        <h2>Create Student or Lecturer Account</h2>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($csrfToken) ?>">

            <input type="hidden" name="action" value="create">

            <div class="form-grid">

                <div class="form-group">

                    <label>Account Type</label>

                    <select name="role" id="role" required
                            onchange="updatePeople()">

                        <option value="">Select account type</option>

                        <option value="student">Student</option>

                        <option value="lecturer">Lecturer</option>

                    </select>

                </div>


                <div class="form-group">

                    <label>Select Student or Lecturer</label>

                    <select name="person_id" id="person_id" required>

                        <option value="">Select account type first</option>

                    </select>

                </div>


                <div class="form-group">

                    <label>Username</label>

                    <input type="text" name="username"
                           minlength="3" maxlength="50"
                           pattern="[A-Za-z0-9_.-]+"
                           placeholder="Enter username" required>

                </div>


                <div class="form-group">

                    <label>Initial Password</label>

                    <input type="password" name="password"
                           minlength="8"
                           placeholder="Enter password" required>

                </div>

            </div>

            <button type="submit" class="submit">
                Create Account
            </button>

        </form>

    </div>


    <!-- EXISTING ACCOUNTS -->

    <div class="panel">

        <h2>Existing User Accounts</h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>User ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Reset Password</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($accounts->num_rows > 0): ?>

                    <?php while ($account = $accounts->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= (int)$account['user_id'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($account['full_name'] ?? 'Not linked') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($account['username']) ?>
                            </td>

                            <td>
                                <span class="badge">
                                    <?= htmlspecialchars(ucfirst($account['role'])) ?>
                                </span>
                            </td>

                            <td>

                                <?php if ($account['role'] !== 'admin'): ?>

                                    <form method="POST" class="reset-form"
                                          onsubmit="return confirm('Are you sure you want to reset this password?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= htmlspecialchars($csrfToken) ?>">

                                        <input type="hidden" name="action"
                                               value="reset">

                                        <input type="hidden" name="user_id"
                                               value="<?= (int)$account['user_id'] ?>">

                                        <input type="password"
                                               name="new_password"
                                               placeholder="New password"
                                               minlength="8"
                                               required>

                                        <button type="submit">
                                            Reset
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span>Protected account</span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">No accounts found.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<script>

// Student and lecturer options from PHP

const students = <?= json_encode(
    $students->fetch_all(MYSQLI_ASSOC)
) ?>;

const lecturers = <?= json_encode(
    $lecturers->fetch_all(MYSQLI_ASSOC)
) ?>;


function updatePeople() {

    const role = document.getElementById("role").value;

    const personSelect = document.getElementById("person_id");

    personSelect.innerHTML = "";

    const placeholder = document.createElement("option");

    placeholder.value = "";
    placeholder.textContent = "Select a person";

    personSelect.appendChild(placeholder);

    let people = [];

    if (role === "student") {

        people = students;

    } else if (role === "lecturer") {

        people = lecturers;

    }

    people.forEach(function(person) {

        const option = document.createElement("option");

        const id = role === "student"
            ? person.student_id
            : person.lecture_id;

        option.value = id;

        option.textContent =
            id + " - " + person.first_name + " " + person.last_name;

        personSelect.appendChild(option);

    });

}

</script>

</body>
</html>