<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'lecturer') {
    header("Location: login.php"); exit();
}

$uname   = $conn->real_escape_string($_SESSION['username']);
$u_q     = $conn->query("SELECT id FROM users WHERE username='$uname'");
$user_id = (int)$u_q->fetch_assoc()['id'];

$search_code = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';

$cids_q = $conn->query("SELECT course_id FROM lecturer_courses WHERE lecturer_user_id=$user_id");
$cids   = [];
while ($row = $cids_q->fetch_assoc()) $cids[] = $row['course_id'];

if (empty($cids)) {
    $students = null;
} else {
    $cids_sql    = implode(',', $cids);
    $code_filter = $search_code ? "AND c.course_code LIKE '%$search_code%'" : '';

   $students = $conn->query("
    SELECT u.id,
           u.username,
           u.full_name,
           c.course_code,
           c.course_name
    FROM users u
    JOIN registrations r ON r.user_id = u.id
    JOIN courses c ON c.id = r.course_id
    WHERE u.role = 'student'
      AND r.course_id IN ($cids_sql)
      $code_filter
    ORDER BY c.course_code, u.username ASC
");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student List</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="dashboard">
    <nav class="navbar">
        <a href="main.php">Home</a>
        <a href="lecturer_session.php">Class Sessions</a>
        <a href="lecturer_student.php">Student List</a>
        <a href="main.php?page=profile">My Profile</a>
        <a href="logout.php">Logout</a>
    </nav>

    <div class="content">
        <h2>Student List</h2>

        <form method="GET" class="filter-row">
            <div style="flex:1">
                <label>Search by Course Code</label>
                <input type="text" name="search"
                       placeholder="e.g. CS101"
                       value="<?= h($search_code) ?>">
            </div>
            <div style="padding-top:20px;display:flex;gap:8px;">
                <button type="submit" class="btn-sm">Search</button>
                <?php if ($search_code): ?>
                <a href="lecturer_student.php">
                    <button type="button" class="btn-sm"
                            style="background:linear-gradient(135deg,#64748b,#475569);">
                        Clear
                    </button>
                </a>
                <?php endif; ?>
            </div>
        </form>

        <?php if (empty($cids)): ?>
            <div class="no-data">You have no courses assigned.</div>
        <?php elseif (!$students || $students->num_rows == 0): ?>
            <div class="no-data">
                No students found<?= $search_code ? ' for course code "<strong>' . h($search_code) . '</strong>".' : '.' ?>
            </div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <tr>
                    <th>#</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Action</th>
                </tr>
                <?php $no = 1; while ($s = $students->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= h($s['username']) ?></td>
                    <td><?= h($s['full_name']) ?></td>
                    <td><span class="course-chip"><?= h($s['course_code']) ?></span></td>
                    <td><?= h($s['course_name']) ?></td>
                    <td>
                        <a href="student_detail.php?id=<?= $s['id'] ?>&from=lecturer_student.php">
                            <button class="btn-sm btn-view">View Detail</button>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
        <p style="margin-top:14px;font-size:12px;color:#94a3b8;">
            Showing <strong><?= $students->num_rows ?></strong> record(s)
            <?= $search_code ? ' for course code "<strong>' . h($search_code) . '</strong>"' : '' ?>
        </p>
        <?php endif; ?>

    </div>
</div>
</body>
</html>