<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: dashboard.php");
    exit();
}

$username = $_SESSION['username'];
$user_q = $conn->query("SELECT id FROM users WHERE username = '$username'");
$user = $user_q->fetch_assoc();
$user_id = $user['id'];

// Fetch all registered courses
$courses_q = $conn->query("
    SELECT
        courses.course_code,
        courses.course_name,
        courses.course_credit,
        courses.course_class,
        registrations.created_at
    FROM registrations
    INNER JOIN courses ON registrations.course_id = courses.id
    WHERE registrations.user_id = '$user_id'
    ORDER BY registrations.created_at DESC
");

$registered_courses = [];
$total_credits_registered = 0;
while ($row = $courses_q->fetch_assoc()) {
    $registered_courses[] = $row;
    $total_credits_registered += (int)$row['course_credit'];
}
$total_courses_registered = count($registered_courses);

// ---------- Total credits of ALL courses offered ----------
$total_credits_offered = 0;
$total_courses_offered = 0;
$total_credits_q = $conn->query("SELECT SUM(course_credit) AS total_credits, COUNT(*) AS total_courses FROM courses");
if ($total_credits_q && $total_credits_q->num_rows > 0) {
    $row = $total_credits_q->fetch_assoc();
    $total_credits_offered = (int)$row['total_credits'];
    $total_courses_offered = (int)$row['total_courses'];
}

$page_title = "Registered Courses";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="./">
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>EDUC - Registered Courses</title>
    <!-- Favicons (same as other pages) -->
    <link rel="apple-touch-icon" sizes="57x57" href="assets/favicon/apple-icon-57x57.png">
    <link rel="apple-touch-icon" sizes="60x60" href="assets/favicon/apple-icon-60x60.png">
    <link rel="apple-touch-icon" sizes="72x72" href="assets/favicon/apple-icon-72x72.png">
    <link rel="apple-touch-icon" sizes="76x76" href="assets/favicon/apple-icon-76x76.png">
    <link rel="apple-touch-icon" sizes="114x114" href="assets/favicon/apple-icon-114x114.png">
    <link rel="apple-touch-icon" sizes="120x120" href="assets/favicon/apple-icon-120x120.png">
    <link rel="apple-touch-icon" sizes="144x144" href="assets/favicon/apple-icon-144x144.png">
    <link rel="apple-touch-icon" sizes="152x152" href="assets/favicon/apple-icon-152x152.png">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/favicon/apple-icon-180x180.png">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/favicon/android-icon-192x192.png">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/favicon/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="96x96" href="assets/favicon/favicon-96x96.png">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/favicon/favicon-16x16.png">
    <link rel="manifest" href="assets/favicon/manifest.json">
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="msapplication-TileImage" content="assets/favicon/ms-icon-144x144.png">
    <meta name="theme-color" content="#ffffff">

    <link rel="stylesheet" href="vendors/simplebar/css/simplebar.css">
    <link rel="stylesheet" href="css/vendors/simplebar.css">
    <link href="css/style.css" rel="stylesheet">
    <link href="css/examples.css" rel="stylesheet">
    <script src="js/config.js"></script>
    <script src="js/color-modes.js"></script>
    <link href="vendors/@coreui/chartjs/css/coreui-chartjs.css" rel="stylesheet">
    <style>
        .stat-card {
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-radius: 12px;
        }
        .stat-card .card-body {
            padding: 20px;
            text-align: center;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
        }
        .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
        }
        .stat-sub {
            font-size: 0.75rem;
            color: #94a3b8;
        }
        .progress-bar-custom {
            height: 10px;
            border-radius: 10px;
            background: #e2e8f0;
            margin: 10px 0 5px;
        }
        .progress-bar-custom .progress-fill {
            height: 100%;
            border-radius: 10px;
            background: linear-gradient(90deg, #8b5cf6, #3b82f6);
            transition: width 0.3s;
        }
    </style>
</head>
<body>

<!-- SIDEBAR ("E" logo) -->
<div class="sidebar sidebar-dark sidebar-fixed border-end" id="sidebar">
    <div class="sidebar-header border-bottom">
        <div class="sidebar-brand me-auto">
            <svg class="sidebar-brand-full" width="88" height="32" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 88 32">
                <circle cx="16" cy="16" r="15" fill="#8b5cf6" stroke="none"/>
                <text x="16" y="21" font-size="18" font-weight="700" fill="#ffffff" text-anchor="middle" font-family="Arial, sans-serif">E</text>
                <text x="40" y="21" font-size="16" font-weight="600" fill="currentColor" font-family="Arial, sans-serif">DUC</text>
            </svg>
            <svg class="sidebar-brand-narrow" width="32" height="32" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32">
                <circle cx="16" cy="16" r="15" fill="#8b5cf6"/>
                <text x="16" y="21" font-size="18" font-weight="700" fill="#ffffff" text-anchor="middle" font-family="Arial, sans-serif">E</text>
            </svg>
        </div>
        <button class="btn-close d-lg-none" type="button" data-coreui-theme="dark" aria-label="Close" onclick="coreui.Sidebar.getInstance(document.querySelector('#sidebar')).toggle()"></button>
    </div>

    <ul class="sidebar-nav" data-coreui="navigation" data-simplebar>
        <li class="nav-item"><a class="nav-link" href="dashboard.php?page=home">Dashboard</a></li>
        <li class="nav-title">EDUC System</li>
        <!-- Student links -->
        <li class="nav-item"><a class="nav-link active" href="dashboard.php?page=courses">My Courses</a></li>
        <li class="nav-item"><a class="nav-link" href="register_courses.php"> Registration Courses</a></li>
        <li class="nav-item"><a class="nav-link" href="update_course.php">Registered Course</a></li>
        <li class="nav-item"><a class="nav-link" href="student_report.php">My Pdf</a></li>
        <li class="nav-item"><a class="nav-link" href="dashboard.php?page=profile">My Profile</a></li>
        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
    </ul>

    <div class="sidebar-footer border-top d-none d-md-flex">
        <button class="sidebar-toggler" type="button" data-coreui-toggle="unfoldable"></button>
    </div>
</div>

<!-- WRAPPER -->
<div class="wrapper d-flex flex-column min-vh-100">
    <header class="header header-sticky p-0 mb-4">
        <div class="container-fluid border-bottom px-4">
            <button class="header-toggler" type="button" onclick="coreui.Sidebar.getInstance(document.querySelector('#sidebar')).toggle()" style="margin-inline-start: -14px">
                <svg class="icon icon-lg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                    <path fill="var(--ci-primary-color, currentcolor)" d="M80 96h352v32H80zm0 144h352v32H80zm0 144h352v32H80z" class="ci-primary" />
                </svg>
            </button>
            <ul class="header-nav">
                <li class="nav-item py-1"><div class="vr h-100 mx-2 text-body text-opacity-75"></div></li>
                <li class="nav-item dropdown">
                    <button class="btn btn-link nav-link py-2 px-2 d-flex align-items-center" type="button" data-coreui-toggle="dropdown">
                        <svg class="icon icon-lg theme-icon-active" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                            <path fill="var(--ci-primary-color, currentcolor)" d="M448 256c0-106-86-192-192-192V448c106 0 192-86 192-192zM256 64c0 0-192 86-192 192s86 192 192 192V64z" class="ci-primary"/>
                            <path fill="var(--ci-primary-color, currentcolor)" d="M256 448V64c-106 0-192 86-192 192s86 192 192 192z"/>
                        </svg>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" style="--cui-dropdown-min-width: 8rem">
                        <li><button class="dropdown-item" data-coreui-theme-value="light">☀️ Light</button></li>
                        <li><button class="dropdown-item" data-coreui-theme-value="dark">🌙 Dark</button></li>
                        <li><button class="dropdown-item active" data-coreui-theme-value="auto">🔄 Auto</button></li>
                    </ul>
                </li>
                <li class="nav-item py-1"><div class="vr h-100 mx-2 text-body text-opacity-75"></div></li>
                <li class="nav-item dropdown">
                    <a class="nav-link py-0 pe-0" data-coreui-toggle="dropdown" href="#" role="button">
                        <div class="avatar avatar-md">
                            <img class="avatar-img" src="profile.jpg" alt="user">
                        </div>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end pt-0">
                        <div class="dropdown-header bg-body-tertiary text-body-secondary fw-semibold rounded-top mb-2">Account</div>
                        <a class="dropdown-item" href="logout.php">Logout</a>
                    </div>
                </li>
            </ul>
        </div>
        <div class="container-fluid px-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb my-0">
                    <li class="breadcrumb-item"><a href="dashboard.php?page=home">Home</a></li>
                    <li class="breadcrumb-item active"><span><?= $page_title ?></span></li>
                </ol>
            </nav>
        </div>
    </header>

    <div class="body flex-grow-1">
        <div class="container-lg px-4">
            <div class="content">

                <h2>My Registered Courses</h2>

                <!-- ========== STATS CARDS (3 columns) ========== -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card border-primary">
                            <div class="card-body">
                                <div class="stat-number text-primary"><?= $total_courses_registered ?></div>
                                <div class="stat-label">📚 My Courses</div>
                                <div class="stat-sub">Registered</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card border-success">
                            <div class="card-body">
                                <div class="stat-number text-success"><?= $total_credits_registered ?></div>
                                <div class="stat-label">📊 My Credits</div>
                                <div class="stat-sub">Total earned</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card border-secondary">
                            <div class="card-body">
                                <div class="stat-number text-secondary"><?= $total_credits_offered ?></div>
                                <div class="stat-label">📖 Total Credits Offered</div>
                                <div class="stat-sub">All courses combined</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Progress: My Credits / Total Offered -->
                <?php if ($total_credits_offered > 0): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <span>Your Credits Progress</span>
                                    <span><?= $total_credits_registered ?> / <?= $total_credits_offered ?> (<?= round(($total_credits_registered / $total_credits_offered) * 100, 1) ?>%)</span>
                                </div>
                                <div class="progress-bar-custom">
                                    <div class="progress-fill" style="width: <?= min(100, round(($total_credits_registered / $total_credits_offered) * 100)) ?>%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- ========== COURSES TABLE ========== -->
                <?php if ($total_courses_registered > 0): ?>
                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Course Code</th>
                                        <th>Course Name</th>
                                        <th>Credit</th>
                                        <th>Class</th>
                                        <th>Registered Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($registered_courses as $course): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= htmlspecialchars($course['course_code']) ?></td>
                                        <td><?= htmlspecialchars($course['course_name']) ?></td>
                                        <td><?= (int)$course['course_credit'] ?></td>
                                        <td><?= htmlspecialchars($course['course_class']) ?></td>
                                        <td><?= htmlspecialchars($course['created_at']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-secondary">
                                        <td colspan="2" class="text-end fw-bold">Total credit</td>
                                        <td></td>
                                        <td><?= $total_credits_registered ?></td>
                                        <td colspan="4"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                    <div class="alert alert-info">No registered courses yet.</div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<!-- SCRIPTS -->
<link rel="stylesheet" href="style.css">
<script src="coreui.bundle.min.js"></script>
<script src="index.js"></script>
<script src="simplebar.min.js"></script>
<script src="config.js"></script>
<script src="color-modes.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="main.js"></script>
</body>
</html>