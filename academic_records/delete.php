
<?php
require_once "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$id = $_POST['record_id'] ?? '';

if (!ctype_digit((string)$id) || (int)$id < 1) {
    header("Location: index.php?error=invalid");
    exit;
}

$id = (int)$id;

$stmt = mysqli_prepare(
    $conn,
    "DELETE FROM academic_records WHERE record_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        header("Location: index.php?deleted=1");
    } else {
        header("Location: index.php?error=notfound");
    }

    exit;

} else {
    header("Location: index.php?error=deletefailed");
    exit;
}
