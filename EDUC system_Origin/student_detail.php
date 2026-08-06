<?php
session_start();
include "sistem.php";

// Only lecturer or admin can view
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['lecturer', 'admin'])) {
    header("Location: login.php"); exit();
}

$student = null;
$student_courses = null;

if (isset($_GET['id'])) {
    $studID = (int)$_GET['id'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND role = 'student'");
    $stmt->bind_param("i", $studID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $student = $result->fetch_assoc();

        // Get enrolled courses
        $student_courses = $conn->query("
            SELECT c.course_code, c.course_name, c.course_credit, c.course_class,
                   r.created_at AS registered_at
            FROM registrations r
            JOIN courses c ON r.course_id = c.id
            WHERE r.user_id = $studID
            ORDER BY c.course_code
        ");
    }
    $stmt->close();
}

// Back link — return to wherever referred from
$back = isset($_GET['from']) ? h($_GET['from']) : 'lecturer_students.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Detail</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .detail-wrapper {
            max-width:1000px;
            

        }
      .detail-card{
            background: rgba(255,255,255,0.65);
            border: 10px solid rgba(255,255,255,0.5);
            border-radius: 24px;
            padding: 32px;
            margin-bottom: 24px;

            border-bottom: 10px solid rgba(139,92,246,0.2);
        }
        .avatar {
            width: 72px; height: 72px;
            background: linear-gradient(135deg,#8b5cf6,#ec4899);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 28px; font-weight: 700; color: #fff;
            margin-bottom: 18px;
           
        }
        .student-name {
            font-size: 22px; font-weight: 700; color: #7c3aed; margin-bottom: 4px;
        }
        .student-role {
            display: inline-block; padding: 3px 12px; border-radius: 20px;
            background: rgba(139,92,246,0.1); border: 1px solid rgba(139,92,246,0.3);
            font-size: 11px; font-weight: 700; color: #7c3aed;
            text-transform: uppercase; letter-spacing: 1px; margin-bottom: 24px;
        }
       .info-grid{
            display:grid;
            grid-template-columns: repeat(4, 1fr);
            gap:20px;
            margin-bottom:8px;
        }
        .info-item { display: flex; flex-direction: column; gap: 8px;min-height:120px }
        .info-label {
            font-size: 10px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 1px; color: #94a3b8;
        }
        .info-value {
            font-size: 14px; font-weight: 600; color: #334155;
            padding: 10px 14px;
            background: rgb(255, 255, 255);
            border: 1px solid rgb(255, 255, 255);
            border-radius: 12px;
            flex:1;
        }
        .info-value.empty { color: #cbd5e1; font-style: italic; }
        .course-chip {
            display: inline-block; padding: 4px 12px; border-radius: 20px;
            background: rgba(139,92,246,0.12); border: 1px solid rgba(139,92,246,0.3);
            font-size: 12px; font-weight: 700; color: #7c3aed;
        }
        .back-btn {
            width: auto; padding: 10px 22px;
            background: linear-gradient(135deg,#64748b,#475569);
            margin-bottom: 24px; border-radius: 12px;
        }
        .back-btn:hover { box-shadow: 0 6px 16px rgba(100,116,139,0.3); }
        .not-found {
            text-align: center; padding: 60px 20px; color: #94a3b8; font-size: 15px;
        }
    </style>
</head>
<body>
<div class="dashboard">
    <nav class="navbar">
        <a href="main.php">Home</a>
        <?php if ($_SESSION['role'] === 'lecturer'): ?>
            <a href="lecturer_session.php">Class Sessions</a>
            <a href="lecturer_student.php">Student List</a>
        <?php endif; ?>
        <a href="logout.php">Logout</a>
    </nav>

    <div class="content">

        <a href="lecturer_student.php">
            <button class="back-btn">← Back to List</button>
        </a>

        <h2>Student Detail</h2>

        <?php if (!$student): ?>
            <div class="not-found">
                <?= isset($_GET['id']) ? 'Student not found.' : 'No student ID provided.' ?>
            </div>
<?php else: ?>
<div class="detail-wrapper">

    <!-- PROFILE CARD -->
    <div class="detail-card">

        <div class="avatar">
            <?= strtoupper(substr($student['username'], 0, 1)) ?>
        </div>

        <div class="student-name">
            <?= h($student['username']) ?>
        </div>

        <div class="student-role">Student</div>

        <div class="info-grid">

            <div class="info-item">
                <span class="info-label">Student ID</span>
                <span class="info-value"><?= $student['id'] ?></span>
            </div>

            <div class="info-item">
                <span class="info-label">Username</span>
                <span class="info-value"><?= h($student['username']) ?></span>
            </div>

            <div class="info-item">
                <span class="info-label">Full Name</span>
                <span class="info-value"><?= h($student['full_name'] ?? '') ?></span>
            </div>

            <div class="info-item">
                <span class="info-label">Email</span>
                <span class="info-value <?= empty($student['email']) ? 'empty' : '' ?>">
                    <?= !empty($student['email']) ? h($student['email']) : 'Not provided' ?>
                </span>
            </div>

            <div class="info-item">
                <span class="info-label">Phone</span>
                <span class="info-value <?= empty($student['phone']) ? 'empty' : '' ?>">
                    <?= !empty($student['phone']) ? h($student['phone']) : 'Not provided' ?>
                </span>
            </div>

            <div class="info-item">
                <span class="info-label">IC Number</span>
                <span class="info-value <?= empty($student['ic_number']) ? 'empty' : '' ?>">
                    <?= !empty($student['ic_number']) ? h($student['ic_number']) : 'Not provided' ?>
                </span>
            </div>

            <div class="info-item">
                <span class="info-label">Address</span>
                <span class="info-value <?= empty($student['address']) ? 'empty' : '' ?>">
                    <?= !empty($student['address']) ? h($student['address']) : 'Not provided' ?>
                </span>
            </div>

        </div>

    </div>

    <!-- ENROLLED COURSES -->
    <div class="detail-card">

        <h3 style="margin-bottom:16px;">
            Enrolled Courses

            <span style="font-size:13px;color:#94a3b8;font-weight:500;margin-left:8px;">

                (<?= $student_courses->num_rows ?> course<?= $student_courses->num_rows != 1 ? 's' : '' ?>)

            </span>
        </h3>

        <?php if ($student_courses->num_rows == 0): ?>

            <p style="color:#94a3b8;font-size:14px;">
                Not enrolled in any courses yet.
            </p>

        <?php else: ?>

        <div class="table-wrapper">

            <table>

                <tr>
                    <th>#</th>
                    <th>Code</th>
                    <th>Course Name</th>
                    <th>Credits</th>
                    <th>Class</th>
                    <th>Registered On</th>
                </tr>

                <?php $no = 1; while ($c = $student_courses->fetch_assoc()): ?>

                <tr>

                    <td><?= $no++ ?></td>

                    <td>
                        <span class="course-chip">
                            <?= h($c['course_code']) ?>
                        </span>
                    </td>

                    <td><?= h($c['course_name']) ?></td>

                    <td><?= (int)$c['course_credit'] ?></td>

                    <td><?= h($c['course_class']) ?></td>

                    <td>
                        <?= date('d M Y', strtotime($c['registered_at'])) ?>
                    </td>

                </tr>

                <?php endwhile; ?>

            </table>

        </div>

        <?php endif; ?>

    </div>

</div>
<?php endif; ?>
     </div>
</div>
</body>
</html>