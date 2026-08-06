<?php
session_start();
include "sistem.php";

/* =========================================================
   LOGIN CHECK
========================================================= */
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

/* =========================================================
   APPROVE / REJECT SINGLE
========================================================= */
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = ($_GET['action'] === 'approve') ? 'approved' : 'rejected';
    $conn->query("UPDATE registrations SET status='$action' WHERE reg_id=$id");
    header("Location: manage_registration.php?status=$action");
    exit();
}

/* =========================================================
   BULK APPROVE
========================================================= */
if (isset($_POST['approve_all'])) {
    $conn->query("UPDATE registrations SET status='approved' WHERE status='pending'");
    header("Location: manage_registration.php?status=bulk_approved");
    exit();
}

/* =========================================================
   FILTER
========================================================= */
$filter = isset($_GET['filter']) ? $conn->real_escape_string($_GET['filter']) : 'all';
$where = ($filter !== 'all') ? "WHERE r.status='$filter'" : '';

/* =========================================================
   GET REGISTRATIONS
========================================================= */
$registrations = $conn->query("
    SELECT
        r.reg_id,
        r.user_id,
        r.course_id,
        r.created_at,
        r.status,
        u.username,
        u.full_name,
        u.email,
        c.course_code,
        c.course_name
    FROM registrations r
    JOIN users u ON r.user_id = u.id
    JOIN courses c ON r.course_id = c.id
    $where
    ORDER BY r.created_at DESC
");

/* =========================================================
   COUNTS
========================================================= */
$count_all      = (int)$conn->query("SELECT COUNT(*) AS c FROM registrations")->fetch_assoc()['c'];
$count_pending  = (int)$conn->query("SELECT COUNT(*) AS c FROM registrations WHERE status='pending'")->fetch_assoc()['c'];
$count_approved = (int)$conn->query("SELECT COUNT(*) AS c FROM registrations WHERE status='approved'")->fetch_assoc()['c'];
$count_rejected = (int)$conn->query("SELECT COUNT(*) AS c FROM registrations WHERE status='rejected'")->fetch_assoc()['c'];

$page_title = "Manage Registrations";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="./">
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>EDUC - Manage Registrations</title>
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
        .stat-row {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .stat {
            flex: 1;
            background: rgba(255,255,255,0.7);
            border-radius: 0.75rem;
            padding: 1rem;
            text-align: center;
            box-shadow: 0 0 2rem rgba(0,0,0,0.04);
        }
        .stat-num {
            font-size: 1.75rem;
            font-weight: 700;
            line-height: 1;
        }
        .stat-label {
            font-size: 0.7rem;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.05rem;
            margin-top: 0.4rem;
        }
        .tab-row {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        .tab {
            padding: 0.4rem 1rem;
            font-size: 0.8rem;
            border-radius: 2rem;
            background: rgba(255,255,255,0.7);
            color: #64748b;
            border: 1px solid rgba(203,213,225,0.7);
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .tab.active {
            background: linear-gradient(135deg, #8b5cf6, #ec4899);
            color: #fff;
            border-color: transparent;
        }
        .badge-pending {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 1rem;
            font-size: 0.7rem;
            font-weight: 700;
            background: rgba(251,191,36,0.15);
            color: #d97706;
        }
        .badge-approved {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 1rem;
            font-size: 0.7rem;
            font-weight: 700;
            background: rgba(16,185,129,0.12);
            color: #059669;
        }
        .badge-rejected {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 1rem;
            font-size: 0.7rem;
            font-weight: 700;
            background: rgba(239,68,68,0.12);
            color: #dc2626;
        }
        .btn-approve {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 0.5rem;
            text-decoration: none;
            color: #fff;
            font-size: 0.75rem;
            background: linear-gradient(135deg, #10b981, #059669);
        }
        .btn-reject {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 0.5rem;
            text-decoration: none;
            color: #fff;
            font-size: 0.75rem;
            background: linear-gradient(135deg, #fb7185, #ef4444);
            margin-top: 0.25rem;
        }
        .bulk-btn {
            padding: 0.5rem 1.2rem;
            background: linear-gradient(135deg, #10b981, #059669);
            color: #fff;
            border: none;
            border-radius: 0.75rem;
            cursor: pointer;
            margin-bottom: 1.5rem;
        }
        .course-chip {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 1rem;
            background: rgba(139,92,246,0.12);
            font-size: 0.75rem;
            font-weight: 700;
            color: #7c3aed;
        }
        .no-data {
            text-align: center;
            padding: 2rem;
            color: #94a3b8;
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
            <li class="nav-item"><a class="nav-link" href="manage_session.php">Manage Sessions</a></li>
            <li class="nav-item"><a class="nav-link active" href="manage_registration.php">Manage Registrations</a></li>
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

                <!-- Status message -->
                <?php if (isset($_GET['status'])): ?>
                    <?php
                    $status = $_GET['status'];
                    $msg = '';
                    if ($status == 'approved') $msg = '✓ Registration approved.';
                    elseif ($status == 'rejected') $msg = 'Registration rejected.';
                    elseif ($status == 'bulk_approved') $msg = '✓ All pending registrations approved.';
                    ?>
                    <?php if ($msg): ?>
                        <div class="alert alert-success"><?= $msg ?></div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- STATS -->
                <div class="stat-row">
                    <div class="stat">
                        <div class="stat-num" style="color:#7c3aed;"><?= $count_all ?></div>
                        <div class="stat-label">Total</div>
                    </div>
                    <div class="stat">
                        <div class="stat-num" style="color:#d97706;"><?= $count_pending ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    <div class="stat">
                        <div class="stat-num" style="color:#059669;"><?= $count_approved ?></div>
                        <div class="stat-label">Approved</div>
                    </div>
                    <div class="stat">
                        <div class="stat-num" style="color:#dc2626;"><?= $count_rejected ?></div>
                        <div class="stat-label">Rejected</div>
                    </div>
                </div>

                <!-- BULK APPROVE -->
                <?php if ($count_pending > 0): ?>
                    <form method="POST">
                        <button type="submit" name="approve_all" class="bulk-btn">
                            ✓ Approve All Pending (<?= $count_pending ?>)
                        </button>
                    </form>
                <?php endif; ?>

                <!-- FILTER TABS -->
                <div class="tab-row">
                    <?php
                    $tabs = [
                        'all'      => "All ($count_all)",
                        'pending'  => "Pending ($count_pending)",
                        'approved' => "Approved ($count_approved)",
                        'rejected' => "Rejected ($count_rejected)"
                    ];
                    foreach ($tabs as $key => $label):
                    ?>
                        <a href="manage_registration.php?filter=<?= $key ?>" class="tab <?= ($filter == $key) ? 'active' : '' ?>">
                            <?= $label ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- TABLE -->
                <?php if ($registrations->num_rows == 0): ?>
                    <div class="no-data">No registrations found.</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Student</th>
                                <th>Full Name</th>
                                <th>Course</th>
                                <th>Submitted</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; ?>
                            <?php while ($r = $registrations->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <?= htmlspecialchars($r['username']) ?>
                                    <br>
                                    <small class="text-muted"><?= htmlspecialchars($r['email']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($r['full_name']) ?></td>
                                <td>
                                    <span class="course-chip"><?= htmlspecialchars($r['course_code']) ?></span>
                                    <br>
                                    <small class="text-muted"><?= htmlspecialchars($r['course_name']) ?></small>
                                </td>
                                <td class="small"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                                <td>
                                    <span class="badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span>
                                </td>
                                <td>
                                    <?php if ($r['status'] == 'pending'): ?>
                                        <a class="btn-approve" href="manage_registration.php?action=approve&id=<?= $r['reg_id'] ?>&filter=<?= $filter ?>">Approve</a>
                                        <br>
                                        <a class="btn-reject" href="manage_registration.php?action=reject&id=<?= $r['reg_id'] ?>&filter=<?= $filter ?>">Reject</a>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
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