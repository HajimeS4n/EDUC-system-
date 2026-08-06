<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'lecturer') {
    header("Location: dashboard.php");
    exit();
}

$uname   = $conn->real_escape_string($_SESSION['username']);
$u_q     = $conn->query("SELECT id FROM users WHERE username='$uname'");
$user_id = (int)$u_q->fetch_assoc()['id'];

// ---------- FETCH DATA ----------
$my_courses = $conn->query("
    SELECT c.id, c.course_code, c.course_name, c.course_class
    FROM lecturer_courses lc
    JOIN courses c ON lc.course_id = c.id
    WHERE lc.lecturer_user_id = $user_id
    ORDER BY c.course_code
");

$filter_course = isset($_GET['course']) ? (int)$_GET['course'] : 0;

// Fetch timetable slots for lecturer's courses
$where_course = $filter_course ? "AND c.id = $filter_course" : "";
$schedule = $conn->query("
    SELECT ct.day, ct.start_time, ct.end_time, ct.venue,
           c.course_code, c.course_name, c.course_class,
           (
               SELECT COUNT(*) 
               FROM registrations r 
               WHERE r.course_id = c.id 
                 AND r.status = 'approved'
           ) AS total_registered
    FROM course_timetable ct
    JOIN courses c ON ct.course_id = c.id
    JOIN lecturer_courses lc ON c.id = lc.course_id
    WHERE lc.lecturer_user_id = $user_id
      $where_course
    ORDER BY FIELD(ct.day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),
             ct.start_time
");
// Stats
$total_courses  = $my_courses->num_rows;
$total_slots    = $schedule->num_rows;
$my_courses->data_seek(0);
$schedule->data_seek(0);

$page_title = "Class Sessions";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="./">
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>EDUC - Class Sessions</title>
    <!-- Favicons -->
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
        .course-chip { display:inline-block; padding:2px 12px; border-radius:20px; background:rgba(139,92,246,0.12); border:1px solid rgba(139,92,246,0.3); font-size:12px; font-weight:700; color:#7c3aed; }
        .time-badge { font-size:12px; font-weight:600; color:#7c3aed; background:rgba(139,92,246,0.08); padding:3px 10px; border-radius:8px; }
        .no-data { text-align:center; padding:40px; color:#94a3b8; font-size:14px; }
        label { display:block; font-size:12px; font-weight:600; color:#64748b; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:4px; }
    </style>
</head>
<body>

<!-- SIDEBAR ("E" logo) -->
<div class="sidebar sidebar-dark sidebar-fixed border-end" id="sidebar">
    <div class="sidebar-header border-bottom">
        <div class="sidebar-brand me-auto">
            <!-- Full "E" logo (visible when sidebar is expanded) -->
            <svg class="sidebar-brand-full" width="88" height="32" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 88 32">
                <circle cx="16" cy="16" r="15" fill="#8b5cf6" stroke="none"/>
                <text x="16" y="21" font-size="18" font-weight="700" fill="#ffffff" text-anchor="middle" font-family="Arial, sans-serif">E</text>
                <text x="40" y="21" font-size="16" font-weight="600" fill="currentColor" font-family="Arial, sans-serif">DUC</text>
            </svg>
            <!-- Narrow "E" signet (visible when sidebar is collapsed) -->
            <svg class="sidebar-brand-narrow" width="32" height="32" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32">
                <circle cx="16" cy="16" r="15" fill="#8b5cf6"/>
                <text x="16" y="21" font-size="18" font-weight="700" fill="#ffffff" text-anchor="middle" font-family="Arial, sans-serif">E</text>
            </svg>
        </div>
        <button class="btn-close d-lg-none" type="button" data-coreui-theme="dark" aria-label="Close" onclick="coreui.Sidebar.getInstance(document.querySelector('#sidebar')).toggle()"></button>
    </div>

    <ul class="sidebar-nav" data-coreui="navigation" data-simplebar>
        <li class="nav-item">
            <a class="nav-link" href="dashboard.php?page=home">
                <svg class="nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                    <path fill="var(--ci-primary-color, currentcolor)" d="M425.706 142.294A240 240 0 0 0 16 312v88h144v-32H48v-56c0-114.691 93.309-208 208-208s208 93.309 208 208v56H352v32h144v-88a238.43 238.43 0 0 0-70.294-169.706" class="ci-primary" />
                    <path fill="var(--ci-primary-color, currentcolor)" d="M80 264h32v32H80zm160-136h32v32h-32zm-104 40h32v32h-32zm264 96h32v32h-32zm-102.778 71.1 69.2-144.173-28.85-13.848-69.183 144.135a64.141 64.141 0 1 0 28.833 13.886M256 416a32 32 0 1 1 32-32 32.036 32.036 0 0 1-32 32" class="ci-primary" />
                </svg>
                Dashboard
            </a>
        </li>

        <li class="nav-title">EDUC System</li>

        <!-- Lecturer links -->
        <li class="nav-item"><a class="nav-link active" href="lecturer_session.php">Class Sessions</a></li>
        <li class="nav-item"><a class="nav-link" href="lecturer_student.php">Student List</a></li>
        <li class="nav-item"><a class="nav-link" href="report_lecturer.php">My Report</a></li>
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
                <!-- Theme toggler -->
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
                <!-- User avatar -->
                <li class="nav-item dropdown">
                    <a class="nav-link py-0 pe-0" data-coreui-toggle="dropdown" href="#" role="button">
                        <div class="avatar avatar-md">
                            <img class="avatar-img" src="profile.jpg" alt="User Avatar">
                        </div>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end pt-0">
                        <div class="dropdown-header bg-body-tertiary text-body-secondary fw-semibold rounded-top mb-2">Account</div>
                        <a class="dropdown-item" href="logout.php">
                            <svg class="icon me-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                <path fill="var(--ci-primary-color, currentcolor)" d="M77.155 272.034H351.75v-32.001H77.155l75.053-75.053v-.001l-22.628-22.626-113.681 113.68.001.001h-.001L129.58 369.715l22.628-22.627v-.001z" class="ci-primary" />
                                <path fill="var(--ci-primary-color, currentcolor)" d="M160 16v32h304v416H160v32h336V16z" class="ci-primary" />
                            </svg>
                            Logout
                        </a>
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

                <!-- Stats -->
                <div class="row mb-5">
                    <div class="col-md-5">
                        <div class="card text-center border-primary">
                            <div class="card-body">
                                <h3 class="text-primary"><?= $total_courses ?></h3>
                                <p class="text-muted">Assigned Courses</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="card text-center border-success">
                            <div class="card-body">
                                <h3 class="text-success"><?= $total_slots ?></h3>
                                <p class="text-muted">Timetable Slots</p>
                            </div>
                        </div>
                    </div>
                    
                </div>

                <!-- Assigned Courses -->
                <h4>My Assigned Courses</h4>
                <?php if ($my_courses->num_rows == 0): ?>
                    <p class="text-muted mb-4">No courses assigned yet. Ask your admin to assign courses.</p>
                <?php else: ?>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered table-hover">
                        <thead class="table-light">
                            <tr><th>Code</th><th>Course Name</th><th>Class</th></tr>
                        </thead>
                        <tbody>
                            <?php $my_courses->data_seek(0); while ($c = $my_courses->fetch_assoc()): ?>
                            <tr>
                                <td><span class="course-chip"><?= htmlspecialchars($c['course_code']) ?></span></td>
                                <td><?= htmlspecialchars($c['course_name']) ?></td>
                                <td><?= htmlspecialchars($c['course_class']) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <!-- Timetable / Schedule -->
                <h4>Weekly Timetable</h4>
                <form method="GET" class="row g-2 align-items-center mb-3">
                    <div class="col-auto">
                        <select class="form-select" name="course" onchange="this.form.submit()">
                            <option value="">All Courses</option>
                            <?php $my_courses->data_seek(0); while ($c = $my_courses->fetch_assoc()): ?>
                                <option value="<?= $c['id'] ?>" <?= ($filter_course == $c['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['course_code'] . ' — ' . $c['course_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <?php if ($filter_course): ?>
                        <div class="col-auto">
                            <a href="lecturer_session.php" class="btn btn-secondary">Clear</a>
                        </div>
                    <?php endif; ?>
                </form>

                <?php if ($schedule->num_rows == 0): ?>
                    <div class="no-data">No timetable slots found for your courses.</div>
                <?php else: ?>
                <div class="table-responsive">
                        <table class="table table-striped table-hover data-table">
                            <thead class="table-dark">
                                <tr>
                                    <th>Day</th>
                                    <th>Start</th>
                                    <th>End</th>
                                    <th>Venue</th>
                                    <th>Course</th>
                                    <th>Total Registered Students</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($slot = $schedule->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($slot['day']) ?></td>
                                    <td><?= date('g:i A', strtotime($slot['start_time'])) ?></td>
                                    <td><?= date('g:i A', strtotime($slot['end_time'])) ?></td>
                                    <td><?= htmlspecialchars($slot['venue']) ?></td>
                                    <td>
                                        <span class="course-chip"><?= htmlspecialchars($slot['course_code']) ?></span>
                                        <?= htmlspecialchars($slot['course_name']) ?> (<?= htmlspecialchars($slot['course_class']) ?>)
                                    </td>
                                    <td><?= $slot['total_registered'] ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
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