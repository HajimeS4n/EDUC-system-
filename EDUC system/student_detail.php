<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['lecturer', 'admin'])) {
    header("Location: login.php"); exit();
}

$student = null;
$student_courses = null;

if (isset($_GET['id'])) {
    $studID = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND role = 'student'");
    $stmt->bind_param("i", $studID);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $student = $result->fetch_assoc();
        $student_courses = $conn->query("
            SELECT c.course_code, c.course_name, c.course_credit, c.course_class, r.created_at AS registered_at
            FROM registrations r
            JOIN courses c ON r.course_id = c.id
            WHERE r.user_id = $studID
            ORDER BY c.course_code
        ");
    }
    $stmt->close();
}

$page_title = "Student Detail";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="./">
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>EDUC - Student Detail</title>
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
        /* ONLY CHANGE: center the wrapper */
        .detail-wrapper {
            max-width: 1000px;
            margin: 0 auto;       /* this centers it */
        }
        /* Everything else is exactly as you originally had */
        .detail-card {
            background: rgba(255,255,255,0.65);
            border: 10px solid rgba(255,255,255,0.5);
            border-radius: 24px;
            padding: 32px;
            margin-bottom: 24px;
            border-bottom: 10px solid rgba(139,92,246,0.2);
        }
        .avatar {
            width: 72px; height: 72px;
            background: linear-gradient(135deg,#8b5cf6,#ec4899);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 28px; font-weight: 700; color: #fff;
            margin-bottom: 18px;
        }
        .student-name { font-size: 22px; font-weight: 700; color: #7c3aed; margin-bottom: 4px; }
        .student-role {
            display: inline-block; padding: 3px 12px; border-radius: 20px;
            background: rgba(139,92,246,0.1); border: 1px solid rgba(139,92,246,0.3);
            font-size: 11px; font-weight: 700; color: #7c3aed;
            text-transform: uppercase; letter-spacing: 1px; margin-bottom: 24px;
        }
        .info-grid { display:grid; grid-template-columns: repeat(2, 1fr); gap:20px; margin-bottom:8px; }
        .info-item { display: flex; flex-direction: column; gap: 8px; min-height:120px; }
        .info-label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; }
        .info-value {
            font-size: 14px; font-weight: 600; color: #334155;
            padding: 10px 14px; background: rgb(255, 255, 255);
            border: 1px solid rgb(255, 255, 255); border-radius: 12px; flex:1;
        }
        .info-value.empty { color: #cbd5e1; font-style: italic; }
        .course-chip { display: inline-block; padding: 4px 12px; border-radius: 20px; background: rgba(139,92,246,0.12); border: 1px solid rgba(139,92,246,0.3); font-size: 12px; font-weight: 700; color: #7c3aed; }
        .back-btn { width: auto; padding: 10px 22px; background: linear-gradient(135deg,#64748b,#475569); color: #fff; border: none; border-radius: 12px; cursor: pointer; margin-bottom: 24px; text-decoration: none; display: inline-block; }
        .back-btn:hover { box-shadow: 0 6px 16px rgba(100,116,139,0.3); color: #fff; }
        .not-found { text-align: center; padding: 60px 20px; color: #94a3b8; font-size: 15px; }
    </style>
</head>
<body>

<!-- SIDEBAR (exactly as before) -->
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
            <li class="nav-item"><a class="nav-link" href="student_manage.php">Manage Students</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_courses.php">Manage Courses</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_lecturers.php">Manage Lecturers</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_session.php">Manage Sessions</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_registration.php">Manage Registrations</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_department.php">Manage Departments</a></li>
            <li class="nav-item"><a class="nav-link" href="report.php">MyReport</a></li>
        <?php elseif ($_SESSION['role'] === 'lecturer'): ?>
            <li class="nav-item"><a class="nav-link" href="lecturer_session.php">Class Sessions</a></li>
            <li class="nav-item"><a class="nav-link" href="lecturer_student.php">Student List</a></li>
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
                    <li class="breadcrumb-item"><a href="lecturer_student.php">Student List</a></li>
                    <li class="breadcrumb-item active"><span><?= $page_title ?></span></li>
                </ol>
            </nav>
        </div>
    </header>

    <div class="body flex-grow-1">
        <div class="container-lg px-4">
            <div class="content">

                <a href="lecturer_student.php" class="back-btn">← Back to List</a>
                <h2>Student Detail</h2>

                <?php if (!$student): ?>
                    <div class="not-found"><?= isset($_GET['id']) ? 'Student not found.' : 'No student ID provided.' ?></div>
                <?php else: ?>
                <div class="detail-wrapper">
                    <div class="detail-card">
                        <div class="avatar"><?= strtoupper(substr($student['username'], 0, 1)) ?></div>
                        <div class="student-name"><?= htmlspecialchars($student['username']) ?></div>
                        <div class="student-role">Student</div>
                        <div class="info-grid">
                            <div class="info-item"><span class="info-label">Student ID</span><span class="info-value"><?= $student['id'] ?></span></div>
                            <div class="info-item"><span class="info-label">Username</span><span class="info-value"><?= htmlspecialchars($student['username']) ?></span></div>
                            <div class="info-item"><span class="info-label">Full Name</span><span class="info-value"><?= htmlspecialchars($student['full_name'] ?? '') ?></span></div>
                            <div class="info-item"><span class="info-label">Email</span><span class="info-value <?= empty($student['email']) ? 'empty' : '' ?>"><?= !empty($student['email']) ? htmlspecialchars($student['email']) : 'Not provided' ?></span></div>
                            <div class="info-item"><span class="info-label">Phone</span><span class="info-value <?= empty($student['phone']) ? 'empty' : '' ?>"><?= !empty($student['phone']) ? htmlspecialchars($student['phone']) : 'Not provided' ?></span></div>
                            <div class="info-item"><span class="info-label">IC Number</span><span class="info-value <?= empty($student['ic_number']) ? 'empty' : '' ?>"><?= !empty($student['ic_number']) ? htmlspecialchars($student['ic_number']) : 'Not provided' ?></span></div>
                            <div class="info-item"><span class="info-label">Address</span><span class="info-value <?= empty($student['address']) ? 'empty' : '' ?>"><?= !empty($student['address']) ? htmlspecialchars($student['address']) : 'Not provided' ?></span></div>
                        </div>
                    </div>

                    <div class="detail-card">
                        <h3 style="margin-bottom:16px;">Enrolled Courses <span style="font-size:13px;color:#94a3b8;font-weight:500;margin-left:8px;">(<?= $student_courses->num_rows ?> course<?= $student_courses->num_rows != 1 ? 's' : '' ?>)</span></h3>
                        <?php if ($student_courses->num_rows == 0): ?>
                            <p style="color:#94a3b8;font-size:14px;">Not enrolled in any courses yet.</p>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr><th>#</th><th>Code</th><th>Course Name</th><th>Credits</th><th>Class</th><th>Registered On</th></tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; while ($c = $student_courses->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><span class="course-chip"><?= htmlspecialchars($c['course_code']) ?></span></td>
                                        <td><?= htmlspecialchars($c['course_name']) ?></td>
                                        <td><?= (int)$c['course_credit'] ?></td>
                                        <td><?= htmlspecialchars($c['course_class']) ?></td>
                                        <td><?= date('d M Y', strtotime($c['registered_at'])) ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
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