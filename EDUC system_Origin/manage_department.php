<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php"); exit();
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
    header("Location: manage_department.php?status=added"); exit();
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
    header("Location: manage_department.php?status=updated"); exit();
}

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM departments WHERE id=$id");
    header("Location: manage_department.php?status=deleted"); exit();
}

// Check table exists, create if not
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
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Departments</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .two-col  { display:grid; grid-template-columns:1fr 1fr; gap:0 20px; }
        .btn-sm   { width:auto; padding:7px 16px; font-size:12px; border-radius:10px; }
        .btn-edit { background:linear-gradient(135deg,#f59e0b,#d97706); }
        .btn-edit:hover { box-shadow:0 4px 12px rgba(245,158,11,0.3); }
        .btn-del  { background:linear-gradient(135deg,#fb7185,#ef4444); }
        .btn-del:hover  { box-shadow:0 4px 12px rgba(239,68,68,0.3); }
        .btn-cancel { background:linear-gradient(135deg,#64748b,#475569);
                      width:auto; padding:12px 20px; }
        .submit-btn { width:auto; padding:12px 28px; }
        .editing-banner { background:rgba(245,158,11,0.12); border:1px solid rgba(245,158,11,0.3);
                          border-radius:14px; padding:12px 18px; margin-bottom:16px;
                          font-size:13px; font-weight:600; color:#d97706; }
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
        <a href="manage_registration.php">Manage Registrations</a>
        <a href="manage_department.php">Manage Departments</a>
        <a href="report.php">MyReport</a>
        <a href="main.php?page=profile">My Profile</a>
        <a href="logout.php">Logout</a>
    </nav>

    <div class="content">
        <h2>Manage Departments</h2>

        <?php
        $msgs = ['added'=>'Department added.','updated'=>'Department updated.','deleted'=>'Department deleted.'];
        if (isset($_GET['status']) && isset($msgs[$_GET['status']])):
        ?>
            <p class="message"><?= $msgs[$_GET['status']] ?></p>
        <?php endif; ?>

        <!-- ADD / EDIT FORM -->
        <div class="add-box">
            <?php if ($edit): ?>
                <div class="editing-banner">✏️ Editing: <?= h($edit['department_name']) ?></div>
            <?php endif; ?>
            <h3><?= $edit ? 'Edit Department' : 'Add New Department' ?></h3>
            <form method="POST">
                <?php if ($edit): ?>
                    <input type="hidden" name="dept_id" value="<?= $edit['id'] ?>">
                <?php endif; ?>

                <div class="two-col">
                    <div>
                        <label>Department Name</label>
                        <input type="text" name="dept_name" required placeholder="e.g. Computer Science"
                               value="<?= h($edit['department_name'] ?? '') ?>">
                    </div>
                    <div>
                        <label>Email</label>
                        <input type="email" name="dept_email" placeholder="dept@university.edu"
                               value="<?= h($edit['department_email'] ?? '') ?>">
                    </div>
                    <div>
                        <label>Phone Number</label>
                        <input type="text" name="dept_phone" placeholder="e.g. 09-7654321"
                               value="<?= h($edit['department_phone'] ?? '') ?>">
                    </div>
                    <div>
                        <label>Fax Number</label>
                        <input type="text" name="dept_faks" placeholder="e.g. 09-7654322"
                               value="<?= h($edit['department_faks'] ?? '') ?>">
                    </div>
                </div>

                <label>Address</label>
                <textarea name="dept_address" rows="2"
                          placeholder="Department address..."><?= h($edit['department_address'] ?? '') ?></textarea>

                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <button type="submit" name="<?= $edit ? 'update_dept' : 'add_dept' ?>"
                            class="submit-btn">
                        <?= $edit ? 'Save Changes' : 'Add Department' ?>
                    </button>
                    <?php if ($edit): ?>
                        <a href="manage_department.php">
                            <button type="button" class="btn-cancel">Cancel</button>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- DEPARTMENT LIST -->
        <h3>All Departments</h3>
        <?php if ($depts->num_rows == 0): ?>
            <p style="color:#94a3b8;font-size:14px;text-align:center;padding:30px;">
                No departments yet. Add one above.
            </p>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <tr>
                    <th>#</th>
                    <th>Department Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Fax</th>
                    <th>Address</th>
                    <th>Actions</th>
                </tr>
                <?php $no=1; while ($d = $depts->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td style="font-weight:600;"><?= h($d['department_name']) ?></td>
                    <td><?= h($d['department_email'] ?? '—') ?></td>
                    <td><?= h($d['department_phone'] ?? '—') ?></td>
                    <td><?= h($d['department_faks'] ?? '—') ?></td>
                    <td style="font-size:12px;max-width:200px;"><?= h($d['department_address'] ?? '—') ?></td>
                    <td>
                        <a href="manage_department.php?edit=<?= $d['id'] ?>">
                            <button class="btn-sm btn-edit">Edit</button>
                        </a>
                        <button class="btn-sm btn-del" style="margin-top:4px;"
                            onclick="if(confirm('Delete <?= h($d['department_name']) ?>?'))
                                     window.location.href='manage_department.php?delete=<?= $d['id'] ?>'">
                            Delete
                        </button>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>