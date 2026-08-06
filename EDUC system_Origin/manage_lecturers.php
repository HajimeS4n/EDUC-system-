<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php"); exit();
}

// Assign course to lecturer
if (isset($_POST['assign'])) {
    $lid = (int)$_POST['lecturer_id'];
    $cid = (int)$_POST['course_id'];
    $conn->query("INSERT IGNORE INTO lecturer_courses (lecturer_user_id, course_id) VALUES ($lid, $cid)");
    header("Location: manage_lecturers.php?status=assigned"); exit();
}

// Remove assigned course
if (isset($_GET['remove'])) {
    $lid = (int)$_GET['lid'];
    $cid = (int)$_GET['cid'];
    $conn->query("DELETE FROM lecturer_courses WHERE lecturer_user_id=$lid AND course_id=$cid");
    header("Location: manage_lecturers.php?status=removed"); exit();
}

$lecturers = $conn->query("SELECT id, username, email FROM users WHERE role='lecturer' ORDER BY username");
$courses   = $conn->query("SELECT id, course_code, course_name FROM courses ORDER BY course_code");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Lecturers</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .lecturer-card { background:rgba(255,255,255,0.6); border:1px solid rgba(255,255,255,0.5);
                         border-radius:18px; padding:22px; margin-bottom:20px; }
        .lecturer-name { font-size:16px; font-weight:700; color:#7c3aed; margin-bottom:14px; }
        .assign-row    { display:flex; gap:10px; align-items:center; margin-bottom:14px; }
        .assign-row select { margin-bottom:0; flex:1; }
        .assign-btn    { width:auto; padding:10px 20px; white-space:nowrap; }
        .chip { display:inline-flex; align-items:center; gap:8px; padding:5px 12px;
                background:rgba(139,92,246,0.12); border:1px solid rgba(139,92,246,0.3);
                border-radius:20px; font-size:12px; font-weight:600; color:#7c3aed; margin:4px; }
        .chip a { color:#ef4444; text-decoration:none; font-weight:800; font-size:14px; line-height:1; }
        .chip a:hover { color:#b91c1c; }
        .no-courses { font-size:13px; color:#94a3b8; font-style:italic; }
    </style>
</head>
<body>
<div class="dashboard">
    <nav class="navbar">
        <a href="main.php">Home</a>
        <a href="student_manage.php">Manage Students</a>
        <a href="manage_courses.php">Manage Courses</a>
        <a href="manage_lecturers.php">Manage Lecturers</a>
        <a href="manage_session.php">Manage Sessions</a>
        <a href="manage_registration.php">Manage Registration</a>
        <a href="manage_department.php">Manage Departments</a>
        <a href="report.php">MyReport</a>
        <a href="main.php?page=profile">My Profile</a>
        <a href="logout.php">Logout</a>
    </nav>
    <div class="content">
        <h2>Manage Lecturers</h2>

        <?php if (isset($_GET['status'])): ?>
            <p class="message">
                <?= $_GET['status'] === 'assigned' ? 'Course assigned successfully.' : 'Assignment removed.' ?>
            </p>
        <?php endif; ?>

        <?php if ($lecturers->num_rows == 0): ?>
            <p style="color:#94a3b8;">No lecturers found. Register a user with role "Lecturer" first.</p>
        <?php endif; ?>

        <?php while ($l = $lecturers->fetch_assoc()): ?>
        <div class="lecturer-card">
            <div class="lecturer-name">
                👤 <?= h($l['username']) ?>
                <span style="font-size:12px;color:#94a3b8;font-weight:500;margin-left:8px;">
                    <?= h($l['email'] ?? '') ?>
                </span>
            </div>

            <!-- Assign form -->
            <form method="POST" class="assign-row">
                <input type="hidden" name="lecturer_id" value="<?= $l['id'] ?>">
                <select name="course_id">
                    <option value="">-- Assign a course --</option>
                    <?php $courses->data_seek(0); while ($c = $courses->fetch_assoc()): ?>
                        <option value="<?= $c['id'] ?>">
                            <?= h($c['course_code'] . ' — ' . $c['course_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" name="assign" class="assign-btn">Assign</button>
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
                        <?= h($ac['course_code']) ?>
                        <a href="manage_lecturers.php?remove=1&lid=<?= $l['id'] ?>&cid=<?= $ac['id'] ?>"
                           title="Remove" onclick="return confirm('Remove this course?')">×</a>
                    </span>
                <?php endwhile; endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>
</body>
</html>