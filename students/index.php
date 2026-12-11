
<?php
session_start();

require_once __DIR__ . '/../config/db.php';

// Generate deletion security token
if (empty($_SESSION['delete_token'])) {
    $_SESSION['delete_token'] = bin2hex(random_bytes(32));
}

// Search functionality
$search = trim($_GET['search'] ?? '');

// Count students
$countQuery = $conn->query("SELECT COUNT(*) AS total FROM students");
$studentCount = $countQuery->fetch_assoc()['total'];

// Fetch students
if ($search !== '') {

    $sql = "
        SELECT
            s.student_id,
            s.first_name,
            s.last_name,
            s.email,
            s.phone,
            s.date_of_birth,
            s.created_at,
            d.department_name
        FROM students s
        LEFT JOIN departments d
            ON s.department_id = d.department_id
        WHERE
            s.student_id LIKE ?
            OR s.first_name LIKE ?
            OR s.last_name LIKE ?
            OR s.email LIKE ?
            OR s.phone LIKE ?
        ORDER BY s.student_id DESC
    ";

    $stmt = $conn->prepare($sql);

    $searchTerm = "%" . $search . "%";

    $stmt->bind_param(
        "sssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );

    $stmt->execute();
    $students = $stmt->get_result();

} else {

    $sql = "
        SELECT
            s.student_id,
            s.first_name,
            s.last_name,
            s.email,
            s.phone,
            s.date_of_birth,
            s.created_at,
            d.department_name
        FROM students s
        LEFT JOIN departments d
            ON s.department_id = d.department_id
        ORDER BY s.student_id DESC
    ";

    $students = $conn->query($sql);
}

function clean($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Students | Student Management System</title>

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
            max-width: 1500px;
            margin: auto;
            padding: 35px;
        }

        .page-title {
            font-size: 28px;
            font-weight: 700;
        }

        .students-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            border: 1px solid #e9edf3;
            box-shadow: 0 3px 12px rgba(0,0,0,0.03);
        }

        .table th {
            background: #f8fafc;
            color: #475467;
            font-size: 13px;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
            font-size: 14px;
        }

        .search-box {
            max-width: 400px;
        }

        .student-name {
            font-weight: 600;
            color: #263248;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .action-buttons form {
            margin: 0;
        }

        @media(max-width: 768px) {
            .main-content {
                padding: 15px;
            }
        }

    </style>

</head>

<body>

<div class="main-content">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h2 class="page-title">
                Students Management
            </h2>

            <p class="text-muted mb-0">
                Manage, search, view and update student records.
            </p>

        </div>

        <div class="d-flex gap-2">

            <a href="../index.php" class="btn btn-outline-secondary">
                Back to Dashboard
            </a>

            <a href="register.php" class="btn btn-primary">
                + Register Student
            </a>

        </div>

    </div>


    <!-- Success Messages -->

    <?php if (isset($_GET['registered'])): ?>

        <div class="alert alert-success alert-dismissible fade show">
            Student registered successfully!

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php endif; ?>


    <?php if (isset($_GET['updated'])): ?>

        <div class="alert alert-success alert-dismissible fade show">
            Student information updated successfully!

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php endif; ?>


    <?php if (isset($_GET['deleted'])): ?>

        <div class="alert alert-success alert-dismissible fade show">
            Student deleted successfully!

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php endif; ?>


    <?php if (isset($_GET['delete_error'])): ?>

        <div class="alert alert-danger alert-dismissible fade show">

            <?php if ($_GET['delete_error'] === 'related'): ?>

                This student cannot be deleted because other records are linked to them.

            <?php elseif ($_GET['delete_error'] === 'notfound'): ?>

                Student record was not found.

            <?php else: ?>

                Invalid deletion request. Please try again.

            <?php endif; ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>


    <!-- Students Card -->

    <div class="students-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

            <div>

                <h5 class="fw-bold mb-1">
                    All Students
                </h5>

                <p class="text-muted mb-0">

                    Total registered students:

                    <strong><?= (int)$studentCount ?></strong>

                </p>

            </div>


            <!-- Search Form -->

            <form method="GET" action="index.php" class="d-flex gap-2 search-box">

                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Search students..."
                    value="<?= clean($search) ?>"
                >

                <button type="submit" class="btn btn-dark">
                    Search
                </button>

                <?php if ($search !== ''): ?>

                    <a href="index.php" class="btn btn-outline-secondary">
                        Clear
                    </a>

                <?php endif; ?>

            </form>

        </div>


        <!-- Students Table -->

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>

                    <tr>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Email Address</th>
                        <th>Phone Number</th>
                        <th>Date of Birth</th>
                        <th>Department</th>
                        <th>Registration Date</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($students && $students->num_rows > 0): ?>

                    <?php while ($student = $students->fetch_assoc()): ?>

                        <tr>

                            <td>
                                #<?= (int)$student['student_id'] ?>
                            </td>

                            <td class="student-name">
                                <?= clean($student['first_name'] . ' ' . $student['last_name']) ?>
                            </td>

                            <td>
                                <?= clean($student['email']) ?>
                            </td>

                            <td>
                                <?= clean($student['phone']) ?>
                            </td>

                            <td>
                                <?= clean($student['date_of_birth']) ?>
                            </td>

                            <td>
                                <?= clean($student['department_name'] ?? 'Not Assigned') ?>
                            </td>

                            <td>
                                <?= clean($student['created_at']) ?>
                            </td>

                            <td>

                                <div class="action-buttons">

                                    <!-- View Profile -->
                                    <a
                                        href="profile.php?id=<?= (int)$student['student_id'] ?>"
                                        class="btn btn-sm btn-success"
                                    >
                                        View
                                    </a>


                                    <!-- Edit Student -->
                                    <a
                                        href="edit.php?id=<?= (int)$student['student_id'] ?>"
                                        class="btn btn-sm btn-primary"
                                    >
                                        Edit
                                    </a>


                                    <!-- Delete Student -->
                                    <form
                                        method="POST"
                                        action="delete.php"
                                        onsubmit="return confirm('Are you sure you want to delete this student? This action cannot be undone.');"
                                    >

                                        <input
                                            type="hidden"
                                            name="student_id"
                                            value="<?= (int)$student['student_id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="delete_token"
                                            value="<?= clean($_SESSION['delete_token']) ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-danger"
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

                        <td colspan="8" class="text-center text-muted py-4">

                            No students found.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
