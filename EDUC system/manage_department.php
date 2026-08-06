<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// ADD
if (isset($_POST['add_dept'])) {
    $n  = $conn->real_escape_string($_POST['dept_name']);
    $e  = $conn->real_escape_string($_POST['dept_email']);
    $ph = $conn->real_escape_string($_POST['dept_phone']);
    $f  = $conn->real_escape_string($_POST['dept_faks']);
    $a  = $conn->real_escape_string($_POST['dept_address']);
    $conn->query("INSERT INTO departments (department_name,department_email,department_phone,department_faks,department_address)
                  VALUES ('$n','$e','$ph','$f','$a')");
    header("Location: manage_department.php?status=added");
    exit();
}

// UPDATE
if (isset($_POST['update_dept'])) {
    $id = (int)$_POST['dept_id'];
    $n  = $conn->real_escape_string($_POST['dept_name']);
    $e  = $conn->real_escape_string($_POST['dept_email']);
    $ph = $conn->real_escape_string($_POST['dept_phone']);
    $f  = $conn->real_escape_string($_POST['dept_faks']);
    $a  = $conn->real_escape_string($_POST['dept_address']);
    $conn->query("UPDATE departments SET department_name='$n',department_email='$e',
                  department_phone='$ph',department_faks='$f',department_address='$a'
                  WHERE id=$id");
    header("Location: manage_department.php?status=updated");
    exit();
}

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM departments WHERE id=$id");
    header("Location: manage_department.php?status=deleted");
    exit();
}

// Ensure table exists
$conn->query("
    CREATE TABLE IF NOT EXISTS departments (
        id                 INT AUTO_INCREMENT PRIMARY KEY,
        department_name    VARCHAR(100) NOT NULL,
        department_email   VARCHAR(150),
        department_phone   VARCHAR(20),
        department_faks    VARCHAR(20),
        department_address TEXT
    )
");

$edit = null;
if (isset($_GET['edit'])) {
    $id  = (int)$_GET['edit'];
    $edit = $conn->query("SELECT * FROM departments WHERE id=$id")->fetch_assoc();
}

$depts = $conn->query("SELECT * FROM departments ORDER BY department_name ASC");
$page_title = "Manage Departments";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="./">
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>EDUC - Manage Departments</title>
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
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 0 1rem; }
        .btn-edit { background: linear-gradient(135deg,#f59e0b,#d97706); border: none; color: #fff; }
        .btn-edit:hover { box-shadow: 0 4px 12px rgba(245,158,11,0.3); color: #fff; }
        .btn-del { background: linear-gradient(135deg,#fb7185,#ef4444); border: none; color: #fff; }
        .btn-del:hover { box-shadow: 0 4px 12px rgba(239,68,68,0.3); color: #fff; }
        .editing-banner { background: rgba(245,158,11,0.12); border: 1px solid rgba(245,158,11,0.3);
                          border-radius: 0.75rem; padding: 0.75rem 1rem; margin-bottom: 1rem;
                          font-size: 0.9rem; font-weight: 600; color: #d97706; }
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
            <li class="nav-item"><a class="nav-link" href="manage_registration.php">Manage Registrations</a></li>
            <li class="nav-item"><a class="nav-link active" href="manage_department.php">Manage Departments</a></li>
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
                <?php
                $msgs = ['added'=>'Department added.', 'updated'=>'Department updated.', 'deleted'=>'Department deleted.'];
                if (isset($_GET['status']) && isset($msgs[$_GET['status']])):
                ?>
                    <div class="alert alert-success"><?= $msgs[$_GET['status']] ?></div>
                <?php endif; ?>

                <!-- ADD / EDIT FORM -->
                <div class="card mb-4">
                    <div class="card-header">
                        <strong><?= $edit ? 'Edit Department' : 'Add New Department' ?></strong>
                    </div>
                    <div class="card-body">
                        <?php if ($edit): ?>
                            <div class="editing-banner">✏️ Editing: <?= htmlspecialchars($edit['department_name']) ?></div>
                        <?php endif; ?>
                        <form method="POST" class="row g-3">
                            <?php if ($edit): ?>
                                <input type="hidden" name="dept_id" value="<?= $edit['id'] ?>">
                            <?php endif; ?>

                            <div class="col-md-6">
                                <label class="form-label">Department Name</label>
                                <input type="text" class="form-control" name="dept_name" required placeholder="e.g. Computer Science"
                                       value="<?= htmlspecialchars($edit['department_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="dept_email" placeholder="dept@university.edu"
                                       value="<?= htmlspecialchars($edit['department_email'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone Number</label>
                                <input type="text" class="form-control" name="dept_phone" placeholder="e.g. 09-7654321"
                                       value="<?= htmlspecialchars($edit['department_phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Fax Number</label>
                                <input type="text" class="form-control" name="dept_faks" placeholder="e.g. 09-7654322"
                                       value="<?= htmlspecialchars($edit['department_faks'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address</label>
                                <textarea class="form-control" name="dept_address" rows="2"
                                          placeholder="Department address..."><?= htmlspecialchars($edit['department_address'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12 d-flex gap-2">
                                <button type="submit" name="<?= $edit ? 'update_dept' : 'add_dept' ?>" class="btn btn-primary">
                                    <?= $edit ? 'Save Changes' : 'Add Department' ?>
                                </button>
                                <?php if ($edit): ?>
                                    <a href="manage_department.php" class="btn btn-secondary">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- DEPARTMENT LIST -->
                <div class="card">
                    <div class="card-header"><strong>All Departments</strong></div>
                    <div class="card-body p-0">
                        <?php if ($depts->num_rows == 0): ?>
                            <div class="p-4 text-center text-muted">No departments yet. Add one above.</div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Department Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Fax</th>
                                        <th>Address</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no=1; while ($d = $depts->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($d['department_name']) ?></td>
                                        <td><?= htmlspecialchars($d['department_email'] ?? '—') ?></td>
                                        <td><?= htmlspecialchars($d['department_phone'] ?? '—') ?></td>
                                        <td><?= htmlspecialchars($d['department_faks'] ?? '—') ?></td>
                                        <td style="font-size:0.85rem; max-width:200px;"><?= htmlspecialchars($d['department_address'] ?? '—') ?></td>
                                        <td>
                                            <a href="manage_department.php?edit=<?= $d['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                            <button class="btn btn-sm btn-danger mt-1"
                                                onclick="if(confirm('Delete <?= htmlspecialchars($d['department_name']) ?>?'))
                                                         window.location.href='manage_department.php?delete=<?= $d['id'] ?>'">
                                                Delete
                                            </button>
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