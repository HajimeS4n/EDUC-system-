<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Assign course to lecturer
if (isset($_POST['assign'])) {
    $lid = (int)$_POST['lecturer_id'];
    $cid = (int)$_POST['course_id'];
    $conn->query("INSERT IGNORE INTO lecturer_courses (lecturer_user_id, course_id) VALUES ($lid, $cid)");
    header("Location: manage_lecturers.php?status=assigned");
    exit();
}

// Remove assigned course
if (isset($_GET['remove'])) {
    $lid = (int)$_GET['lid'];
    $cid = (int)$_GET['cid'];
    $conn->query("DELETE FROM lecturer_courses WHERE lecturer_user_id=$lid AND course_id=$cid");
    header("Location: manage_lecturers.php?status=removed");
    exit();
}

$lecturers = $conn->query("SELECT id, username, email FROM users WHERE role='lecturer' ORDER BY username");
$courses   = $conn->query("SELECT id, course_code, course_name FROM courses ORDER BY course_code");

$page_title = "Manage Lecturers";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="./">
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>EDUC - Manage Lecturers</title>
    <!-- Favicons (same as dashboard) -->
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
        .lecturer-card {
            background: var(--cui-card-bg, #fff);
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 0 2rem rgba(0,0,0,0.08);
        }
        .lecturer-name {
            font-size: 1.15rem;
            font-weight: 700;
            color: #7c3aed;
            margin-bottom: 1rem;
        }
        .assign-row {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-bottom: 1rem;
        }
        .assign-row select {
            flex: 1;
        }
        .assign-btn {
            white-space: nowrap;
        }
        .chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            background: rgba(139, 92, 246, 0.12);
            border: 1px solid rgba(139, 92, 246, 0.3);
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #7c3aed;
            margin: 3px;
        }
        .chip a {
            color: #ef4444;
            text-decoration: none;
            font-weight: 800;
            font-size: 1rem;
            line-height: 1;
        }
        .chip a:hover {
            color: #b91c1c;
        }
        .no-courses {
            font-size: 0.85rem;
            color: #94a3b8;
            font-style: italic;
        }
    </style>
</head>
<body>

<!-- SIDEBAR ("E" logo, consistent with all pages) -->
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

        <?php if ($_SESSION['role'] === 'admin'): ?>
            <li class="nav-item"><a class="nav-link" href="manage_student.php">Manage Students</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_courses.php">Manage Courses</a></li>
            <li class="nav-item"><a class="nav-link active" href="manage_lecturers.php">Manage Lecturers</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_session.php">Manage Sessions</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_registration.php">Manage Registrations</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_department.php">Manage Departments</a></li>
            <li class="nav-item"><a class="nav-link" href="report.php">MyReport</a></li>
             <li class="nav-item"><a class="nav-link" href="reset_password.php">Reset Password</a></li>
        <?php endif; ?>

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

                <!-- Status messages -->
                <?php if (isset($_GET['status'])): ?>
                    <?php $status = $_GET['status']; ?>
                    <div class="alert alert-<?= $status === 'assigned' ? 'success' : 'warning' ?>">
                        <?= $status === 'assigned' ? 'Course assigned successfully.' : 'Assignment removed.' ?>
                    </div>
                <?php endif; ?>

                <div class="card mb-4">
                    <div class="card-header"><strong>All Lecturers</strong></div>
                    <div class="card-body">
                        <?php if ($lecturers->num_rows == 0): ?>
                            <p class="text-muted">No lecturers found. Register a user with role "Lecturer" first.</p>
                        <?php endif; ?>

                        <?php while ($l = $lecturers->fetch_assoc()): ?>
                        <div class="lecturer-card">
                            <div class="lecturer-name">
                                👤 <?= htmlspecialchars($l['username']) ?>
                                <span style="font-size:0.8rem; color:#94a3b8; font-weight:500; margin-left:0.5rem;">
                                    <?= htmlspecialchars($l['email'] ?? '') ?>
                                </span>
                            </div>

                            <!-- Assign form -->
                            <form method="POST" class="assign-row">
                                <input type="hidden" name="lecturer_id" value="<?= $l['id'] ?>">
                                <select class="form-select" name="course_id" required>
                                    <option value="">-- Assign a course --</option>
                                    <?php $courses->data_seek(0); while ($c = $courses->fetch_assoc()): ?>
                                        <option value="<?= $c['id'] ?>">
                                            <?= htmlspecialchars($c['course_code'] . ' — ' . $c['course_name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                                <button type="submit" name="assign" class="btn btn-primary assign-btn">Assign</button>
                            </form>

                            <!-- Assigned courses chips -->
                            <div>
                                <?php
                                $assigned = $conn->query("
                                    SELECT c.id, c.course_code, c.course_name
                                    FROM lecturer_courses lc
                                    JOIN courses c ON lc.course_id = c.id
                                    WHERE lc.lecturer_user_id = {$l['id']}
                                    ORDER BY c.course_code
                                ");
                                if ($assigned->num_rows == 0):
                                ?>
                                    <span class="no-courses">No courses assigned yet.</span>
                                <?php else: while ($ac = $assigned->fetch_assoc()): ?>
                                    <span class="chip">
                                        <?= htmlspecialchars($ac['course_code']) ?>
                                        <a href="manage_lecturers.php?remove=1&lid=<?= $l['id'] ?>&cid=<?= $ac['id'] ?>"
                                           title="Remove" onclick="return confirm('Remove this course?')">×</a>
                                    </span>
                                <?php endwhile; endif; ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>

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