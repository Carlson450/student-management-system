
<?php
session_start();

require_once __DIR__ . '/../config/db.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Verify security token
$token = $_POST['delete_token'] ?? '';

if (
    !isset($_SESSION['delete_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['delete_token'], $token)
) {
    header("Location: index.php?delete_error=invalid");
    exit;
}

// Validate student ID
$student_id = $_POST['student_id'] ?? '';

if (
    !is_string($student_id) ||
    !ctype_digit($student_id) ||
    (int)$student_id < 1
) {
    header("Location: index.php?delete_error=invalid");
    exit;
}

$student_id = (int)$student_id;

// Delete student using a prepared statement
try {
    $stmt = $conn->prepare(
        "DELETE FROM students WHERE student_id = ?"
    );

    $stmt->bind_param("i", $student_id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $stmt->close();
        header("Location: index.php?deleted=1");
        exit;
    }

    $stmt->close();
    header("Location: index.php?delete_error=notfound");
    exit;

} catch (mysqli_sql_exception $e) {
    // Related records may prevent deletion through foreign keys
    header("Location: index.php?delete_error=related");
    exit;
}
