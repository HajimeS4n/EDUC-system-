<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$role     = $_SESSION['role'];
$page     = isset($_GET['page']) ? $_GET['page'] : 'home';

$query = $conn->query("
    SELECT 
        id,
        username,
        full_name,
        email,
        phone,
        ic_number,
        address,
        role
    FROM users
    WHERE username='$username'
");
$user_data = $query->fetch_assoc();

if (isset($_POST['update_profile'])) {
    $new_username = mysqli_real_escape_string($conn, $_POST['new_username']);
    $full_name    = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email        = mysqli_real_escape_string($conn, $_POST['email']);
    $phone        = mysqli_real_escape_string($conn, $_POST['phone']);
    $ic_number    = mysqli_real_escape_string($conn, $_POST['ic_number']);
    $address      = mysqli_real_escape_string($conn, $_POST['address']);

    $update = "
        UPDATE users 
        SET 
            username   = '$new_username',
            full_name  = '$full_name',
            email      = '$email',
            phone      = '$phone',
            ic_number  = '$ic_number',
            address    = '$address'
        WHERE username='$username'
    ";
    mysqli_query($conn, $update);
    $_SESSION['username'] = $new_username;
    header("Location: dashboard.php?page=profile&status=success");
    exit();
}

// ---------- DASHBOARD STATS (only for admin) ----------
if ($role === 'admin') {
    $stats = [
        'students'     => $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='student'")->fetch_assoc()['c'],
        'lecturers'    => $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='lecturer'")->fetch_assoc()['c'],
        'courses'      => $conn->query("SELECT COUNT(*) AS c FROM courses")->fetch_assoc()['c'],
        'sessions'     => $conn->query("SELECT COUNT(*) AS c FROM class_sessions")->fetch_assoc()['c'],
        'reg_total'    => $conn->query("SELECT COUNT(*) AS c FROM registrations")->fetch_assoc()['c'],
        'reg_pending'  => $conn->query("SELECT COUNT(*) AS c FROM registrations WHERE status='pending'")->fetch_assoc()['c'],
        'reg_approved' => $conn->query("SELECT COUNT(*) AS c FROM registrations WHERE status='approved'")->fetch_assoc()['c'],
        'reg_rejected' => $conn->query("SELECT COUNT(*) AS c FROM registrations WHERE status='rejected'")->fetch_assoc()['c'],
    ];
}

// ---------- FETCH COURSES WITH ASSIGNED LECTURER FULL NAMES ----------
$courses_list = $conn->query("
    SELECT c.course_code, c.course_name,
           GROUP_CONCAT(u.full_name SEPARATOR ', ') AS lecturers
    FROM courses c
    LEFT JOIN lecturer_courses lc ON c.id = lc.course_id
    LEFT JOIN users u ON lc.lecturer_user_id = u.id
    GROUP BY c.id, c.course_code, c.course_name
    ORDER BY c.course_code
");

// ─── STUDENT STATS (computed for student role) ──────────────
$student_stats = [];
if ($role === 'student') {
    $student_id = $user_data['id'];

    // Registered courses count
    $reg_count = $conn->query("
        SELECT COUNT(DISTINCT course_id) AS c 
        FROM registrations 
        WHERE user_id = $student_id
    ")->fetch_assoc()['c'];

    // Total credits
    $total_credits = $conn->query("
        SELECT SUM(c.course_credit) AS total
        FROM registrations r
        JOIN courses c ON r.course_id = c.id
        WHERE r.user_id = $student_id
    ")->fetch_assoc()['total'] ?? 0;

    // Available courses: not registered, quota not full
    $available = $conn->query("
        SELECT COUNT(*) AS c
        FROM courses c
        LEFT JOIN registrations r ON r.course_id = c.id AND r.user_id = $student_id
        LEFT JOIN (
            SELECT course_id, COUNT(*) AS enrolled 
            FROM registrations 
            GROUP BY course_id
        ) e ON e.course_id = c.id
        WHERE r.user_id IS NULL 
          AND c.course_kuota > IFNULL(e.enrolled, 0)
    ")->fetch_assoc()['c'];

    $student_stats = [
        'registered' => $reg_count,
        'available'  => $available,
        'credits'    => $total_credits,
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="./">
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <meta name="description" content="EDUC - Dashboard">
    <title>EDUC Dashboard</title>
    <!-- Favicons (same as before) -->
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
</head>
<body>

<!-- SIDEBAR (now with "E" logo) -->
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
            <a class="nav-link active" href="dashboard.php?page=home">
                <svg class="nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                    <path fill="var(--ci-primary-color, currentcolor)" d="M425.706 142.294A240 240 0 0 0 16 312v88h144v-32H48v-56c0-114.691 93.309-208 208-208s208 93.309 208 208v56H352v32h144v-88a238.43 238.43 0 0 0-70.294-169.706" class="ci-primary" />
                    <path fill="var(--ci-primary-color, currentcolor)" d="M80 264h32v32H80zm160-136h32v32h-32zm-104 40h32v32h-32zm264 96h32v32h-32zm-102.778 71.1 69.2-144.173-28.85-13.848-69.183 144.135a64.141 64.141 0 1 0 28.833 13.886M256 416a32 32 0 1 1 32-32 32.036 32.036 0 0 1-32 32" class="ci-primary" />
                </svg>
                Dashboard
            </a>
        </li>

        <li class="nav-title">EDUC System</li>

        <?php if ($role === 'admin'): ?>
            <li class="nav-item"><a class="nav-link" href="manage_student.php">Manage Students</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_courses.php">Manage Courses</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_lecturers.php">Manage Lecturers</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_session.php">Manage Sessions</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_registration.php">Manage Registrations</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_department.php">Manage Departments</a></li>
            <li class="nav-item"><a class="nav-link" href="report.php">My Report</a></li>
             <li class="nav-item"><a class="nav-link" href="reset_password.php">Reset Password</a></li>
        <?php elseif ($role === 'lecturer'): ?>
            <li class="nav-item"><a class="nav-link" href="lecturer_session.php">Class Sessions</a></li>
            <li class="nav-item"><a class="nav-link" href="lecturer_student.php">Student List</a></li>
            <li class="nav-item"><a class="nav-link" href="report_lecturer.php"> My Report</a></li>
        <?php elseif ($role === 'student'): ?>
            <li class="nav-item"><a class="nav-link" href="dashboard.php?page=courses">My Courses</a></li>
            <li class="nav-item"><a class="nav-link" href="register_courses.php"> Registration Courses</a></li>
            <li class="nav-item"><a class="nav-link" href="update_course.php">Registered Course</a></li>
            <li class="nav-item"><a class="nav-link" href="student_report.php">My Pdf </a></li>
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
                    <li class="breadcrumb-item active"><span><?= ucfirst($page) ?></span></li>
                </ol>
            </nav>
        </div>
    </header>

    <div class="body flex-grow-1">
        <div class="container-lg px-4">
            <div class="content">

                <?php if ($page === 'home'): ?>
                    <h2>Welcome To EDUC System</h2>
                    <div class="home-box mb-4">
                        <h6><?= htmlspecialchars($user_data['full_name'] ?: $username) ?></h6>
                        <p><strong><?= strtoupper($user_data['role']) ?></strong></p>
                    </div>

                    <?php if ($role === 'student'): ?>
                    <div class="row mb-4">
                        <div class="col-md-4 mb-3">
                            <div class="card border-primary">
                                <div class="card-body text-center">
                                    <h3 class="text-primary"><?= $student_stats['registered'] ?></h3>
                                    <p class="text-muted">Registered Courses</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card border-success">
                                <div class="card-body text-center">
                                    <h3 class="text-success"><?= $student_stats['available'] ?></h3>
                                    <p class="text-muted">Available Courses</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card border-warning">
                                <div class="card-body text-center">
                                    <h3 class="text-warning"><?= $student_stats['credits'] ?></h3>
                                    <p class="text-muted">Total Credits</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- STUDENT TIMETABLE -->
                  <!-- STUDENT TIMETABLE -->
                    <?php if ($role === 'student'): 
                        $student_id = $user_data['id'];
                        $tt_q = $conn->query("
                            SELECT ct.day, ct.start_time, ct.end_time, ct.venue, c.course_code, c.course_name
                            FROM registrations r
                            JOIN course_timetable ct ON r.course_id = ct.course_id
                            JOIN courses c ON r.course_id = c.id
                            WHERE r.user_id = $student_id
                            AND r.status = 'approved'          -- only show approved courses
                            ORDER BY FIELD(ct.day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), ct.start_time
                        ");
                            ?>
                        <h5>📅 My Weekly Timetable</h5>
                        <?php if ($tt_q->num_rows > 0): ?>
                            <div class="table-responsive mb-4">
                                <table class="table table-bordered table-sm">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Day</th>
                                            <th>Start</th>
                                            <th>End</th>
                                            <th>Venue</th>
                                            <th>Course</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($slot = $tt_q->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($slot['day']) ?></td>
                                            <td><?= date('g:i A', strtotime($slot['start_time'])) ?></td>
                                            <td><?= date('g:i A', strtotime($slot['end_time'])) ?></td>
                                            <td><?= htmlspecialchars($slot['venue']) ?></td>
                                            <td><?= htmlspecialchars($slot['course_code'] . ' - ' . $slot['course_name']) ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No timetable available – you haven't registered for any courses yet, or no schedule is defined.</p>
                        <?php endif; ?>
                    <?php endif; ?>

                    <!-- LECTURER GRAPH -->
                    <?php if ($role === 'lecturer'): 
                        $lecturer_id = $user_data['id'];
                        $lec_courses = $conn->query("
                            SELECT c.id, c.course_code, c.course_name,
                                   COALESCE(sd.students,0) AS students,
                                   COALESCE(se.upcoming,0) AS upcoming_sessions
                            FROM courses c
                            JOIN lecturer_courses lc ON c.id = lc.course_id
                            LEFT JOIN (
                                SELECT r.course_id, COUNT(DISTINCT r.user_id) AS students
                                FROM registrations r
                                GROUP BY r.course_id
                            ) sd ON c.id = sd.course_id
                            LEFT JOIN (
                                SELECT cs.course_id, COUNT(*) AS upcoming
                                FROM class_sessions cs
                                WHERE cs.session_date >= CURDATE()
                                GROUP BY cs.course_id
                            ) se ON c.id = se.course_id
                            WHERE lc.lecturer_user_id = $lecturer_id
                            ORDER BY c.course_code
                        ");

                        $labels = [];
                        $students_data = [];
                        $sessions_data = [];
                        while ($row = $lec_courses->fetch_assoc()) {
                            $labels[] = $row['course_code'];
                            $students_data[] = (int)$row['students'];
                            $sessions_data[] = (int)$row['upcoming_sessions'];
                        }

                        if (!empty($labels)):
                    ?>
                        <h5>📊 Course Overview</h5>
                    <div class="row mb-4">
                         <div class="col-md-5">
                        <div class="card text-center border-info">
                            <div class="card-body">
                                <h3 class="text-info"><?= htmlspecialchars($_SESSION['username']) ?></h3>
                                <p class="text-muted">Logged in as</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-5">
                            <div class="total courses card text-center border-primary">
                                <div class="card-body">
                                    <h3 class="text-primary"><?= count($labels) ?></h3>
                                    <p class="text-muted">Total Courses Assigned</p>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-4">
                            <div class="card-body">
                                <canvas id="lecturerChart" width="200" height="120"></canvas>
                            </div>
                        </div>
                        <script>
                        document.addEventListener('DOMContentLoaded', function () {
                            var ctx = document.getElementById('lecturerChart').getContext('2d');
                            new Chart(ctx, {
                                type: 'bar',
                                data: {
                                    labels: <?= json_encode($labels) ?>,
                                    datasets: [
                                        {
                                            label: 'Students',
                                            data: <?= json_encode($students_data) ?>,
                                            backgroundColor: 'rgba(139, 92, 246, 0.7)',
                                            borderColor: '#7c3aed',
                                            borderWidth: 1
                                        },
                                        {
                                            label: 'Upcoming Sessions',
                                            data: <?= json_encode($sessions_data) ?>,
                                            backgroundColor: 'rgba(14, 165, 233, 0.7)',
                                            borderColor: '#0ea5e9',
                                            borderWidth: 1
                                        }
                                    ]
                                },
                                options: {
                                    responsive: true,
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            ticks: {
                                                stepSize: 1
                                            }
                                        }
                                    }
                                }
                            });
                        });
                        </script>
                    <?php else: ?>
                        <p class="text-muted">No courses assigned yet. Contact your administrator.</p>
                    <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($role === 'admin'): ?>
                        <!-- Stats Cards (ADMIN ONLY) -->
                        <div class="row mb-4">
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="card border-primary">
                                    <div class="card-body text-center">
                                        <h3 class="text-primary"><?= $stats['students'] ?></h3>
                                        <p class="text-muted">Students</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="card border-success">
                                    <div class="card-body text-center">
                                        <h3 class="text-success"><?= $stats['lecturers'] ?></h3>
                                        <p class="text-muted">Lecturers</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="card border-warning">
                                    <div class="card-body text-center">
                                        <h3 class="text-warning"><?= $stats['courses'] ?></h3>
                                        <p class="text-muted">Courses</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="card border-info">
                                    <div class="card-body text-center">
                                        <h3 class="text-info"><?= $stats['sessions'] ?></h3>
                                        <p class="text-muted">Sessions</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Registration Status Chart (ADMIN ONLY) -->
                        <?php if ($stats['reg_total'] > 0): ?>
                        <div class="card mb-4">
                            <div class="card-header"><strong>Registration Status</strong></div>
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <canvas id="registrationChart" width="400" height="300"></canvas>
                                    </div>
                                    <div class="col-md-4">
                                        <ul class="list-unstyled">
                                            <li class="mb-2"><span class="badge bg-warning">Pending</span> <?= $stats['reg_pending'] ?> (<?= $stats['reg_total'] ? round(($stats['reg_pending']/$stats['reg_total'])*100) : 0 ?>%)</li>
                                            <li class="mb-2"><span class="badge bg-success">Approved</span> <?= $stats['reg_approved'] ?> (<?= $stats['reg_total'] ? round(($stats['reg_approved']/$stats['reg_total'])*100) : 0 ?>%)</li>
                                            <li class="mb-2"><span class="badge bg-danger">Rejected</span> <?= $stats['reg_rejected'] ?> (<?= $stats['reg_total'] ? round(($stats['reg_rejected']/$stats['reg_total'])*100) : 0 ?>%)</li>
                                        </ul>
                                        <p class="text-muted">Total Registrations: <?= $stats['reg_total'] ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>

                <?php elseif ($page === 'courses'): ?>
                    <h3>Courses</h3>
                    <?php if ($courses_list->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Course Code</th>
                                    <th>Course Name</th>
                                    <th>Assigned Lecturer(s)</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; while ($c = $courses_list->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($c['course_code']) ?></td>
                                    <td><?= htmlspecialchars($c['course_name']) ?></td>
                                    <td><?= htmlspecialchars($c['lecturers'] ?? '—') ?></td>
                                    <td>
                                        <a href="course_details.php?code=<?= urlencode($c['course_code']) ?>" class="btn btn-sm btn-outline-primary">View</a>   
                                    </td>      
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                        <p>No courses found.</p>
                    <?php endif; ?>

                <?php elseif ($page === 'profile'): ?>
                    <div class="row justify-content-center">
                        <div class="col-lg-8">
                            <!-- Profile Card -->
                            <div class="card border-0 shadow-sm">
                                <!-- Card Header -->
                                <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar avatar-lg me-3" style="width:4rem;height:4rem;">
                                            <div class="avatar-img rounded-circle bg-primary d-flex align-items-center justify-content-center" style="width:100%;height:100%;">
                                                <span style="font-size:1.8rem;color:#fff;">
                                                    <?= strtoupper(substr($user_data['full_name'] ?? $user_data['username'], 0, 1)) ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div>
                                            <h5 class="mb-1"><?= htmlspecialchars($user_data['full_name'] ?: $username) ?></h5>
                                            <span class="text-muted">@<?= htmlspecialchars($user_data['username']) ?> · <?= ucfirst($user_data['role']) ?></span>
                                        </div>
                                    </div>
                                    <hr>
                                </div>

                                <!-- Card Body -->
                                <div class="card-body pt-0">
                                    <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
                                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                                            ✅ Profile updated successfully!
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>

                                    <form method="POST" class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Username</label>
                                            <input type="text" class="form-control" name="new_username" value="<?= htmlspecialchars($user_data['username']) ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Full Name</label>
                                            <input type="text" class="form-control" name="full_name" value="<?= htmlspecialchars($user_data['full_name'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Email Address</label>
                                            <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($user_data['email'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Phone Number</label>
                                            <input type="text" class="form-control" name="phone" placeholder="e.g. 012‑3456789" value="<?= htmlspecialchars($user_data['phone'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">IC Number</label>
                                            <input type="text" class="form-control" name="ic_number" placeholder="e.g. 990101‑14‑1234" value="<?= htmlspecialchars($user_data['ic_number'] ?? '') ?>">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-semibold">Home Address</label>
                                            <textarea class="form-control" name="address" rows="3" placeholder="Street, city, postcode, state"><?= htmlspecialchars($user_data['address'] ?? '') ?></textarea>
                                        </div>
                                        <div class="col-12 text-end">
                                            <button type="submit" name="update_profile" class="btn btn-primary px-4 py-2 rounded-pill">
                                                💾 Save Changes
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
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
<script>
<?php if ($page === 'home' && $role === 'admin' && isset($stats) && $stats['reg_total'] > 0): ?>
document.addEventListener('DOMContentLoaded', function () {
    var ctx = document.getElementById('registrationChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Pending', 'Approved', 'Rejected'],
            datasets: [{
                data: [
                    <?= $stats['reg_pending'] ?>,
                    <?= $stats['reg_approved'] ?>,
                    <?= $stats['reg_rejected'] ?>
                ],
                backgroundColor: [
                    'rgba(251, 191, 36, 0.7)',
                    'rgba(16, 185, 129, 0.7)',
                    'rgba(239, 68, 68, 0.7)'
                ],
                borderColor: [
                    '#fbbf24',
                    '#10b981',
                    '#ef4444'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
});
<?php endif; ?>
</script>
</body>
</html>