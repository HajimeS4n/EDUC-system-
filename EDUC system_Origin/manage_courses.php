<?php
session_start();
include "sistem.php";
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Add course
if (isset($_POST['add_course'])) {
    $code   = $conn->real_escape_string($_POST['course_code']);
    $name   = $conn->real_escape_string($_POST['course_name']);
    $credit = (int)$_POST['course_credit'];
    $class  = $conn->real_escape_string($_POST['course_class']);
    $kuota  = (int)$_POST['course_kuota'];
    $conn->query("INSERT INTO courses (course_code, course_name, course_credit, course_class, course_kuota)
                  VALUES ('$code','$name',$credit,'$class',$kuota)");
    header("Location: manage_courses.php?status=added");
    exit();
}

// Edit course
if (isset($_POST['edit_course'])) {
    $id     = (int)$_POST['edit_id'];
    $code   = $conn->real_escape_string($_POST['course_code']);
    $name   = $conn->real_escape_string($_POST['course_name']);
    $credit = (int)$_POST['course_credit'];
    $class  = $conn->real_escape_string($_POST['course_class']);
    $kuota  = (int)$_POST['course_kuota'];
    $conn->query("UPDATE courses SET
                    course_code='$code',
                    course_name='$name',
                    course_credit=$credit,
                    course_class='$class',
                    course_kuota=$kuota
                  WHERE id=$id");
    header("Location: manage_courses.php?status=updated");
    exit();
}

// Delete course
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM courses WHERE id=$id");
    header("Location: manage_courses.php?status=deleted");
    exit();
}

// Fetch course to edit (if edit mode)
$edit_course = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $res = $conn->query("SELECT * FROM courses WHERE id=$edit_id");
    if ($res && $res->num_rows === 1) {
        $edit_course = $res->fetch_assoc();
    }
}

$courses = $conn->query("SELECT * FROM courses ORDER BY id DESC");
?>
<html>
<head>
    <title>Manage Courses</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .edit-box {
            background: #f0c2ff;
            border: 1px solid #9900ff;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 24px;
        }
        .edit-box h3 {
            color: #5d367a;
            margin-top: 0;
        }
        .btn-blue {
            background: #b625eb;
            color: #fff;
            border: none;
            padding: 6px 14px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
        }
        .btn-blue:hover { background: #a01dd8; }
        .btn-cancel {
            background: #acc7f097;
            color: #fff;
            border: none;
            padding: 6px 14px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-cancel:hover { background: #426699; }
    </style>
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
        <h2>Manage Courses</h2>

        <?php if (isset($_GET['status'])): ?>
            <?php if ($_GET['status'] == 'added'): ?>
                <p class="message" style="margin-bottom:16px;">Course added successfully.</p>
            <?php elseif ($_GET['status'] == 'deleted'): ?>
                <p class="message" style="margin-bottom:16px;">Course deleted.</p>
            <?php elseif ($_GET['status'] == 'updated'): ?>
                <p class="message" style="margin-bottom:16px;">Course updated successfully.</p>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($edit_course): ?>
        <!-- Edit Course Form -->
        <div class="edit-box">
            <h3>✏️ Edit Course</h3>
            <form method="POST">
                <input type="hidden" name="edit_id" value="<?php echo $edit_course['id']; ?>">
                <div class="form-grid">
                    <div>
                        <label>Course Code</label>
                        <input type="text" name="course_code"
                               value="<?php echo htmlspecialchars($edit_course['course_code']); ?>" required>
                    </div>
                    <div>
                        <label>Course Name</label>
                        <input type="text" name="course_name"
                               value="<?php echo htmlspecialchars($edit_course['course_name']); ?>" required>
                    </div>
                    <div>
                        <label>Credit Hours</label>
                        <input type="number" name="course_credit" min="1" max="6"
                               value="<?php echo $edit_course['course_credit']; ?>" required>
                    </div>
                    <div>
                        <label>Class</label>
                        <input type="text" name="course_class"
                               value="<?php echo htmlspecialchars($edit_course['course_class']); ?>" required>
                    </div>
                    <div>
                        <label>Quota (max students)</label>
                        <input type="number" name="course_kuota" min="1"
                               value="<?php echo $edit_course['course_kuota']; ?>" required>
                    </div>
                </div>
                <button type="submit" name="edit_course" class="btn-blue">💾 Save Changes</button>
                <a href="manage_courses.php" class="btn-cancel">✕ Cancel</a>
            </form>
        </div>
        <?php else: ?>
        <!-- Add Course Form -->
        <div class="add-box">
            <h3>Add New Course</h3>
            <form method="POST">
                <div class="form-grid">
                    <div>
                        <label>Course Code</label>
                        <input type="text" name="course_code" placeholder="e.g. CSC248" required>
                    </div>
                    <div>
                        <label>Course Name</label>
                        <input type="text" name="course_name" placeholder="e.g. Data Structures" required>
                    </div>
                    <div>
                        <label>Credit Hours</label>
                        <input type="number" name="course_credit" min="1" max="6" value="3" required>
                    </div>
                    <div>
                        <label>Class</label>
                        <input type="text" name="course_class" placeholder="e.g. CS2A" required>
                    </div>
                    <div>
                        <label>Quota (max students)</label>
                        <input type="number" name="course_kuota" min="1" value="30" required>
                    </div>
                </div>
                <button type="submit" name="add_course" class="submit-btn">Add Course</button>
            </form>
        </div>
        <?php endif; ?>

        <!-- Course List -->
        <h3>All Courses</h3>
        <table>
            <tr>
                <th>#</th>
                <th>Code</th>
                <th>Course Name</th>
                <th>Credits</th>
                <th>Class</th>
                <th>Quota</th>
                <th>Action</th>
            </tr>
            <?php if ($courses->num_rows == 0): ?>
                <tr><td colspan="7" style="text-align:center;color:#94a3b8;">No courses yet. Add one above.</td></tr>
            <?php endif; ?>
            <?php $no = 1; while ($c = $courses->fetch_assoc()): ?>
            <tr <?php if ($edit_course && $edit_course['id'] == $c['id']) echo 'style="background:#1e3a5f;"'; ?>>
                <td><?php echo $no++; ?></td>
                <td><?php echo htmlspecialchars($c['course_code']); ?></td>
                <td><?php echo htmlspecialchars($c['course_name']); ?></td>
                <td><?php echo $c['course_credit']; ?></td>                
                <td><?php echo htmlspecialchars($c['course_class']); ?></td>
                <td><?php echo $c['course_kuota']; ?></td>
                <td>
                    <a href="manage_courses.php?edit=<?php echo $c['id']; ?>">
                        <button class="action-btn btn-blue">Edit</button>
                    </a>
                    <button class="action-btn btn-red"
                        onclick="if(confirm('Delete this course?'))
                                 window.location.href='manage_courses.php?delete=<?php echo $c['id']; ?>'">
                        Delete
                    </button>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>
</body>
</html>