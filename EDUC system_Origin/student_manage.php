<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Delete student
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM users WHERE id=$id AND role='student'");
    header("Location: student_manage.php?status=deleted");
    exit();
}

// Search
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$where  = $search ? "WHERE role='student' AND (username LIKE '%$search%' OR email LIKE '%$search%')" : "WHERE role='student'";
$students = $conn->query("SELECT * FROM users $where ORDER BY id DESC");
?>
<html>
<head>
    <title>Manage Students</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="dashboard">
    <nav class="navbar">
        <a href="main.php?page=home">Home</a>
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
        <h2>Manage Students</h2>

        <?php if (isset($_GET['status']) && $_GET['status'] == 'deleted'): ?>
            <p class="message" style="margin-bottom:16px;">Student deleted successfully.</p>
        <?php endif; ?>

        <!-- Search -->
        <form method="GET" class="search-row">
            <input type="text" name="search" placeholder="Search by username or email..."
                   value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit">Search</button>
            <?php if ($search): ?>
                <button onclick="window.location.href='student_manage.php'" type="button"
                        style="background:#475569;box-shadow:3px 3px 0 #1e293b;">Clear</button>
            <?php endif; ?>
        </form>

        <table>
            <tr>
                <th>#</th>
                <th>Username</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Action</th>
            </tr>
            <?php if ($students->num_rows == 0): ?>
                <tr><td colspan="6" style="text-align:center;color:#94a3b8;">No students found.</td></tr>
            <?php endif; ?>
            <?php $no = 1; while ($s = $students->fetch_assoc()): ?>
            <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo htmlspecialchars($s['username']); ?></td>
                <td><?php echo htmlspecialchars($s['email'] ?? '-'); ?></td>
                <td><?php echo htmlspecialchars($s['phone'] ?? '-'); ?></td>
                <td><span class="badge"><?php echo htmlspecialchars($s['role']); ?></span></td>
                <td>
                    <button class="action-btn btn-red"
                        onclick="if(confirm('Delete <?php echo htmlspecialchars($s['username']); ?>?'))
                                 window.location.href='student_manage.php?delete=<?php echo $s['id']; ?>'">
                        Delete
                    </button>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>

        <p style="margin-top:16px;font-size:12px;color:#94a3b8;font-weight:600;">
            Total: <?php echo $students->num_rows; ?> student(s)
            <?php if ($search) echo " matching &quot;" . htmlspecialchars($search) . "&quot;"; ?>
        </p>
    </div>
</div>
</body>
</html>