<?php
session_start();

require_once __DIR__ . '/../config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ==========================================
// ACCESS CONTROL
// ==========================================

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: ../auth/login.php");
    exit;
}

$role = $_SESSION['role'];

// Only administrators and students can view transcripts.
if ($role !== 'admin' && $role !== 'student') {
    http_response_code(403);
    die("Access denied. You are not authorized to view transcripts.");
}

// ==========================================
// DETERMINE STUDENT ID
// ==========================================

if ($role === 'student') {

    // Students can ONLY view their own transcripts.

    if (empty($_SESSION['student_id'])) {
        http_response_code(403);
        die("Your student account is not properly linked. Contact the administrator.");
    }

    $student_id = (int) $_SESSION['student_id'];

} else {

    // Administrators can view any student's transcript.

    if (
        !isset($_GET['id']) ||
        !ctype_digit((string) $_GET['id']) ||
        (int) $_GET['id'] < 1
    ) {
        die("Please provide a valid student ID.");
    }

    $student_id = (int) $_GET['id'];
}

// ==========================================
// GET STUDENT INFORMATION
// ==========================================

$student_sql = "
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
";

$student_stmt = mysqli_prepare($conn, $student_sql);

mysqli_stmt_bind_param($student_stmt, "i", $student_id);

mysqli_stmt_execute($student_stmt);

$student_result = mysqli_stmt_get_result($student_stmt);

$student = mysqli_fetch_assoc($student_result);

mysqli_stmt_close($student_stmt);

if (!$student) {
    die("Student not found.");
}

// ==========================================
// GET ACADEMIC RECORDS
// ==========================================

$records_sql = "
    SELECT
        c.course_code,
        c.course_name,
        ar.academic_year,
        ar.semester,
        ar.marks,
        ar.grade,
        ar.remarks
    FROM academic_records ar
    INNER JOIN courses c
        ON ar.course_id = c.course_id
    WHERE ar.student_id = ?
    ORDER BY
        ar.academic_year ASC,
        ar.semester ASC,
        c.course_code ASC
";

$records_stmt = mysqli_prepare($conn, $records_sql);

mysqli_stmt_bind_param($records_stmt, "i", $student_id);

mysqli_stmt_execute($records_stmt);

$records_result = mysqli_stmt_get_result($records_stmt);

$records = [];

$total_marks = 0;
$total_courses = 0;

while ($row = mysqli_fetch_assoc($records_result)) {

    $records[] = $row;

    $total_marks += (float) $row['marks'];

    $total_courses++;
}

mysqli_stmt_close($records_stmt);

// ==========================================
// CALCULATE AVERAGE
// ==========================================

$average = $total_courses > 0
    ? $total_marks / $total_courses
    : 0;

// ==========================================
// DETERMINE OVERALL GRADE
// ==========================================

if ($total_courses === 0) {

    $overall_grade = "N/A";
    $classification = "No academic records available";

} elseif ($average >= 70) {

    $overall_grade = "A";
    $classification = "Excellent";

} elseif ($average >= 60) {

    $overall_grade = "B";
    $classification = "Very Good";

} elseif ($average >= 50) {

    $overall_grade = "C";
    $classification = "Good";

} elseif ($average >= 40) {

    $overall_grade = "D";
    $classification = "Pass";

} else {

    $overall_grade = "F";
    $classification = "Fail";
}

// ==========================================
// SAFE OUTPUT FUNCTION
// ==========================================

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// ==========================================
// BACK BUTTON DESTINATION
// ==========================================

if ($role === 'student') {

    $backLink = '../student/results.php';

} else {

    $backLink = '../index.php';

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Academic Transcript - <?= e($student['first_name'] . ' ' . $student['last_name']) ?>
    </title>

    <style>

        /* =====================================
           GENERAL PAGE DESIGN
        ===================================== */

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6fb;
            margin: 0;
            padding: 25px;
            color: #263449;
        }

        /* =====================================
           ACTION BUTTONS
        ===================================== */

        .actions {
            max-width: 1000px;
            margin: 0 auto 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .actions a,
        .actions button {
            padding: 11px 20px;
            background: #355f99;
            color: white;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }

        .actions a {
            background: #64748b;
        }

        .actions a:hover {
            background: #475569;
        }

        .actions button:hover {
            background: #274a7b;
        }

        /* =====================================
           TRANSCRIPT CONTAINER
        ===================================== */

        .transcript {
            background: white;
            max-width: 1000px;
            margin: auto;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        /* =====================================
           SYSTEM HEADER
        ===================================== */

        .system-header {
            text-align: center;
            background: #355f99;
            color: white;
            padding: 25px;
            border-radius: 9px;
            margin-bottom: 30px;
        }

        .system-header h1 {
            margin: 5px 0;
            font-size: 27px;
            letter-spacing: 1px;
        }

        .system-header p {
            margin: 7px 0;
            font-size: 14px;
        }

        /* =====================================
           DOCUMENT TITLE
        ===================================== */

        .document-title {
            text-align: center;
            margin: 25px 0;
        }

        .document-title h2 {
            color: #355f99;
            letter-spacing: 1px;
            font-size: 23px;
        }

        .document-title p {
            color: #8290a0;
        }

        /* =====================================
           SECTION HEADINGS
        ===================================== */

        .section-title {
            background: #355f99;
            color: white;
            padding: 12px 15px;
            margin-top: 25px;
            font-size: 15px;
            font-weight: bold;
            border-radius: 5px;
        }

        /* =====================================
           STUDENT INFORMATION
        ===================================== */

        .student-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            padding: 20px;
            background: #f4f6fb;
            border-radius: 7px;
            margin-top: 12px;
        }

        .detail {
            font-size: 14px;
            line-height: 1.6;
        }

        .detail strong {
            display: inline-block;
            min-width: 135px;
            color: #355f99;
        }

        /* =====================================
           ACADEMIC RESULTS TABLE
        ===================================== */

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 13px;
            min-width: 700px;
        }

        th,
        td {
            border: 1px solid #e0e5ed;
            padding: 12px 10px;
            text-align: left;
        }

        th {
            background: #f4f6fb;
            color: #355f99;
            font-weight: bold;
        }

        tbody tr:nth-child(even) {
            background: #f9fafc;
        }

        tbody tr:hover {
            background: #eef3fa;
        }

        /* =====================================
           ACADEMIC SUMMARY
        ===================================== */

        .summary {
            margin-top: 15px;
            background: #f4f6fb;
            border-radius: 7px;
            padding: 20px;
        }

        .summary p {
            margin: 12px 0;
            font-size: 15px;
        }

        .summary strong {
            color: #355f99;
            display: inline-block;
            min-width: 200px;
        }

        /* =====================================
           NO RECORDS
        ===================================== */

        .no-records {
            text-align: center;
            padding: 25px;
            color: #8290a0;
            background: #f9fafc;
            margin-top: 12px;
            border-radius: 7px;
        }

        /* =====================================
           SIGNATURES
        ===================================== */

        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            margin-top: 80px;
        }

        .signature {
            text-align: center;
            padding-top: 12px;
            border-top: 1px solid #263449;
            font-size: 13px;
        }

        /* =====================================
           FOOTER
        ===================================== */

        .footer {
            text-align: center;
            border-top: 1px solid #e0e5ed;
            margin-top: 50px;
            padding-top: 20px;
            font-size: 12px;
            color: #8290a0;
        }

        /* =====================================
           MOBILE RESPONSIVENESS
        ===================================== */

        @media (max-width: 650px) {

            body {
                padding: 8px;
            }

            .transcript {
                padding: 15px;
            }

            .student-details {
                grid-template-columns: 1fr;
            }

            .system-header h1 {
                font-size: 21px;
            }

            .document-title h2 {
                font-size: 18px;
            }

            .signatures {
                gap: 25px;
            }

            .actions {
                flex-wrap: wrap;
            }

        }

        /* =====================================
           PRINT DESIGN
        ===================================== */

        @media print {

            body {
                background: white !important;
                padding: 0;
            }

            .transcript {
                border: none;
                padding: 10px;
                max-width: 100%;
                box-shadow: none;
            }

            .actions {
                display: none !important;
            }

            .system-header {
                background: #355f99 !important;
                color: white !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .section-title {
                background: #355f99 !important;
                color: white !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            th {
                background: #f4f6fb !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            @page {
                size: A4;
                margin: 15mm;
            }

        }

    </style>


<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>

<body>

    <!-- =====================================
         ACTION BUTTONS
    ====================================== -->

    <div class="actions">

        <a href="<?= e($backLink) ?>">
            Back
        </a>

        <button onclick="window.print()">
            Print / Save PDF
        </button>

    </div>


    <!-- =====================================
         TRANSCRIPT DOCUMENT
    ====================================== -->

    <div class="transcript">


        <!-- SYSTEM HEADER -->

        <div class="system-header">

            <h1>STUDENT MANAGEMENT SYSTEM</h1>

            <p>ACADEMIC RECORDS MANAGEMENT</p>

            <p>Student Academic Performance Record</p>

        </div>


        <!-- DOCUMENT TITLE -->

        <div class="document-title">

            <h2>OFFICIAL ACADEMIC TRANSCRIPT</h2>

            <p>Student Academic Record</p>

        </div>


        <!-- STUDENT INFORMATION -->

        <div class="section-title">

            STUDENT INFORMATION

        </div>

        <div class="student-details">

            <div class="detail">

                <strong>Student ID:</strong>

                <?= e($student['student_id']) ?>

            </div>

            <div class="detail">

                <strong>Full Name:</strong>

                <?= e($student['first_name'] . ' ' . $student['last_name']) ?>

            </div>

            <div class="detail">

                <strong>Email Address:</strong>

                <?= e($student['email']) ?>

            </div>

            <div class="detail">

                <strong>Phone Number:</strong>

                <?= e($student['phone']) ?>

            </div>

            <div class="detail">

                <strong>Date of Birth:</strong>

                <?= e($student['date_of_birth']) ?>

            </div>

            <div class="detail">

                <strong>Department:</strong>

                <?= e($student['department_name'] ?? 'Not Assigned') ?>

            </div>

        </div>


        <!-- ACADEMIC PERFORMANCE -->

        <div class="section-title">

            ACADEMIC PERFORMANCE

        </div>


        <?php if ($total_courses > 0): ?>

            <div class="table-container">

                <table>

                    <thead>

                        <tr>

                            <th>No.</th>

                            <th>Academic Year</th>

                            <th>Semester</th>

                            <th>Course Code</th>

                            <th>Course Name</th>

                            <th>Marks</th>

                            <th>Grade</th>

                            <th>Remarks</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($records as $index => $record): ?>

                            <tr>

                                <td>
                                    <?= $index + 1 ?>
                                </td>

                                <td>
                                    <?= e($record['academic_year']) ?>
                                </td>

                                <td>
                                    <?= e($record['semester']) ?>
                                </td>

                                <td>
                                    <?= e($record['course_code']) ?>
                                </td>

                                <td>
                                    <?= e($record['course_name']) ?>
                                </td>

                                <td>
                                    <?= number_format((float)$record['marks'], 2) ?>
                                </td>

                                <td>
                                    <?= e($record['grade']) ?>
                                </td>

                                <td>
                                    <?= e($record['remarks']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="no-records">

                No academic records are available for this student.

            </div>

        <?php endif; ?>


        <!-- ACADEMIC SUMMARY -->

        <div class="section-title">

            ACADEMIC SUMMARY

        </div>

        <div class="summary">

            <p>

                <strong>Total Courses:</strong>

                <?= $total_courses ?>

            </p>

            <p>

                <strong>Average Marks:</strong>

                <?= $total_courses > 0
                    ? number_format($average, 2) . '%'
                    : 'N/A' ?>

            </p>

            <p>

                <strong>Overall Grade:</strong>

                <?= e($overall_grade) ?>

            </p>

            <p>

                <strong>Overall Classification:</strong>

                <?= e($classification) ?>

            </p>

        </div>


        <!-- SIGNATURES -->

        <div class="signatures">

            <div class="signature">

                Signature of Registrar

            </div>

            <div class="signature">

                Authorized Officer

            </div>

        </div>


        <!-- FOOTER -->

        <div class="footer">

            <p><strong>STUDENT MANAGEMENT SYSTEM</strong></p>

            <p>Generated by the Student Management System.</p>

            <p>
                This transcript requires institutional verification and authorization.
            </p>

            <p>
                Generated on: <?= date('d M Y') ?>
            </p>

        </div>

    </div>

</body>

</html>