<?php
session_start();
include "sistem.php";

// Restrict to admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// ---------- COURSE CRUD ----------
if (isset($_POST['add_course'])) {
    $code   = $conn->real_escape_string($_POST['course_code']);
    $name   = $conn->real_escape_string($_POST['course_name']);
    $credit = (int)$_POST['course_credit'];
    $class  = $conn->real_escape_string($_POST['course_class']);
    $kuota  = (int)$_POST['course_kuota'];
    $conn->query("INSERT INTO courses (course_code, course_name, course_credit, course_class, course_kuota) VALUES ('$code','$name',$credit,'$class',$kuota)");
    header("Location: manage_courses.php?status=added");
    exit();
}

if (isset($_POST['edit_course'])) {
    $id     = (int)$_POST['edit_id'];
    $code   = $conn->real_escape_string($_POST['course_code']);
    $name   = $conn->real_escape_string($_POST['course_name']);
    $credit = (int)$_POST['course_credit'];
    $class  = $conn->real_escape_string($_POST['course_class']);
    $kuota  = (int)$_POST['course_kuota'];
    $conn->query("UPDATE courses SET course_code='$code', course_name='$name', course_credit=$credit, course_class='$class', course_kuota=$kuota WHERE id=$id");
    header("Location: manage_courses.php?status=updated");
    exit();
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM courses WHERE id=$id");
    header("Location: manage_courses.php?status=deleted");
    exit();
}

// ---------- TIMETABLE (SLOT) CRUD ----------
// Replaced old add_slot with unified save_slot (handles both add and update)
if (isset($_POST['save_slot'])) {
    $slot_id   = $_POST['slot_id'];
    $course_id = (int)$_POST['course_id'];
    $day       = $conn->real_escape_string($_POST['day']);
    $start     = $conn->real_escape_string($_POST['start_time']);
    $end       = $conn->real_escape_string($_POST['end_time']);
    $venue     = $conn->real_escape_string($_POST['venue']);

    if ($slot_id == "") {
        // ADD new slot
        $stmt = $conn->prepare("
            INSERT INTO course_timetable
            (course_id, day, start_time, end_time, venue)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("issss", $course_id, $day, $start, $end, $venue);
    } else {
        // UPDATE existing slot
        $stmt = $conn->prepare("
            UPDATE course_timetable
            SET day=?,
                start_time=?,
                end_time=?,
                venue=?
            WHERE id=?
        ");
        $stmt->bind_param("ssssi", $day, $start, $end, $venue, $slot_id);
    }

    $stmt->execute();
    $stmt->close();

    header("Location: manage_courses.php");
    exit();
}

if (isset($_GET['delete_slot'])) {
    $slot_id = (int)$_GET['delete_slot'];
    $conn->query("DELETE FROM course_timetable WHERE id=$slot_id");
    header("Location: manage_courses.php?status=slot_deleted");
    exit();
}

// ---------- EDIT MODE ----------
$edit_course = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $res = $conn->query("SELECT * FROM courses WHERE id=$edit_id");
    if ($res && $res->num_rows === 1) {
        $edit_course = $res->fetch_assoc();
    }
}

// ---------- FETCH DATA ----------
$courses = $conn->query("SELECT * FROM courses ORDER BY id DESC");

// Fetch all slots and group by course_id
$slots_by_course = [];
$slots_sql = "SELECT * FROM course_timetable ORDER BY FIELD(day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), start_time";
$slots_result = $conn->query($slots_sql);
while ($slot = $slots_result->fetch_assoc()) {
    $slots_by_course[$slot['course_id']][] = $slot;
}

$page_title = "Manage Courses";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="./">
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>EDUC - Manage Courses</title>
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
            <li class="nav-item"><a class="nav-link active" href="manage_courses.php">Manage Courses</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_lecturers.php">Manage Lecturers</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_session.php">Manage Sessions</a></li>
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
                    <?php if ($status == 'added'): ?><div class="alert alert-success">Course added successfully.</div>
                    <?php elseif ($status == 'deleted'): ?><div class="alert alert-success">Course deleted successfully.</div>
                    <?php elseif ($status == 'updated'): ?><div class="alert alert-success">Course updated successfully.</div>
                    <?php elseif ($status == 'slot_deleted'): ?><div class="alert alert-success">Time slot deleted.</div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Edit / Add course form -->
                <?php if ($edit_course): ?>
                    <div class="card mb-4 border-primary">
                        <div class="card-header bg-primary text-white"><strong>✏️ Edit Course</strong></div>
                        <div class="card-body">
                            <form method="POST" class="row g-3">
                                <input type="hidden" name="edit_id" value="<?= $edit_course['id'] ?>">
                                <div class="col-md-6"><label class="form-label">Course Code</label><input class="form-control" type="text" name="course_code" value="<?= htmlspecialchars($edit_course['course_code']) ?>" required></div>
                                <div class="col-md-6"><label class="form-label">Course Name</label><input class="form-control" type="text" name="course_name" value="<?= htmlspecialchars($edit_course['course_name']) ?>" required></div>
                                <div class="col-md-4"><label class="form-label">Credit Hours</label><input class="form-control" type="number" name="course_credit" min="1" max="6" value="<?= $edit_course['course_credit'] ?>" required></div>
                                <div class="col-md-4"><label class="form-label">Class</label><input class="form-control" type="text" name="course_class" value="<?= htmlspecialchars($edit_course['course_class']) ?>" required></div>
                                <div class="col-md-4"><label class="form-label">Quota</label><input class="form-control" type="number" name="course_kuota" min="1" value="<?= $edit_course['course_kuota'] ?>" required></div>
                                <div class="col-12">
                                    <button type="submit" name="edit_course" class="btn btn-primary">💾 Save Changes</button>
                                    <a href="manage_courses.php" class="btn btn-secondary">✕ Cancel</a>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card mb-4">
                        <div class="card-header"><strong>Add New Course</strong></div>
                        <div class="card-body">
                            <form method="POST" class="row g-3">
                                <div class="col-md-6"><label class="form-label">Course Code</label><input class="form-control" type="text" name="course_code" placeholder="e.g. CSC248" required></div>
                                <div class="col-md-6"><label class="form-label">Course Name</label><input class="form-control" type="text" name="course_name" placeholder="e.g. Data Structures" required></div>
                                <div class="col-md-4"><label class="form-label">Credit Hours</label><input class="form-control" type="number" name="course_credit" min="1" max="6" value="3" required></div>
                                <div class="col-md-4"><label class="form-label">Class</label><input class="form-control" type="text" name="course_class" placeholder="e.g. CS2A" required></div>
                                <div class="col-md-4"><label class="form-label">Quota</label><input class="form-control" type="number" name="course_kuota" min="1" value="30" required></div>
                                <div class="col-12"><button type="submit" name="add_course" class="btn btn-primary">Add Course</button></div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Courses table with Schedule management -->
                <div class="card">
                    <div class="card-header"><strong>All Courses</strong></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Code</th>
                                        <th>Course Name</th>
                                        <th>Credits</th>
                                        <th>Class</th>
                                        <th>Quota</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($courses->num_rows == 0): ?>
                                        <tr><td colspan="7" class="text-center text-muted">No courses yet. Add one above.</td></tr>
                                    <?php endif; ?>
                                    <?php $no = 1; while ($c = $courses->fetch_assoc()): 
                                        $slots = isset($slots_by_course[$c['id']]) ? $slots_by_course[$c['id']] : [];
                                    ?>
                                    <tr <?php if ($edit_course && $edit_course['id'] == $c['id']) echo 'class="table-active"'; ?>>
                                        <td><?= $no++ ?></td>
                                        <td><?= htmlspecialchars($c['course_code']) ?></td>
                                        <td><?= htmlspecialchars($c['course_name']) ?></td>
                                        <td><?= $c['course_credit'] ?></td>
                                        <td><?= htmlspecialchars($c['course_class']) ?></td>
                                        <td><?= $c['course_kuota'] ?></td>
                                        <td>
                                            <a href="manage_courses.php?edit=<?= $c['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                            <button class="btn btn-sm btn-danger" onclick="if(confirm('Delete this course?')) window.location.href='manage_courses.php?delete=<?= $c['id'] ?>'">Delete</button>
                                            <button class="btn btn-sm btn-info" onclick="toggleSchedule(<?= $c['id'] ?>)">Schedule</button>
                                        </td>
                                    </tr>
                                    <!-- Hidden Schedule Row -->
                                    <tr id="schedule-<?= $c['id'] ?>" class="schedule-row" style="display:none;">
                                        <td colspan="7" class="p-3 bg-light">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <h6 class="mb-2">📅 Current Timetable</h6>
                                                    <?php if (empty($slots)): ?>
                                                        <p class="text-muted">No time slots added yet.</p>
                                                    <?php else: ?>
                                                        <table class="table table-sm table-bordered">
                                                            <thead class="table-secondary">
                                                                <tr><th>Day</th><th>Start</th><th>End</th><th>Venue</th><th></th></tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php foreach ($slots as $slot): ?>
                                                                <tr>
                                                                    <td><?= htmlspecialchars($slot['day']) ?></td>
                                                                    <td><?= substr($slot['start_time'],0,5) ?></td>
                                                                    <td><?= substr($slot['end_time'],0,5) ?></td>
                                                                    <td><?= htmlspecialchars($slot['venue']) ?></td>
                                                                    <td>
                                                                        <button type="button"
                                                                            class="btn btn-sm btn-outline-primary"
                                                                            onclick="editSlot(
                                                                                '<?= $slot['id'] ?>',
                                                                                '<?= $slot['day'] ?>',
                                                                                '<?= substr($slot['start_time'],0,5) ?>',
                                                                                '<?= substr($slot['end_time'],0,5) ?>',
                                                                                '<?= htmlspecialchars($slot['venue'], ENT_QUOTES) ?>'
                                                                            )">
                                                                            Edit
                                                                        </button>

                                                                        <a href="manage_courses.php?delete_slot=<?= $slot['id'] ?>"
                                                                           class="btn btn-sm btn-outline-danger"
                                                                           onclick="return confirm('Remove this slot?')">
                                                                           Delete
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                <?php endforeach; ?>
                                                            </tbody>
                                                        </table>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <h6 class="mb-2" id="scheduleTitle">➕ Add New Slot</h6>
                                                    <form method="POST" class="row g-2">
                                                        <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                                                        <input type="hidden" name="slot_id" id="slot_id">
                                                        <div class="col-sm-6">
                                                            <select class="form-select form-select-sm" name="day" id="day" required>
                                                                <option value="">Day</option>
                                                               <option>Sunday</option><option>Monday</option><option>Tuesday</option><option>Wednesday</option>
                                                                <option>Thursday</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <input class="form-control form-control-sm" type="time" name="start_time" id="start_time" required>
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <input class="form-control form-control-sm" type="time" name="end_time" id="end_time" required>
                                                        </div>
                                                        <div class="col-sm-8">
                                                            <input class="form-control form-control-sm" type="text" name="venue" id="venue" placeholder="Venue (e.g. Lab 3)" required>
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <button type="submit" name="save_slot" id="saveBtn" class="btn btn-sm btn-success">Save</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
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
    function toggleSchedule(courseId) {
        const row = document.getElementById('schedule-' + courseId);
        if (row) {
            row.style.display = (row.style.display === 'none' || row.style.display === '') ? 'table-row' : 'none';
        }
    }

    function editSlot(id, day, start, end, venue) {
        document.getElementById("slot_id").value = id;
        document.getElementById("day").value = day;
        document.getElementById("start_time").value = start;
        document.getElementById("end_time").value = end;
        document.getElementById("venue").value = venue;

        document.getElementById("scheduleTitle").innerHTML = "✏️ Edit Schedule";
        document.getElementById("saveBtn").innerHTML = "Update";
    }
</script>
</body>
</html>