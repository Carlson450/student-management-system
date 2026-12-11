<?php

// ==========================================
// ADMINISTRATOR AUTHENTICATION
// ==========================================

session_start();

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: auth/login.php");
    exit;
}

// ==========================================
// DATABASE CONNECTION
// ==========================================

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once "config/db.php";

$conn->set_charset("utf8mb4");

// ==========================================
// HELPER FUNCTIONS
// ==========================================

function fetchValue($conn, $sql) {
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);

    return $row['total'] ?? 0;
}

function e($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

function money($amount) {
    return "KSh " . number_format((float)$amount, 2);
}

// ==========================================
// DASHBOARD STATISTICS
// ==========================================

$studentCount = fetchValue(
    $conn,
    "SELECT COUNT(*) AS total FROM students"
);

$departmentCount = fetchValue(
    $conn,
    "SELECT COUNT(*) AS total FROM departments"
);

$courseCount = fetchValue(
    $conn,
    "SELECT COUNT(*) AS total FROM courses"
);

$lectureCount = fetchValue(
    $conn,
    "SELECT COUNT(*) AS total FROM lectures"
);

$enrolmentCount = fetchValue(
    $conn,
    "SELECT COUNT(*) AS total FROM enrolments"
);

// ==========================================
// RECENT ACTIVITIES
// ==========================================

$activities = mysqli_query($conn, "

    SELECT
        'Student Registration' AS activity_type,
        CONCAT(first_name, ' ', last_name) AS activity_title,
        'New student registered' AS activity_detail,
        created_at AS activity_date
    FROM students

    UNION ALL

    SELECT
        'Course Enrolment',
        CONCAT(s.first_name, ' ', s.last_name),
        CONCAT('Enrolled in ', c.course_name),
        e.enrolment_date
    FROM enrolments e
    LEFT JOIN students s
        ON e.student_id = s.student_id
    LEFT JOIN courses c
        ON e.course_id = c.course_id

    UNION ALL

    SELECT
        'Fee Payment',
        CONCAT(s.first_name, ' ', s.last_name),
        CONCAT('Payment received: KSh ', FORMAT(fp.amount, 2)),
        fp.payment_date
    FROM fee_payments fp
    LEFT JOIN students s
        ON fp.student_id = s.student_id

    ORDER BY activity_date DESC
    LIMIT 8
");

// ==========================================
// DEPARTMENT OVERVIEW
// ==========================================

$departments = mysqli_query($conn, "

    SELECT
        d.department_name,
        COUNT(DISTINCT s.student_id) AS student_total,
        COUNT(DISTINCT c.course_id) AS course_total

    FROM departments d

    LEFT JOIN students s
        ON d.department_id = s.department_id

    LEFT JOIN courses c
        ON d.department_id = c.department_id

    GROUP BY d.department_id, d.department_name

");

// ==========================================
// ACADEMIC STATISTICS
// ==========================================

$academicRecords = fetchValue(
    $conn,
    "SELECT COUNT(*) AS total FROM academic_records"
);

$averageMark = fetchValue(
    $conn,
    "SELECT ROUND(AVG(marks), 1) AS total FROM academic_records"
);

$grades = mysqli_query($conn, "

    SELECT grade, COUNT(*) AS total
    FROM academic_records
    WHERE grade IS NOT NULL
    AND grade <> ''
    GROUP BY grade

");

// ==========================================
// FINANCIAL STATISTICS
// ==========================================

$totalFees = fetchValue(
    $conn,
    "SELECT COALESCE(SUM(total_fees), 0) AS total
     FROM student_fee_structure"
);

$totalPayments = fetchValue(
    $conn,
    "SELECT COALESCE(SUM(amount), 0) AS total
     FROM fee_payments"
);

$balance = max(0, $totalFees - $totalPayments);

// ==========================================
// SVG ICONS
// ==========================================

function icon($name) {

    $icons = [

        'dashboard' =>
        '<rect x="3" y="3" width="7" height="7" rx="1"/>
         <rect x="14" y="3" width="7" height="7" rx="1"/>
         <rect x="14" y="14" width="7" height="7" rx="1"/>
         <rect x="3" y="14" width="7" height="7" rx="1"/>',

        'students' =>
        '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
         <circle cx="9" cy="7" r="4"/>',

        'departments' =>
        '<rect x="3" y="3" width="18" height="18" rx="2"/>
         <path d="M9 21V9h6v12M3 9h18"/>',

        'courses' =>
        '<path d="m3 7 9-4 9 4-9 4-9-4Z"/>
         <path d="M5 10v6l7 4 7-4v-6"/>',

        'lecturers' =>
        '<circle cx="12" cy="9" r="4"/>
         <path d="M5 21a7 7 0 0 1 14 0"/>',

        'enrolments' =>
        '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',

        'fees' =>
        '<rect x="3" y="5" width="18" height="14" rx="2"/>
         <path d="M3 10h18"/>',

        'reports' =>
        '<path d="M4 19V5M4 19h17"/>
         <path d="M8 15V9M13 15V5M18 15v-4"/>',

        'arrow' =>
        '<path d="M5 12h14M12 5l7 7-7 7"/>',

        'activity' =>
        '<circle cx="12" cy="12" r="9"/>
         <path d="M12 7v5l3 2"/>',

        'wallet' =>
        '<rect x="2" y="5" width="20" height="15" rx="2"/>
         <path d="M2 9h20M16 15h2"/>',

        'chart' =>
        '<path d="M3 3v18h18"/>
         <path d="m7 14 4-4 4 4 6-7"/>',

        'clock' =>
        '<circle cx="12" cy="12" r="9"/>
         <path d="M12 7v5l3 2"/>',

        'spark' =>
        '<path d="m12 3 1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2L12 3Z"/>'

    ];

    return '<svg viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"
        stroke-linecap="round"
        stroke-linejoin="round">'
        . ($icons[$name] ?? '') .
        '</svg>';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Administrator Dashboard | Student Management System</title>

<link rel="stylesheet" href="assets/css/style.css">

<style>

/* ==========================================
   GLOBAL DESIGN
========================================== */

:root {
    --navy: #101d36;
    --navy-light: #1b2c4b;
    --blue: #4169e1;
    --background: #f4f6fb;
    --text: #17243b;
    --muted: #8490a4;
    --border: #e9edf5;
    --white: #ffffff;
    --green: #16a47b;
    --purple: #8061d9;
    --orange: #e99a46;
    --shadow: 0 8px 30px rgba(26, 42, 74, 0.055);
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: var(--background);
    color: var(--text);
    font-family: "Segoe UI", Arial, sans-serif;
    font-size: 15px;
}

.dashboard-layout {
    display: flex;
    min-height: 100vh;
}

/* ==========================================
   SIDEBAR
========================================== */

.sidebar {
    width: 260px;
    min-width: 260px;
    background: linear-gradient(180deg, #101d36, #172a4a);
    color: white;
    min-height: 100vh;
    padding: 25px 16px;
    display: flex;
    flex-direction: column;
    box-shadow: 5px 0 25px rgba(12, 26, 50, 0.12);
    z-index: 10;
}

.brand {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 5px 7px 27px;
    border-bottom: 1px solid rgba(255,255,255,0.12);
    margin-bottom: 23px;
}

.brand-logo {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, #6387f5, #3155bd);
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 17px;
    font-weight: 800;
    box-shadow: 0 6px 18px rgba(55, 94, 207, 0.35);
}

.brand h2 {
    font-size: 15px;
    line-height: 1.35;
    margin: 0;
    color: #fff;
}

.brand p {
    font-size: 12px;
    color: #b5c2d8;
    margin: 5px 0 0;
}

.navigation-label {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.6px;
    color: #a4b3ce;
    margin: 18px 10px 11px;
}

.sidebar-nav {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px;
    border-radius: 10px;
    text-decoration: none;
    color: #d2dbea;
    font-size: 14px;
    transition: 0.25s ease;
}

.nav-link svg {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
}

.nav-link:hover {
    background: rgba(255,255,255,0.09);
    color: white;
    transform: translateX(3px);
}

.nav-link.active {
    background: linear-gradient(110deg, #4169d8, #5479e7);
    color: white;
    box-shadow: 0 5px 15px rgba(49, 91, 201, 0.28);
}

/* ==========================================
   SIDEBAR PROFILE
========================================== */

.sidebar-bottom {
    margin-top: auto;
    padding-top: 25px;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 13px 8px;
    border-top: 1px solid rgba(255,255,255,0.12);
}

.admin-avatar {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #6083e9, #3156b6);
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-weight: bold;
    font-size: 15px;
}

.admin-details strong {
    display: block;
    font-size: 13px;
}

.admin-details small {
    color: #b5c2d8;
    font-size: 11px;
}

.logout-link {
    display: block;
    text-decoration: none;
    color: #ffc0c0;
    padding: 12px;
    font-size: 13px;
    border-radius: 8px;
    transition: 0.2s;
}

.logout-link:hover {
    background: rgba(255, 90, 90, 0.12);
    color: white;
}

/* ==========================================
   MAIN CONTENT
========================================== */

.main-content {
    flex: 1;
    min-width: 0;
    padding: 30px 38px;
}

.top-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--border);
}

.breadcrumb {
    color: var(--muted);
    font-size: 13px;
    margin: 0 0 8px;
}

.top-header h2 {
    font-size: 26px;
    margin: 0;
    font-weight: 750;
    letter-spacing: -0.6px;
}

.header-profile {
    display: flex;
    align-items: center;
    gap: 13px;
}

.profile-details {
    text-align: right;
}

.profile-details strong {
    display: block;
    font-size: 14px;
}

.profile-details small {
    color: var(--muted);
    font-size: 12px;
}

.header-avatar {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #496fdb, #284caa);
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    color: white;
    font-size: 16px;
    font-weight: bold;
    box-shadow: 0 5px 15px rgba(49, 82, 175, 0.25);
}

/* ==========================================
   WELCOME BANNER
========================================== */

.page-intro {
    position: relative;
    overflow: hidden;
    background: linear-gradient(115deg, #172c50 0%, #274a83 60%, #426bd0 100%);
    border-radius: 19px;
    padding: 42px 40px;
    color: white;
    margin-bottom: 29px;
    box-shadow: 0 12px 30px rgba(32, 62, 117, 0.18);
}

.page-intro::before {
    content: "";
    position: absolute;
    width: 260px;
    height: 260px;
    border-radius: 50%;
    background: rgba(255,255,255,0.055);
    right: 80px;
    top: -150px;
}

.page-intro::after {
    content: "";
    position: absolute;
    width: 180px;
    height: 180px;
    border-radius: 50%;
    background: rgba(255,255,255,0.07);
    right: -35px;
    bottom: -110px;
}

.welcome-content {
    position: relative;
    z-index: 2;
}

.welcome-tag {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: rgba(255,255,255,0.16);
    border: 1px solid rgba(255,255,255,0.22);
    padding: 8px 13px;
    border-radius: 30px;
    font-size: 12px;
    letter-spacing: 1px;
    text-transform: uppercase;
    font-weight: 700;
    color: #ffffff;
}

.welcome-tag svg {
    width: 15px;
    height: 15px;
}

.page-intro h1 {
    color: #ffffff !important;
    font-size: 36px !important;
    margin: 20px 0 12px;
    font-weight: 800 !important;
    line-height: 1.3;
    letter-spacing: -0.7px;
    text-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
}

.page-intro p {
    margin: 0;
    color: #ffffff !important;
    font-size: 16px !important;
    line-height: 1.8;
    max-width: 750px;
}

.welcome-bottom {
    margin-top: 23px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13px;
    color: #ffffff;
}

.welcome-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #64e2ad;
    box-shadow: 0 0 10px #64e2ad;
}

/* ==========================================
   STATISTICS CARDS
========================================== */

.statistics-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 17px;
    margin-bottom: 36px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    padding: 21px 19px;
    border-radius: 15px;
    box-shadow: var(--shadow);
    transition: 0.25s ease;
    position: relative;
    overflow: hidden;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 13px 28px rgba(26, 42, 74, 0.10);
}

.stat-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 7px;
}

.stat-heading > span {
    color: #68768e;
    font-size: 13px;
    font-weight: 600;
}

.stat-icon {
    width: 41px;
    height: 41px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.stat-icon svg {
    width: 21px;
    height: 21px;
}

.stat-icon.blue {
    background: #edf2ff;
    color: #4169d8;
}

.stat-icon.purple {
    background: #f1edff;
    color: #8061d9;
}

.stat-icon.green {
    background: #e8f8f0;
    color: #16a47b;
}

.stat-icon.orange {
    background: #fff3e7;
    color: #e99a46;
}

.stat-icon.teal {
    background: #e7f7f7;
    color: #159b9b;
}

.stat-card h2 {
    font-size: 34px;
    margin: 20px 0 7px;
    font-weight: 800;
    letter-spacing: -1px;
    color: #17243b;
}

.stat-card small {
    font-size: 12px;
    color: #78869c;
}

/* ==========================================
   SECTION HEADINGS
========================================== */

.management-section,
.content-section {
    margin-bottom: 34px;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.section-header h2 {
    font-size: 23px;
    margin: 0;
    font-weight: 750;
    letter-spacing: -0.3px;
}

.section-header p {
    margin: 7px 0 0;
    color: #78869c;
    font-size: 14px;
}

/* ==========================================
   MANAGEMENT MODULES
========================================== */

.modules-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
}

.module-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 20px 17px;
    background: white;
    border: 1px solid var(--border);
    border-radius: 14px;
    text-decoration: none;
    color: inherit;
    transition: 0.25s ease;
    box-shadow: var(--shadow);
    min-width: 0;
}

.module-card:hover {
    border-color: #b9c9f7;
    transform: translateY(-4px);
    box-shadow: 0 12px 25px rgba(32, 62, 117, 0.09);
}

.module-icon {
    width: 45px;
    min-width: 45px;
    height: 45px;
    border-radius: 12px;
    background: #edf2ff;
    color: #4268d1;
    display: flex;
    justify-content: center;
    align-items: center;
}

.module-icon svg {
    width: 22px;
    height: 22px;
}

.module-content {
    flex: 1;
    min-width: 0;
}

.module-content h3 {
    margin: 0 0 7px;
    font-size: 15px;
    font-weight: 750;
}

.module-content p {
    margin: 0;
    color: #78869c;
    font-size: 12px;
    line-height: 1.7;
}

.module-arrow {
    color: #9ba8bf;
    transition: 0.2s;
}

.module-arrow svg {
    width: 20px;
    height: 20px;
}

.module-card:hover .module-arrow {
    color: var(--blue);
    transform: translateX(4px);
}

/* ==========================================
   PANELS
========================================== */

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 15px;
    box-shadow: var(--shadow);
    overflow: hidden;
}

.empty-state {
    padding: 35px;
    text-align: center;
    color: var(--muted);
    font-size: 14px;
}

/* ==========================================
   RECENT ACTIVITIES
========================================== */

.activity-list {
    padding: 8px 23px;
}

.activity-row {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 17px 0;
    border-bottom: 1px solid #f0f2f7;
}

.activity-row:last-child {
    border-bottom: none;
}

.activity-marker {
    width: 42px;
    height: 42px;
    min-width: 42px;
    border-radius: 12px;
    background: #edf2ff;
    color: #4169d8;
    display: flex;
    justify-content: center;
    align-items: center;
}

.activity-marker svg {
    width: 20px;
    height: 20px;
}

.activity-main {
    flex: 1;
    min-width: 0;
}

.activity-main strong {
    display: block;
    font-size: 14px;
    margin-bottom: 6px;
}

.activity-main span {
    display: block;
    color: #78869c;
    font-size: 12px;
}

.activity-meta {
    text-align: right;
}

.activity-meta span {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    background: #f0f3fa;
    color: #65748e;
    font-size: 11px;
    font-weight: 700;
}

.activity-meta time {
    display: block;
    margin-top: 7px;
    color: #8290a5;
    font-size: 12px;
}

/* ==========================================
   ACADEMIC OVERVIEW
========================================== */

.table-responsive {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table th {
    padding: 17px 21px;
    text-align: left;
    background: #f8faff;
    color: #68768e;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.7px;
    font-weight: 800;
}

.data-table td {
    padding: 17px 21px;
    border-bottom: 1px solid #f0f2f7;
    font-size: 14px;
    color: #52617a;
}

.data-table tr:last-child td {
    border-bottom: none;
}

.data-table tbody tr:hover {
    background: #fafbff;
}

.academic-summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 13px;
    padding: 20px 21px;
    border-top: 1px solid var(--border);
}

.summary-box {
    background: #f7f9fe;
    padding: 19px;
    border-radius: 11px;
}

.summary-box span {
    display: block;
    font-size: 12px;
    color: #68768e;
    margin-bottom: 10px;
}

.summary-box strong {
    font-size: 27px;
    color: #1d3153;
}

/* ==========================================
   GRADES
========================================== */

.grade-section {
    padding: 21px;
    border-top: 1px solid var(--border);
}

.grade-section h3 {
    font-size: 15px;
    margin: 0 0 16px;
}

.grade-list {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.grade-item {
    background: #f2f5fc;
    border: 1px solid #e8edf7;
    border-radius: 9px;
    padding: 11px 15px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.grade-label {
    font-size: 15px;
    font-weight: 800;
    color: #3658a4;
}

.grade-count {
    color: #78869c;
    font-size: 12px;
}

/* ==========================================
   FINANCIAL OVERVIEW
========================================== */

.financial-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 17px;
}

.financial-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 15px;
    padding: 25px;
    box-shadow: var(--shadow);
    position: relative;
    overflow: hidden;
    transition: 0.25s ease;
}

.financial-card:hover {
    transform: translateY(-4px);
}

.financial-card::after {
    content: "";
    position: absolute;
    width: 90px;
    height: 90px;
    right: -25px;
    bottom: -35px;
    border-radius: 50%;
    background: rgba(65, 105, 225, 0.055);
}

.financial-card span {
    display: block;
    font-size: 13px;
    color: #68768e;
    margin-bottom: 14px;
}

.financial-card strong {
    font-size: 25px;
    font-weight: 800;
    color: #1d3153;
    letter-spacing: -0.5px;
}

/* ==========================================
   FOOTER
========================================== */

.footer {
    margin-top: 45px;
    padding: 20px 0 5px;
    border-top: 1px solid var(--border);
    text-align: center;
}

.footer p {
    font-size: 12px;
    color: #8290a5;
}

/* ==========================================
   RESPONSIVE DESIGN
========================================== */

@media (max-width: 1200px) {

    .statistics-grid {
        grid-template-columns: repeat(3, 1fr);
    }

    .modules-grid {
        grid-template-columns: repeat(2, 1fr);
    }

}

@media (max-width: 850px) {

    .sidebar {
        width: 220px;
        min-width: 220px;
    }

    .main-content {
        padding: 24px 20px;
    }

    .financial-grid {
        grid-template-columns: 1fr;
    }

}

@media (max-width: 650px) {

    .dashboard-layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        min-width: 100%;
        min-height: auto;
        padding: 17px;
    }

    .sidebar-bottom {
        margin-top: 15px;
    }

    .main-content {
        padding: 20px 14px;
    }

    .top-header {
        align-items: flex-start;
    }

    .top-header h2 {
        font-size: 21px;
    }

    .page-intro {
        padding: 28px 22px;
    }

    .page-intro h1 {
        font-size: 26px !important;
    }

    .page-intro p {
        font-size: 14px !important;
    }

    .statistics-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .stat-card {
        padding: 15px;
    }

    .stat-card h2 {
        font-size: 27px;
    }

    .modules-grid {
        grid-template-columns: 1fr;
    }

    .section-header h2 {
        font-size: 20px;
    }

    .academic-summary {
        grid-template-columns: 1fr;
    }

    .activity-row {
        align-items: flex-start;
        flex-wrap: wrap;
    }

    .activity-meta {
        margin-left: 57px;
        text-align: left;
    }

}

@media (max-width: 380px) {

    .statistics-grid {
        grid-template-columns: 1fr;
    }

    .header-profile .profile-details {
        display: none;
    }

}

</style>


<link rel="stylesheet" href="assets/css/typography.css?v=1">
</head>

<body>

<div class="dashboard-layout">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="brand">

            <div class="brand-logo">SMS</div>

            <div>
                <h2>Student Management</h2>
                <p>Administration Portal</p>
            </div>

        </div>

        <div class="navigation-label">MAIN MENU</div>

        <nav class="sidebar-nav">

            <a href="index.php" class="nav-link active">
                <?= icon('dashboard') ?>
                <span>Dashboard</span>
            </a>

        </nav>

        <div class="navigation-label">ACADEMIC MANAGEMENT</div>

        <nav class="sidebar-nav">

            <a href="students/index.php" class="nav-link">
                <?= icon('students') ?>
                <span>Students</span>
            </a>

            <a href="departments/index.php" class="nav-link">
                <?= icon('departments') ?>
                <span>Departments</span>
            </a>

            <a href="courses/index.php" class="nav-link">
                <?= icon('courses') ?>
                <span>Courses</span>
            </a>

            <a href="lectures/index.php" class="nav-link">
                <?= icon('lecturers') ?>
                <span>Lecturers</span>
            </a>

            <a href="enrolments/index.php" class="nav-link">
                <?= icon('enrolments') ?>
                <span>Enrolments</span>
            </a>

            <a href="course_allocation/index.php" class="nav-link">
                <?= icon('courses') ?>
                <span>Course Allocation</span>
            </a>

        </nav>

        <div class="navigation-label">FINANCIAL MANAGEMENT</div>

        <nav class="sidebar-nav">

            <a href="fees/index.php" class="nav-link">
                <?= icon('fees') ?>
                <span>Fee Payments</span>
            </a>

            <a href="reports/fees.php" class="nav-link">
                <?= icon('reports') ?>
                <span>Fee Reports</span>
            </a>

        </nav>

        <div class="navigation-label">SYSTEM</div>

        <nav class="sidebar-nav">

            <a href="reports/index.php" class="nav-link">
                <?= icon('reports') ?>
                <span>System Reports</span>
            </a>

            <a href="user_accounts/index.php" class="nav-link">
                <?= icon('students') ?>
                <span>User Account Management</span>
            </a>

        </nav>

        <!-- ADMINISTRATOR PROFILE -->

        <div class="sidebar-bottom">

            <div class="admin-profile">

                <div class="admin-avatar">A</div>

                <div class="admin-details">
                    <strong>Administrator</strong>
                    <small>System Manager</small>
                </div>

            </div>

            <a href="logout.php" class="logout-link">
                Logout
            </a>

        </div>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="main-content">

        <!-- HEADER -->

        <header class="top-header">

            <div>

                <p class="breadcrumb">Home / Dashboard</p>

                <h2>Dashboard Overview</h2>

            </div>

            <div class="header-profile">

                <div class="profile-details">

                    <strong>Administrator</strong>

                    <small>Administrator Account</small>

                </div>

                <div class="header-avatar">A</div>

            </div>

        </header>


        <!-- WELCOME BANNER -->

        <section class="page-intro">

            <div class="welcome-content">

                <div class="welcome-tag">
                    <?= icon('spark') ?>
                    MANAGEMENT OVERVIEW
                </div>

                <h1>Welcome to Your Administration Portal</h1>

                <p>
                    Your central command centre for managing students,
                    academic programmes, lecturers, enrolments and
                    institutional finances.
                </p>

                <div class="welcome-bottom">

                    <span class="welcome-dot"></span>

                    System dashboard is ready

                </div>

            </div>

        </section>


        <!-- STATISTICS -->

        <section class="statistics-grid">

            <div class="stat-card">

                <div class="stat-heading">

                    <span>Total Students</span>

                    <div class="stat-icon blue">
                        <?= icon('students') ?>
                    </div>

                </div>

                <h2><?= (int)$studentCount ?></h2>

                <small>Registered students</small>

            </div>


            <div class="stat-card">

                <div class="stat-heading">

                    <span>Departments</span>

                    <div class="stat-icon purple">
                        <?= icon('departments') ?>
                    </div>

                </div>

                <h2><?= (int)$departmentCount ?></h2>

                <small>Academic departments</small>

            </div>


            <div class="stat-card">

                <div class="stat-heading">

                    <span>Courses</span>

                    <div class="stat-icon green">
                        <?= icon('courses') ?>
                    </div>

                </div>

                <h2><?= (int)$courseCount ?></h2>

                <small>Available courses</small>

            </div>


            <div class="stat-card">

                <div class="stat-heading">

                    <span>Lecturers</span>

                    <div class="stat-icon orange">
                        <?= icon('lecturers') ?>
                    </div>

                </div>

                <h2><?= (int)$lectureCount ?></h2>

                <small>Registered lecturers</small>

            </div>


            <div class="stat-card">

                <div class="stat-heading">

                    <span>Enrolments</span>

                    <div class="stat-icon teal">
                        <?= icon('enrolments') ?>
                    </div>

                </div>

                <h2><?= (int)$enrolmentCount ?></h2>

                <small>Course enrolments</small>

            </div>

        </section>


        <!-- MANAGEMENT MODULES -->

        <section class="management-section">

            <div class="section-header">

                <div>

                    <h2>Management Centre</h2>

                    <p>
                        Access the main management functions of your institution.
                    </p>

                </div>

            </div>


            <div class="modules-grid">

                <a href="students/index.php" class="module-card">

                    <div class="module-icon">
                        <?= icon('students') ?>
                    </div>

                    <div class="module-content">

                        <h3>Student Management</h3>

                        <p>Register, update and manage student records.</p>

                    </div>

                    <div class="module-arrow">
                        <?= icon('arrow') ?>
                    </div>

                </a>


                <a href="departments/index.php" class="module-card">

                    <div class="module-icon">
                        <?= icon('departments') ?>
                    </div>

                    <div class="module-content">

                        <h3>Departments</h3>

                        <p>Manage academic departments and information.</p>

                    </div>

                    <div class="module-arrow">
                        <?= icon('arrow') ?>
                    </div>

                </a>


                <a href="courses/index.php" class="module-card">

                    <div class="module-icon">
                        <?= icon('courses') ?>
                    </div>

                    <div class="module-content">

                        <h3>Course Management</h3>

                        <p>Register and manage available courses.</p>

                    </div>

                    <div class="module-arrow">
                        <?= icon('arrow') ?>
                    </div>

                </a>


                <a href="lectures/index.php" class="module-card">

                    <div class="module-icon">
                        <?= icon('lecturers') ?>
                    </div>

                    <div class="module-content">

                        <h3>Lecturer Management</h3>

                        <p>Manage lecturer information and assignments.</p>

                    </div>

                    <div class="module-arrow">
                        <?= icon('arrow') ?>
                    </div>

                </a>


                <a href="enrolments/index.php" class="module-card">

                    <div class="module-icon">
                        <?= icon('enrolments') ?>
                    </div>

                    <div class="module-content">

                        <h3>Student Enrolments</h3>

                        <p>Manage student course registrations.</p>

                    </div>

                    <div class="module-arrow">
                        <?= icon('arrow') ?>
                    </div>

                </a>


                <a href="course_allocation/index.php" class="module-card">

                    <div class="module-icon">
                        <?= icon('courses') ?>
                    </div>

                    <div class="module-content">

                        <h3>Course Allocation</h3>

                        <p>Allocate existing students and lecturers to one or more courses.</p>

                    </div>

                    <div class="module-arrow">
                        <?= icon('arrow') ?>
                    </div>

                </a>


                <a href="fees/index.php" class="module-card">

                    <div class="module-icon">
                        <?= icon('fees') ?>
                    </div>

                    <div class="module-content">

                        <h3>Fee Management</h3>

                        <p>Record and manage student fee payments.</p>

                    </div>

                    <div class="module-arrow">
                        <?= icon('arrow') ?>
                    </div>

                </a>


                <a href="reports/fees.php" class="module-card">

                    <div class="module-icon">
                        <?= icon('reports') ?>
                    </div>

                    <div class="module-content">

                        <h3>Financial Reports</h3>

                        <p>Generate and review student fee reports.</p>

                    </div>

                    <div class="module-arrow">
                        <?= icon('arrow') ?>
                    </div>

                </a>


                <a href="reports/index.php" class="module-card">

                    <div class="module-icon">
                        <?= icon('chart') ?>
                    </div>

                    <div class="module-content">

                        <h3>System Reports</h3>

                        <p>View institutional records and summaries.</p>

                    </div>

                    <div class="module-arrow">
                        <?= icon('arrow') ?>
                    </div>

                </a>


                <a href="user_accounts/index.php" class="module-card">

                    <div class="module-icon">
                        <?= icon('students') ?>
                    </div>

                    <div class="module-content">

                        <h3>User Account Management</h3>

                        <p>Create user accounts and manage passwords.</p>

                    </div>

                    <div class="module-arrow">
                        <?= icon('arrow') ?>
                    </div>

                </a>

            </div>

        </section>


        <!-- RECENT ACTIVITIES -->

        <section class="content-section">

            <div class="section-header">

                <div>

                    <h2>Recent System Activities</h2>

                    <p>
                        A live overview of recent registrations, enrolments
                        and payments.
                    </p>

                </div>

            </div>


            <div class="panel activity-panel">

                <?php if (mysqli_num_rows($activities) > 0): ?>

                    <div class="activity-list">

                        <?php while ($activity = mysqli_fetch_assoc($activities)): ?>

                            <div class="activity-row">

                                <div class="activity-marker">
                                    <?= icon('activity') ?>
                                </div>

                                <div class="activity-main">

                                    <strong>
                                        <?= e($activity['activity_title']) ?>
                                    </strong>

                                    <span>
                                        <?= e($activity['activity_detail']) ?>
                                    </span>

                                </div>

                                <div class="activity-meta">

                                    <span>
                                        <?= e($activity['activity_type']) ?>
                                    </span>

                                    <time>

                                        <?= $activity['activity_date']
                                            ? e(date('d M Y', strtotime($activity['activity_date'])))
                                            : 'Date unavailable' ?>

                                    </time>

                                </div>

                            </div>

                        <?php endwhile; ?>

                    </div>

                <?php else: ?>

                    <div class="empty-state">
                        No recent activities available.
                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- ACADEMIC OVERVIEW -->

        <section class="content-section">

            <div class="section-header">

                <div>

                    <h2>Academic Intelligence</h2>

                    <p>
                        Overview of academic performance and department distribution.
                    </p>

                </div>

            </div>


            <div class="panel">

                <div class="table-responsive">

                    <table class="data-table">

                        <thead>

                            <tr>
                                <th>Department</th>
                                <th>Students</th>
                                <th>Courses</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php while ($department = mysqli_fetch_assoc($departments)): ?>

                                <tr>

                                    <td>
                                        <?= e($department['department_name']) ?>
                                    </td>

                                    <td>
                                        <?= (int)$department['student_total'] ?>
                                    </td>

                                    <td>
                                        <?= (int)$department['course_total'] ?>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>


                <div class="academic-summary">

                    <div class="summary-box">

                        <span>Academic Records</span>

                        <strong>
                            <?= (int)$academicRecords ?>
                        </strong>

                    </div>


                    <div class="summary-box">

                        <span>Average Mark</span>

                        <strong>

                            <?= $academicRecords > 0
                                ? e($averageMark) . '%'
                                : '—' ?>

                        </strong>

                    </div>


                    <div class="summary-box">

                        <span>Grade Categories</span>

                        <strong>
                            <?= mysqli_num_rows($grades) ?>
                        </strong>

                    </div>

                </div>


                <?php if (mysqli_num_rows($grades) > 0): ?>

                    <div class="grade-section">

                        <h3>Grade Distribution</h3>

                        <div class="grade-list">

                            <?php while ($grade = mysqli_fetch_assoc($grades)): ?>

                                <div class="grade-item">

                                    <span class="grade-label">
                                        <?= e($grade['grade']) ?>
                                    </span>

                                    <span class="grade-count">
                                        <?= (int)$grade['total'] ?> records
                                    </span>

                                </div>

                            <?php endwhile; ?>

                        </div>

                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- FINANCIAL OVERVIEW -->

        <section class="content-section">

            <div class="section-header">

                <div>

                    <h2>Financial Intelligence</h2>

                    <p>
                        Institutional fee allocation, collections and outstanding balances.
                    </p>

                </div>

            </div>


            <div class="financial-grid">

                <div class="financial-card">

                    <span>Total Fees Allocated</span>

                    <strong>
                        <?= money($totalFees) ?>
                    </strong>

                </div>


                <div class="financial-card">

                    <span>Total Fees Collected</span>

                    <strong>
                        <?= money($totalPayments) ?>
                    </strong>

                </div>


                <div class="financial-card">

                    <span>Outstanding Balance</span>

                    <strong>
                        <?= money($balance) ?>
                    </strong>

                </div>

            </div>

        </section>


        <!-- FOOTER -->

        <footer class="footer">

            <p>
                Student Management System &copy; <?= date("Y") ?>.
                All Rights Reserved.
            </p>

        </footer>

    </main>

</div>

</body>
</html>