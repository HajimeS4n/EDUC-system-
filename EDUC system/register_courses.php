<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$uname = $conn->real_escape_string($_SESSION['username']);

$user_q = $conn->query("SELECT id FROM users WHERE username = '$uname'");
if ($user_q->num_rows == 0) {
    header("Location: logout.php");
    exit();
}

$user = $user_q->fetch_assoc();
$user_id = $user['id'];

// ---------- REGISTER SINGLE COURSE ----------
if (isset($_POST['register_single'])) {
    $cid = (int)$_POST['course_id'];

    $reg_courses = [];
    $reg_q = $conn->query("SELECT course_id FROM registrations WHERE user_id = $user_id");
    while ($r = $reg_q->fetch_assoc()) $reg_courses[] = $r['course_id'];

    if (in_array($cid, $reg_courses)) {
        header("Location: register_courses.php?already=1");
        exit();
    }

    $quota_q = $conn->query("SELECT course_kuota FROM courses WHERE id = $cid");
    $quota_row = $quota_q->fetch_assoc();
    $quota = $quota_row['course_kuota'] ?? 0;
    $count_q = $conn->query("SELECT COUNT(*) AS total FROM registrations WHERE course_id = $cid");
    $count_row = $count_q->fetch_assoc();
    $enrolled = $count_row['total'];

    if ($enrolled >= $quota) {
        header("Location: register_courses.php?full=1");
        exit();
    }

    $new_course_code = '';
    $code_q = $conn->query("SELECT course_code FROM courses WHERE id = $cid");
    if ($code_q && $code_q->num_rows > 0) {
        $new_course_code = $code_q->fetch_assoc()['course_code'];
    }

    $existing_slots = [];
    if (!empty($reg_courses)) {
        $rids = implode(',', array_map('intval', $reg_courses));
        $slot_q = $conn->query("
            SELECT ct.day, ct.start_time, ct.end_time, ct.course_id, c.course_code
            FROM course_timetable ct
            JOIN courses c ON ct.course_id = c.id
            WHERE ct.course_id IN ($rids)
        ");
        while ($s = $slot_q->fetch_assoc()) {
            $existing_slots[] = [
                'course_id'   => $s['course_id'],
                'course_code' => $s['course_code'],
                'day'         => $s['day'],
                'start'       => $s['start_time'],
                'end'         => $s['end_time']
            ];
        }
    }

    $new_slots = [];
    $slot_q = $conn->query("SELECT day, start_time, end_time FROM course_timetable WHERE course_id = $cid");
    while ($ns = $slot_q->fetch_assoc()) {
        $new_slots[] = $ns;
    }

    if (empty($new_slots)) {
        $clash_msg = htmlspecialchars($new_course_code) . ' has no schedule defined yet. Please ask your administrator to add timetable slots first.';
        header("Location: register_courses.php?clash=" . urlencode($clash_msg));
        exit();
    }

    // Clash detection
    $clash_details = [];
    foreach ($new_slots as $ns) {
        $new_day = strtolower(trim($ns['day']));
        $new_start = strtotime($ns['start_time']);
        $new_end   = strtotime($ns['end_time']);

        foreach ($existing_slots as $es) {
            $old_day = strtolower(trim($es['day']));
            $old_start = strtotime($es['start']);
            $old_end   = strtotime($es['end']);

            if ($new_day == $old_day && $new_start < $old_end && $new_end > $old_start) {
                $clash_details[] =
                    $es['course_code'] .
                    " (" .
                    ucfirst($old_day) .
                    " " .
                    date("g:i A", $old_start) .
                    " - " .
                    date("g:i A", $old_end) .
                    ")";
            }
        }
    }

    if (!empty($clash_details)) {
        $msg = $new_course_code .
               " cannot be registered because it clashes with: " .
               implode("<br>", $clash_details);
        header("Location: register_courses.php?clash=" . urlencode($msg));
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO registrations (user_id, course_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $cid);
    $stmt->execute();
    $stmt->close();

    header("Location: register_courses.php?success=1");
    exit();
}

// ---------- DROP COURSE ----------
if (isset($_POST['drop_course'])) {
    $cid = (int)$_POST['course_id'];
    $stmt = $conn->prepare("DELETE FROM registrations WHERE user_id = ? AND course_id = ?");
    $stmt->bind_param("ii", $user_id, $cid);
    $stmt->execute();
    $stmt->close();
    header("Location: register_courses.php?dropped=1");
    exit();
}

// ---------- FETCH DATA ----------
$courses = $conn->query("SELECT * FROM courses ORDER BY course_code ASC");

$registered = [];
$reg_q = $conn->query("SELECT course_id FROM registrations WHERE user_id = $user_id");
while ($r = $reg_q->fetch_assoc()) $registered[] = $r['course_id'];

$quota_counts = [];
$count_q = $conn->query("SELECT course_id, COUNT(*) AS total FROM registrations GROUP BY course_id");
while ($row = $count_q->fetch_assoc()) $quota_counts[$row['course_id']] = $row['total'];

// ---------- STATS (only total courses and total registered students) ----------
$total_courses = $courses->num_rows;
$total_registered_students = array_sum($quota_counts); // sum of all enrollments across all courses

$page_title = "Registration Courses";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="./">
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>EDUC - Registeration Courses</title>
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
        .quota-bar-wrap { display:block; height:6px; background:#e2e8f0; border-radius:10px; margin-top:3px; }
        .quota-bar { height:6px; background:#22c55e; border-radius:10px; display:block; }
        .quota-bar.full { background:#ef4444; }
        .status-reg { color:#22c55e; font-weight:600; }
        .status-full { color:#ef4444; font-weight:600; }
        .status-open { color:#3b82f6; font-weight:600; }
        .btn-drop { background:#ef4444; color:#fff; border:none; padding:4px 10px; border-radius:6px; cursor:pointer; font-size:0.8rem; }
        .btn-register { background:#10b981; color:#fff; border:none; padding:4px 10px; border-radius:6px; cursor:pointer; font-size:0.8rem; }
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
    </style>
</head>
<body>

<!-- SIDEBAR ("E" logo, student version) -->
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
        <li class="nav-item"><a class="nav-link" href="dashboard.php?page=courses">My Courses</a></li>
        <li class="nav-item"><a class="nav-link active" href="register_courses.php"> Registration Courses</a></li>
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
                            <img class="avatar-img" src="profile.jpg" alt="User Avatar">
                        </div>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end pt-0">
                        <div class="dropdown-header bg-body-tertiary text-body-secondary fw-semibold rounded-top mb-2">Account</div>
                        <a class="dropdown-item" href="dashboard.php?page=profile">Profile</a>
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

                <!-- Status messages -->
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success">Course registered successfully!</div>
                <?php endif; ?>
                <?php if (isset($_GET['dropped'])): ?>
                    <div class="alert alert-warning">Course dropped successfully.</div>
                <?php endif; ?>
                <?php if (isset($_GET['clash'])): ?>
                    <div class="alert alert-danger">
                        <strong>Registration conflict:</strong><br>
                        <?= htmlspecialchars($_GET['clash']) ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($_GET['already'])): ?>
                    <div class="alert alert-info">You are already registered for this course.</div>
                <?php endif; ?>
                <?php if (isset($_GET['full'])): ?>
                    <div class="alert alert-danger">This course is full.</div>
                <?php endif; ?>

                <!-- ========== STATS CARDS ========== -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <div class="card stat-card border-primary">
                            <div class="card-body">
                                <div class="stat-number text-primary"><?= $total_courses ?></div>
                                <div class="stat-label">📚 Total Courses Offered</div>
                                <div class="stat-sub">All available courses</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card stat-card border-success">
                            <div class="card-body">
                                <div class="stat-number text-success"><?= $total_registered_students ?></div>
                                <div class="stat-label">👥 Total Registered Students</div>
                                <div class="stat-sub">In all courses</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========== COURSES TABLE ========== -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Code</th>
                                <th>Course Name</th>
                                <th>Credit</th>
                                <th>Class</th>
                                <th>Quota</th>
                                <th>Enrolled</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Reset the courses pointer because we already used $courses->num_rows
                            $courses->data_seek(0);
                            while ($c = $courses->fetch_assoc()):
                                $cid = $c['id'];
                                $isReg = in_array($cid, $registered);
                                $enrolled = $quota_counts[$cid] ?? 0;
                                $quota = $c['course_kuota'];
                                $isFull = $enrolled >= $quota;
                                $pct = $quota > 0 ? min(100, round(($enrolled / $quota) * 100)) : 0;
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($c['course_code']) ?></td>
                                <td><?= htmlspecialchars($c['course_name']) ?></td>
                                <td><?= (int)$c['course_credit'] ?></td>
                                <td><?= htmlspecialchars($c['course_class']) ?></td>
                                <td><?= (int)$quota ?></td>
                                <td>
                                    <?= $enrolled ?> / <?= $quota ?>
                                    <span class="quota-bar-wrap">
                                        <span class="quota-bar <?= $isFull ? 'full' : '' ?>" style="width:<?= $pct ?>%"></span>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($isReg): ?>
                                        <span class="status-reg">Registered</span>
                                    <?php elseif ($isFull): ?>
                                        <span class="status-full">Full</span>
                                    <?php else: ?>
                                        <span class="status-open">Open</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isReg): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="course_id" value="<?= $cid ?>">
                                            <button type="submit" name="drop_course" class="btn-drop">Drop</button>
                                        </form>
                                    <?php elseif (!$isFull): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="course_id" value="<?= $cid ?>">
                                            <button type="submit" name="register_single" class="btn-register">Register</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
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