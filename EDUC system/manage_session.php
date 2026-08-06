<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');
include "sistem.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

/* =========================
   UNDO LAST SESSION
========================= */
if (isset($_GET['undo']) && isset($_SESSION['last_session_id'])) {
    $last_id = (int)$_SESSION['last_session_id'];
    $conn->query("DELETE FROM class_sessions WHERE id=$last_id");
    unset($_SESSION['last_session_id']);
    header("Location: manage_session.php?status=undone");
    exit();
}

/* =========================
   ADD SESSION
========================= */
if (isset($_POST['add_session'])) {
    $lecturer       = (int)$_POST['lecturer_user_id'];
    $course         = (int)$_POST['course_id'];
    $timetable_id   = (int)$_POST['course_timetable_id'];
    $subject        = trim($_POST['subject']);
    $date           = $_POST['session_date'];

    $slot = $conn->query("SELECT * FROM course_timetable WHERE id=$timetable_id")->fetch_assoc();
    $start    = $slot['start_time'];
    $end      = $slot['end_time'];
    $venue    = $slot['venue'];
    $duration = (int)((strtotime('1970-01-01 ' . $end) - strtotime('1970-01-01 ' . $start)) / 60);

    $stmt = $conn->prepare("
        INSERT INTO class_sessions
        (lecturer_user_id, course_id, course_timetable_id, subject,
         session_date, start_time, end_time, duration, venue)
        VALUES (?,?,?,?,?,?,?,?,?)
    ");
    $stmt->bind_param("iiissssis", $lecturer, $course, $timetable_id, $subject, $date, $start, $end, $duration, $venue);
    $stmt->execute();
    $new_id = $stmt->insert_id;
    $stmt->close();

    $_SESSION['last_session_id'] = $new_id;
    header("Location: manage_session.php?status=added");
    exit();
}

/* =========================
   UPDATE SESSION
========================= */
if (isset($_POST['update_session'])) {
    $id           = (int)$_POST['session_id'];
    $lecturer     = (int)$_POST['lecturer_user_id'];
    $course       = (int)$_POST['course_id'];
    $timetable_id = (int)$_POST['course_timetable_id'];
    $subject      = trim($_POST['subject']);
    $date         = $_POST['session_date'];
    $start        = $_POST['start_time'];
    $end          = $_POST['end_time'];
    $venue        = $_POST['venue'];

    $duration = (int)((strtotime('1970-01-01 ' . $end) - strtotime('1970-01-01 ' . $start)) / 60);

    if ($timetable_id > 0) {
        $stmt = $conn->prepare("
            UPDATE class_sessions
            SET lecturer_user_id = ?,
                course_id = ?,
                course_timetable_id = ?,
                subject = ?,
                session_date = ?,
                start_time = ?,
                end_time = ?,
                duration = ?,
                venue = ?
            WHERE id = ?
        ");
        $stmt->bind_param("iiissssisi", $lecturer, $course, $timetable_id, $subject, $date, $start, $end, $duration, $venue, $id);
    } else {
        $stmt = $conn->prepare("
            UPDATE class_sessions
            SET lecturer_user_id = ?,
                course_id = ?,
                course_timetable_id = NULL,
                subject = ?,
                session_date = ?,
                start_time = ?,
                end_time = ?,
                duration = ?,
                venue = ?
            WHERE id = ?
        ");
        $stmt->bind_param("iissssisi", $lecturer, $course, $subject, $date, $start, $end, $duration, $venue, $id);
    }

    $stmt->execute();
    $stmt->close();

    header("Location: manage_session.php?status=updated");
    exit();
}

/* =========================
   DELETE SESSION
========================= */
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM class_sessions WHERE id=$id");
    header("Location: manage_session.php?status=deleted");
    exit();
}

/* =========================
   FILTERS
========================= */
$filter_lecturer = isset($_GET['lecturer']) ? (int)$_GET['lecturer'] : 0;
$filter_course   = isset($_GET['course']) ? (int)$_GET['course'] : 0;

$where = "WHERE 1=1";
if ($filter_lecturer) $where .= " AND cs.lecturer_user_id = $filter_lecturer";
if ($filter_course)   $where .= " AND cs.course_id = $filter_course";

/* =========================
   FETCH SESSIONS
========================= */
$sessions = $conn->query("
    SELECT cs.*,
           c.course_code,
           c.course_name,
           u.username AS lecturer_name,
           ct.day AS slot_day,
           ct.venue AS slot_venue
    FROM class_sessions cs
    JOIN courses c ON cs.course_id = c.id
    JOIN users u ON cs.lecturer_user_id = u.id
    LEFT JOIN course_timetable ct ON cs.course_timetable_id = ct.id
    $where
    ORDER BY cs.session_date DESC, cs.start_time DESC
");

/* =========================
   STATS
========================= */
$total_sessions   = $conn->query("SELECT COUNT(*) AS c FROM class_sessions")->fetch_assoc()['c'];
$total_lecturers  = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='lecturer'")->fetch_assoc()['c'];
$total_courses    = $conn->query("SELECT COUNT(*) AS c FROM courses")->fetch_assoc()['c'];

$days_map = [
    'Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'
];

$page_title = "Manage Sessions";

// Timetable JSON for slots
$timetable_json = [];
$all_slots = $conn->query("SELECT * FROM course_timetable ORDER BY course_id, FIELD(day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), start_time");
while ($slot = $all_slots->fetch_assoc()) {
    $cid = $slot['course_id'];
    if (!isset($timetable_json[$cid])) $timetable_json[$cid] = [];
    $timetable_json[$cid][] = [
        'id'    => $slot['id'],
        'day'   => $slot['day'],
        'start' => $slot['start_time'],
        'end'   => $slot['end_time'],
        'venue' => $slot['venue']
    ];
}

// Lecturer assignments for course filtering
$lecturer_assignments = [];
$assign_query = $conn->query("
    SELECT lc.lecturer_user_id, lc.course_id, u.username
    FROM lecturer_courses lc
    JOIN users u ON lc.lecturer_user_id = u.id
    WHERE u.role = 'lecturer'
    ORDER BY u.username
");
while ($row = $assign_query->fetch_assoc()) {
    $cid = $row['course_id'];
    if (!isset($lecturer_assignments[$cid])) $lecturer_assignments[$cid] = [];
    $lecturer_assignments[$cid][] = [
        'id'       => $row['lecturer_user_id'],
        'username' => $row['username']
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
    <title>EDUC - Manage Sessions</title>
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
            <li class="nav-item"><a class="nav-link" href="manage_lecturers.php">Manage Lecturers</a></li>
            <li class="nav-item"><a class="nav-link active" href="manage_session.php">Manage Sessions</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_registration.php">Manage Registrations</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_department.php">Manage Departments</a></li>
            <li class="nav-item"><a class="nav-link" href="report.php">My Report</a></li>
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
                    <?php if ($status == 'added'): ?>
                        <div class="alert alert-success d-flex justify-content-between align-items-center">
                            Session added successfully.
                            <?php if (isset($_SESSION['last_session_id'])): ?>
                                <a href="manage_session.php?undo=1" class="btn btn-sm btn-outline-danger" onclick="return confirm('Undo this session?')">Undo</a>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($status == 'undone'): ?>
                        <div class="alert alert-info">Session undone.</div>
                    <?php elseif ($status == 'deleted'): ?>
                        <div class="alert alert-success">Session deleted.</div>
                    <?php elseif ($status == 'updated'): ?>
                        <div class="alert alert-success">Session updated.</div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- STATS -->
                <div class="row mb-4">
                    <div class="col-md-4"><div class="card text-center border-primary"><div class="card-body"><h3 class="text-primary"><?= $total_sessions ?></h3>Total Sessions</div></div></div>
                    <div class="col-md-4"><div class="card text-center border-success"><div class="card-body"><h3 class="text-success"><?= $total_lecturers ?></h3>Lecturers</div></div></div>
                    <div class="col-md-4"><div class="card text-center border-warning"><div class="card-body"><h3 class="text-warning"><?= $total_courses ?></h3>Courses</div></div></div>
                </div>

                <!-- ADD SESSION FORM -->
                <?php if (!isset($_GET['edit'])): ?>
                <div class="card mb-4">
                    <div class="card-header"><strong>Add New Session</strong></div>
                    <div class="card-body">
                        <form method="POST" class="row g-3" id="addSessionForm">
                            <div class="col-md-6">
                                <label class="form-label">Course</label>
                                <select class="form-select" name="course_id" id="add_course_id" required onchange="loadSlots('add'); filterLecturers('add')">
                                    <option value="">Select Course</option>
                                    <?php
                                    $courses = $conn->query("SELECT id, course_code, course_name FROM courses ORDER BY course_code");
                                    while($co = $courses->fetch_assoc()):
                                    ?><option value="<?= $co['id'] ?>"><?= htmlspecialchars($co['course_code'].' - '.$co['course_name']) ?></option><?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lecturer</label>
                                <select class="form-select" name="lecturer_user_id" id="add_lecturer_user_id" required>
                                    <option value="">-- First select a course --</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Timetable Slot</label>
                                <select class="form-select" name="course_timetable_id" id="add_timetable_id" required onchange="fillSlotDetails('add')">
                                    <option value="">-- First select a course --</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Date <small class="text-muted">(must match the slot's day)</small></label>
                                <input type="date" class="form-control" name="session_date" id="add_session_date" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Subject / Topic</label>
                                <input type="text" class="form-control" name="subject" placeholder="e.g. Introduction to PHP" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Start Time</label>
                                <input type="time" class="form-control" id="add_start_time" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">End Time</label>
                                <input type="time" class="form-control" id="add_end_time" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Venue</label>
                                <input type="text" class="form-control" id="add_venue" readonly>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="add_session" class="btn btn-primary">Add Session</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <!-- EDIT SESSION FORM -->
                <?php if (isset($_GET['edit'])):
                    $id = (int)$_GET['edit'];
                    $edit = $conn->query("
                        SELECT cs.*, ct.day AS slot_day, ct.venue AS slot_venue
                        FROM class_sessions cs
                        LEFT JOIN course_timetable ct ON cs.course_timetable_id = ct.id
                        WHERE cs.id=$id
                    ")->fetch_assoc();
                ?>
                <div class="card mb-4 border-primary">
                    <div class="card-header bg-primary text-white"><strong>Edit Session</strong></div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <input type="hidden" name="session_id" value="<?= $edit['id'] ?>">
                            <div class="col-md-6">
                                <label class="form-label">Course</label>
                                <select class="form-select" name="course_id" id="edit_course_id" required onchange="loadSlots('edit'); filterLecturers('edit')">
                                    <?php
                                    $courses = $conn->query("SELECT id, course_code, course_name FROM courses");
                                    while($co = $courses->fetch_assoc()):
                                    ?><option value="<?= $co['id'] ?>" <?= $edit['course_id']==$co['id']?'selected':'' ?>><?= htmlspecialchars($co['course_code'].' - '.$co['course_name']) ?></option><?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lecturer</label>
                                <select class="form-select" name="lecturer_user_id" id="edit_lecturer_user_id" required>
                                    <option value="">-- First select a course --</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Timetable Slot <small class="text-muted">(optional)</small></label>
                                <select class="form-select" name="course_timetable_id" id="edit_timetable_id" onchange="fillSlotDetails('edit')">
                                    <option value="">-- Choose a slot or enter manually --</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Date</label>
                                <input type="date" class="form-control" name="session_date" value="<?= $edit['session_date'] ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Subject / Topic</label>
                                <input type="text" class="form-control" name="subject" value="<?= htmlspecialchars($edit['subject']) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Start Time</label>
                                <input type="time" class="form-control" name="start_time" id="edit_start_time" value="<?= substr($edit['start_time'],0,5) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">End Time</label>
                                <input type="time" class="form-control" name="end_time" id="edit_end_time" value="<?= substr($edit['end_time'],0,5) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Venue</label>
                                <input type="text" class="form-control" name="venue" id="edit_venue" value="<?= htmlspecialchars($edit['venue'] ?? $edit['slot_venue'] ?? '') ?>" placeholder="e.g. Lab 3">
                            </div>
                            <div class="col-12">
                                <button type="submit" name="update_session" class="btn btn-primary">Update Session</button>
                                <a href="manage_session.php" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <!-- FILTERS -->
                <form method="GET" class="row g-2 align-items-center mb-3">
                    <div class="col-auto">
                        <select class="form-select" name="lecturer">
                            <option value="">All Lecturers</option>
                            <?php
                            $lecturers = $conn->query("SELECT id, username FROM users WHERE role='lecturer'");
                            while($l = $lecturers->fetch_assoc()):
                            ?><option value="<?= $l['id'] ?>" <?= $filter_lecturer==$l['id']?'selected':'' ?>><?= htmlspecialchars($l['username']) ?></option><?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <select class="form-select" name="course">
                            <option value="">All Courses</option>
                            <?php
                            $courses = $conn->query("SELECT id, course_code, course_name FROM courses");
                            while($c = $courses->fetch_assoc()):
                            ?><option value="<?= $c['id'] ?>" <?= $filter_course==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['course_code'].' - '.$c['course_name']) ?></option><?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <?php if ($filter_lecturer||$filter_course): ?><a href="manage_session.php" class="btn btn-secondary">Clear</a><?php endif; ?>
                    </div>
                </form>

                <!-- SESSIONS TABLE -->
                <div class="card">
                    <div class="card-header"><strong>All Sessions</strong></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th><th>Lecturer</th><th>Course</th><th>Subject</th>
                                        <th>Date</th><th>Day</th><th>Time</th><th>Venue</th><th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no=1; while($s=$sessions->fetch_assoc()):
                                        $day = $days_map[date('w', strtotime($s['session_date']))];
                                        $display_venue = !empty($s['venue']) ? $s['venue'] : ($s['slot_venue'] ?? '-');
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= htmlspecialchars($s['lecturer_name']) ?></td>
                                        <td>
                                            <a href="manage_courses.php?edit=<?= $s['course_id'] ?>" class="badge bg-secondary text-decoration-none">
                                                <?= htmlspecialchars($s['course_code']) ?>
                                            </a>
                                        </td>
                                        <td><?= htmlspecialchars($s['subject']) ?></td>
                                        <td><?= date('d M Y', strtotime($s['session_date'])) ?></td>
                                        <td><?= $day ?></td>
                                        <td>
                                            <span class="badge bg-info text-dark">
                                                <?= date('g:i A', strtotime($s['start_time'])) ?> - <?= date('g:i A', strtotime($s['end_time'])) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($display_venue) ?></td>
                                        <td>
                                            <a href="manage_session.php?edit=<?= $s['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                            <button class="btn btn-sm btn-danger" onclick="if(confirm('Delete?')) location.href='manage_session.php?delete=<?= $s['id'] ?>'">Delete</button>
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
const timetableData = <?= json_encode($timetable_json) ?>;
const lecturerAssignments = <?= json_encode($lecturer_assignments) ?>;

function loadSlots(prefix) {
    const courseId = document.getElementById(prefix + '_course_id').value;
    const slotSelect = document.getElementById(prefix + '_timetable_id');
    slotSelect.innerHTML = '<option value="">-- Choose a slot or enter manually --</option>';
    if (courseId && timetableData[courseId]) {
        timetableData[courseId].forEach(slot => {
            const option = document.createElement('option');
            option.value = slot.id;
            option.textContent = `${slot.day} ${slot.start.slice(0,5)} - ${slot.end.slice(0,5)} (${slot.venue})`;
            option.dataset.start = slot.start;
            option.dataset.end = slot.end;
            option.dataset.day = slot.day;
            option.dataset.venue = slot.venue;
            slotSelect.appendChild(option);
        });
    }
}

function filterLecturers(prefix) {
    const courseId = document.getElementById(prefix + '_course_id').value;
    const lecturerSelect = document.getElementById(prefix + '_lecturer_user_id');
    const previousValue = lecturerSelect.value;

    lecturerSelect.innerHTML = '<option value="">-- Select Lecturer --</option>';

    if (courseId && lecturerAssignments[courseId]) {
        lecturerAssignments[courseId].forEach(lecturer => {
            const option = document.createElement('option');
            option.value = lecturer.id;
            option.textContent = lecturer.username;
            if (lecturer.id == previousValue) {
                option.selected = true;
            }
            lecturerSelect.appendChild(option);
        });
    }

    if (lecturerSelect.options.length === 2) {
        lecturerSelect.selectedIndex = 1;
    }
}

function fillSlotDetails(prefix) {
    const slotSelect = document.getElementById(prefix + '_timetable_id');
    const selected = slotSelect.options[slotSelect.selectedIndex];
    const startField = document.getElementById(prefix + '_start_time');
    const endField = document.getElementById(prefix + '_end_time');
    const venueField = document.getElementById(prefix + '_venue');

    if (selected && selected.dataset.start) {
        startField.value = selected.dataset.start.slice(0,5);
        endField.value = selected.dataset.end.slice(0,5);
        if (venueField) venueField.value = selected.dataset.venue || '';
        if (prefix === 'add') {
            const dateField = document.getElementById(prefix + '_session_date');
            dateField.setAttribute('data-day', selected.dataset.day);
            validateDateDay('add');
        }
    } else {
        startField.value = '';
        endField.value = '';
        if (venueField) venueField.value = '';
    }
}

let dayValidatorAttached = false;
function validateDateDay(prefix) {
    if (prefix !== 'add') return;
    const dateField = document.getElementById('add_session_date');
    if (!dateField || dayValidatorAttached) return;
    const days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
    dateField.addEventListener('change', function() {
        const expectedDay = this.getAttribute('data-day');
        if (!expectedDay) return;
        const parts = this.value.split('-');
        if (parts.length !== 3) return;
        const year = parseInt(parts[0], 10);
        const month = parseInt(parts[1], 10) - 1;
        const day = parseInt(parts[2], 10);
        const utcDate = new Date(Date.UTC(year, month, day));
        if (isNaN(utcDate.getTime())) return;
        const dayName = days[utcDate.getUTCDay()];
        if (dayName !== expectedDay) {
            alert(`Selected date is a ${dayName}, but the slot requires ${expectedDay}. Please choose a ${expectedDay}.`);
            this.value = '';
        }
    });
    dayValidatorAttached = true;
}

// Preload edit form data
<?php if (isset($_GET['edit'])): ?>
document.addEventListener('DOMContentLoaded', function() {
    filterLecturers('edit');
    loadSlots('edit');

    const editSlotId = '<?= $edit['course_timetable_id'] ?>';
    if (editSlotId) {
        const slotSelect = document.getElementById('edit_timetable_id');
        setTimeout(() => {
            for (let i = 0; i < slotSelect.options.length; i++) {
                if (slotSelect.options[i].value == editSlotId) {
                    slotSelect.selectedIndex = i;
                    fillSlotDetails('edit');
                    break;
                }
            }
        }, 100);
    }

    const editLecturerSelect = document.getElementById('edit_lecturer_user_id');
    setTimeout(() => {
        editLecturerSelect.value = '<?= $edit['lecturer_user_id'] ?>';
    }, 150);
});
<?php endif; ?>
</script>
</body>
</html>