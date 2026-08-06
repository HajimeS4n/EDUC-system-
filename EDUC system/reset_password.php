<?php
session_start();
include "sistem.php";

// Only admins can access
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$error   = '';
$success = '';

// Fetch all users for the dropdown
$users = $conn->query("SELECT id, username, full_name, role FROM users ORDER BY role, username");

// ---------- RESET PASSWORD (no minimum length) ----------
if (isset($_POST['reset_password'])) {
    $uid          = (int)$_POST['user_id'];
    $new_password = $_POST['new_password'];
    $confirm      = $_POST['confirm_password'];

    if ($new_password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt   = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed, $uid);
        if ($stmt->execute()) {
            $success = "Password reset successfully.";
        } else {
            $error = "Database error: " . $stmt->error;
        }
        $stmt->close();
    }
}

$page_title = "Reset User Password";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="./">
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>EDUC - Reset User Password</title>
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
</head>
<body>

<!-- SIDEBAR ("E" logo, admin menu) -->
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
                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="card p-4 shadow-sm">
                            <div class="card-body d-flex flex-column gap-4">
                                <div>
                                    <h2 class="h5">Reset User Password</h2>
                                    <div class="text-body-secondary">Select a user and set a new password.</div>
                                </div>

                                <?php if ($error): ?>
                                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                                <?php endif; ?>
                                <?php if ($success): ?>
                                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                                <?php endif; ?>

                                <form method="POST" class="row gap-3 text-start" autocomplete="off" novalidate>
                                    <!-- User selection -->
                                    <div>
                                        <label class="form-label" for="user_id">User</label>
                                        <select class="form-select" id="user_id" name="user_id" required>
                                            <option value="">-- Select a user --</option>
                                            <?php $users->data_seek(0); while ($u = $users->fetch_assoc()): ?>
                                                <option value="<?= $u['id'] ?>">
                                                    <?= htmlspecialchars($u['full_name'] ?: $u['username']) ?> (<?= $u['role'] ?>) – @<?= htmlspecialchars($u['username']) ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    <!-- New password (no minlength) -->
                                    <div>
                                        <label class="form-label" for="new_password">New Password</label>
                                        <div class="input-group">
                                            <input class="form-control" id="new_password" name="new_password" type="password" placeholder="Create a new password" required autocomplete="off">
                                            <span class="input-group-text">
                                                <button class="bg-transparent border-0 p-0 link-secondary" type="button" tabindex="-1" onclick="togglePassword('new_password', this)">
                                                    <svg class="icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path fill="currentColor" d="M256 144.927a103.309 103.309 0 1 0 103.309 103.309A103.426 103.426 0 0 0 256 144.927m0 174.618a71.309 71.309 0 1 1 71.309-71.309A71.39 71.39 0 0 1 256 319.545"/><path fill="currentColor" d="m397.222 131.1-.218-.223c-77.75-77.749-204.258-77.749-282.008 0L16 233.79v28.893l98.778 102.689.218.222a199.41 199.41 0 0 0 282.008 0l99-102.911V233.79ZM464 249.79l-89.732 93.285a167.41 167.41 0 0 1-236.536 0L48 249.79v-3.107l89.729-93.283c65.247-65.13 171.3-65.13 236.542 0L464 246.683Z"/><path fill="currentColor" d="M240 232h32v32h-32z"/></svg>
                                                </button>
                                            </span>
                                        </div>
                                    </div>
                                    <!-- Confirm password -->
                                    <div>
                                        <label class="form-label" for="confirm_password">Confirm New Password</label>
                                        <div class="input-group">
                                            <input class="form-control" id="confirm_password" name="confirm_password" type="password" placeholder="Re-enter new password" required autocomplete="off">
                                            <span class="input-group-text">
                                                <button class="bg-transparent border-0 p-0 link-secondary" type="button" tabindex="-1" onclick="togglePassword('confirm_password', this)">
                                                    <svg class="icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path fill="currentColor" d="M256 144.927a103.309 103.309 0 1 0 103.309 103.309A103.426 103.426 0 0 0 256 144.927m0 174.618a71.309 71.309 0 1 1 71.309-71.309A71.39 71.39 0 0 1 256 319.545"/><path fill="currentColor" d="m397.222 131.1-.218-.223c-77.75-77.749-204.258-77.749-282.008 0L16 233.79v28.893l98.778 102.689.218.222a199.41 199.41 0 0 0 282.008 0l99-102.911V233.79ZM464 249.79l-89.732 93.285a167.41 167.41 0 0 1-236.536 0L48 249.79v-3.107l89.729-93.283c65.247-65.13 171.3-65.13 236.542 0L464 246.683Z"/><path fill="currentColor" d="M240 232h32v32h-32z"/></svg>
                                                </button>
                                            </span>
                                        </div>
                                    </div>
                                    <div>
                                        <button class="btn btn-primary w-100" type="submit" name="reset_password">Reset Password</button>
                                    </div>
                                </form>
                            </div>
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
function togglePassword(fieldId, btn) {
    const input = document.getElementById(fieldId);
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    const icon = btn.querySelector('svg');
    if (isPassword) {
        icon.innerHTML = '<path fill="currentColor" d="M256 144.927a103.309 103.309 0 1 0 103.309 103.309A103.426 103.426 0 0 0 256 144.927m0 174.618a71.309 71.309 0 1 1 71.309-71.309A71.39 71.39 0 0 1 256 319.545"/><path fill="currentColor" d="m397.222 131.1-.218-.223c-77.75-77.749-204.258-77.749-282.008 0L16 233.79v28.893l98.778 102.689.218.222a199.41 199.41 0 0 0 282.008 0l99-102.911V233.79ZM464 249.79l-89.732 93.285a167.41 167.41 0 0 1-236.536 0L48 249.79v-3.107l89.729-93.283c65.247-65.13 171.3-65.13 236.542 0L464 246.683Z"/><path fill="currentColor" d="M240 232h32v32h-32z"/>'; // show icon
    } else {
        icon.innerHTML = '<path fill="currentColor" d="M256 144.927a103.309 103.309 0 1 0 103.309 103.309A103.426 103.426 0 0 0 256 144.927m0 174.618a71.309 71.309 0 1 1 71.309-71.309A71.39 71.39 0 0 1 256 319.545"/><path fill="currentColor" d="m397.222 131.1-.218-.223c-77.75-77.749-204.258-77.749-282.008 0L16 233.79v28.893l98.778 102.689.218.222a199.41 199.41 0 0 0 282.008 0l99-102.911V233.79ZM464 249.79l-89.732 93.285a167.41 167.41 0 0 1-236.536 0L48 249.79v-3.107l89.729-93.283c65.247-65.13 171.3-65.13 236.542 0L464 246.683Z"/><path fill="currentColor" d="M240 232h32v32h-32z"/>'; // hide icon
    }
}
</script>
</body>
</html>