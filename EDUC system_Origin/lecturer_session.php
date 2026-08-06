<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'lecturer') {
    header("Location: main.php"); exit();
}

// Get lecturer user ID
$uname   = $conn->real_escape_string($_SESSION['username']);
$u_q     = $conn->query("SELECT id, email FROM users WHERE username='$uname'");
$u_row   = $u_q->fetch_assoc();
$user_id = (int)$u_row['id'];

// Save new session
if (isset($_POST['save_session'])) {
    $cid     = (int)$_POST['course_id'];
    $subject = $conn->real_escape_string($_POST['subject']);
    $date    = $conn->real_escape_string($_POST['session_date']);
    $start   = $conn->real_escape_string($_POST['start_time']);
    $end     = $conn->real_escape_string($_POST['end_time']);
    $duration = (int)((strtotime('1970-01-01 ' . $end) - strtotime('1970-01-01 ' . $start)) / 60);

    $conn->query("
        INSERT INTO class_sessions (lecturer_user_id, course_id, subject, session_date, start_time, end_time, duration)
        VALUES ($user_id, $cid, '$subject', '$date', '$start', '$end', '$duration')
    ");
    header("Location: lecturer_session.php?status=saved"); exit();
}

// Delete session
if (isset($_GET['delete'])) {
    $sid = (int)$_GET['delete'];
    $conn->query("DELETE FROM class_sessions WHERE id=$sid AND lecturer_user_id=$user_id");
    // FIX: was redirecting to wrong filename "lecturer_sessions.php"
    header("Location: lecturer_session.php?status=deleted"); exit();
}

// Get assigned courses
$my_courses = $conn->query("
    SELECT c.id, c.course_code, c.course_name, c.course_class
    FROM lecturer_courses lc
    JOIN courses c ON lc.course_id = c.id
    WHERE lc.lecturer_user_id = $user_id
    ORDER BY c.course_code
");

// Filter sessions by course
$filter_course = isset($_GET['course']) ? (int)$_GET['course'] : 0;
$session_where = $filter_course ? "AND cs.course_id = $filter_course" : "";

$sessions = $conn->query("
    SELECT cs.*, c.course_code, c.course_name
    FROM class_sessions cs
    JOIN courses c ON cs.course_id = c.id
    WHERE cs.lecturer_user_id = $user_id $session_where
    ORDER BY cs.session_date DESC, cs.start_time DESC, cs.duration DESC
");

$days_map = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Class Sessions</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .two-col { display:grid; grid-template-columns:1fr 1fr; gap: 20px; }
        .four-col { display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:20px; }
        .section-label { font-size:11px; font-weight:700; text-transform:uppercase;
                         letter-spacing:1px; color:#94a3b8; margin-bottom:6px; }
        .course-chip { display:inline-block; padding:2px 12px; border-radius:20px;
                       background:rgba(139,92,246,0.12); border:1px solid rgba(139,92,246,0.3);
                       font-size:12px; font-weight:700; color:#7c3aed; }
        .btn-sm { width:auto; padding:7px 14px; font-size:12px; border-radius:10px; }
        .btn-del { background:linear-gradient(135deg,#fb7185,#ef4444); }
        .btn-del:hover { box-shadow:0 6px 16px rgba(239,68,68,0.3); }
        .filter-row { display:flex; gap:10px; margin-bottom:20px; align-items:center; }
        .filter-row select { margin-bottom:0; flex:1; }
        .time-badge { font-size:12px; font-weight:600; color:#7c3aed;
                      background:rgba(139,92,246,0.08); padding:3px 10px; border-radius:8px; }
        /* FIX: duration-badge was undefined */
        .duration-badge { font-size:12px; font-weight:600; color:#0ea5e9;
                          background:rgba(14,165,233,0.08); padding:3px 10px; border-radius:8px; }
        .no-data { text-align:center; padding:40px; color:#94a3b8; font-size:14px; }
        .stat-row { display:flex; gap:16px; margin-bottom:28px; }
        .stat { flex:1; background:rgba(255,255,255,0.6); border:1px solid rgba(255,255,255,0.5);
                border-radius:16px; padding:16px 20px; text-align:center; }
        .stat-num { font-size:28px; font-weight:700; color:#7c3aed; }
        .stat-label { font-size:11px; color:#94a3b8; text-transform:uppercase; letter-spacing:1px; margin-top:4px; }
        label { display:block; font-size:12px; font-weight:600; color:#64748b;
                text-transform:uppercase; letter-spacing:0.5px; margin-bottom:4px; }
    </style>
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
        <h2>Class Sessions</h2>

        <?php if (isset($_GET['status'])): ?>
            <p class="message">
                <?= $_GET['status'] === 'saved' ? '✓ Session saved successfully.' : 'Session deleted.' ?>
            </p>
        <?php endif; ?>

        <!-- Stats -->
        <?php
        $total_courses  = $my_courses->num_rows;
        $total_sessions = $sessions->num_rows;
        $my_courses->data_seek(0);
        $sessions->data_seek(0);
        ?>
        <div class="stat-row">
            <div class="stat">
                <div class="stat-num"><?= $total_courses ?></div>
                <div class="stat-label">Assigned Courses</div>
            </div>
            <div class="stat">
                <div class="stat-num"><?= $total_sessions ?></div>
                <div class="stat-label">Total Sessions</div>
            </div>
            <div class="stat">
                <div class="stat-num"><?= h($_SESSION['username']) ?></div>
                <div class="stat-label">Logged in as</div>
            </div>
        </div>

        <!-- =====================
             VIEW ASSIGNED CLASSES
        ===================== -->
        <h3>My Assigned Courses</h3>
        <?php if ($my_courses->num_rows == 0): ?>
            <p style="color:#94a3b8;margin-bottom:24px;">
                No courses assigned yet. Ask your admin to assign courses.
            </p>
        <?php else: ?>
        <div class="table-wrapper" style="margin-bottom:32px;">
            <table>
                <tr><th>Code</th><th>Course Name</th><th>Class</th></tr>
                <?php $my_courses->data_seek(0); while ($c = $my_courses->fetch_assoc()): ?>
                <tr>
                    <td><span class="course-chip"><?= h($c['course_code']) ?></span></td>
                    <td><?= h($c['course_name']) ?></td>
                    <td><?= h($c['course_class']) ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
        <?php endif; ?>

        <!-- =====================
             CREATE CLASS SESSION
        ===================== -->
        <div class="add-box">
            <h3>Create Class Session</h3>
            <?php if ($my_courses->num_rows == 0): ?>
                <p style="color:#94a3b8;font-size:13px;">You need assigned courses before creating sessions.</p>
            <?php else: ?>
            <form method="POST">
                <div class="two-col">
                    <div>
                        <label>Course</label>
                        <select name="course_id" required>
                            <option value="">-- Select Course --</option>
                            <?php $my_courses->data_seek(0); while ($c = $my_courses->fetch_assoc()): ?>
                                <option value="<?= $c['id'] ?>">
                                    <?= h($c['course_code'] . ' — ' . $c['course_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div>
                        <label>Subject / Topic</label>
                        <input type="text" name="subject" placeholder="e.g. Introduction to Arrays" required>
                    </div>
                </div>
                <!-- FIX: was "Four-col" (capital F), changed to "four-col" to match CSS -->
                <div class="four-col">
                    <div>
                        <label>Date</label>
                        <input type="date" name="session_date" required
                               min="<?= date('Y-m-d') ?>">
                    </div>
                    <div>
                        <label>Start Time</label>
                        <input type="time" name="start_time" id="start_time" required>
                    </div>
                    <div>
                        <label>End Time</label>
                        <input type="time" name="end_time" id="end_time" required>
                    </div>
                    <div>
                        <label>Duration (min)</label>
                        <input type="number" name="duration" id="duration" min="1" required readonly>
                    </div>
                </div>
                <button type="submit" name="save_session"
                        style="width:auto;padding:12px 28px;margin-top:4px;">
                    Save Session
                </button>
            </form>
            <?php endif; ?>
        </div>

        <!-- =====================
             VIEW CLASS SESSIONS
        ===================== -->
        <h3>All Sessions</h3>

        <!-- Filter by course -->
        <form method="GET" class="filter-row">
            <select name="course" onchange="this.form.submit()">
                <option value="">All Courses</option>
                <?php $my_courses->data_seek(0); while ($c = $my_courses->fetch_assoc()): ?>
                    <option value="<?= $c['id'] ?>"
                        <?= ($filter_course == $c['id']) ? 'selected' : '' ?>>
                        <?= h($c['course_code'] . ' — ' . $c['course_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <?php if ($filter_course): ?>
                <!-- FIX: was linking to wrong filename "lecturer_sessions.php" -->
                <a href="lecturer_session.php">
                    <button type="button" style="width:auto;padding:10px 18px;
                            background:linear-gradient(135deg,#64748b,#475569);">Clear</button>
                </a>
            <?php endif; ?>
        </form>

        <?php if ($sessions->num_rows == 0): ?>
            <div class="no-data">No sessions found. Create one above.</div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <tr>
                    <th>#</th>
                    <th>Course</th>
                    <th>Subject / Topic</th>
                    <th>Date</th>
                    <th>Day</th>
                    <th>Time</th>
                    <th>Duration</th>
                    <th>Action</th>
                </tr>
                <?php $no=1; $sessions->data_seek(0); while ($s = $sessions->fetch_assoc()):
                    $day = $days_map[date('w', strtotime($s['session_date']))];
                    $dur = (int)$s['duration'];
                    if ($dur >= 60) {
                        $hrs = floor($dur / 60);
                        $mins = $dur % 60;
                        $dur_label = $hrs . 'h' . ($mins > 0 ? ' ' . $mins . 'min' : '');
                    } else {
                        $dur_label = $dur . ' min';
                    }
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><span class="course-chip"><?= h($s['course_code']) ?></span></td>
                    <td><?= h($s['subject']) ?></td>
                    <td><?= date('d M Y', strtotime($s['session_date'])) ?></td>
                    <td><?= $day ?></td>
                    <td>
                        <span class="time-badge">
                            <?= date('g:i A', strtotime($s['start_time'])) ?>
                            –
                            <?= date('g:i A', strtotime($s['end_time'])) ?>
                        </span>
                    </td>
                    <td>
                        <span class="duration-badge"><?= $dur_label ?></span>
                    </td>
                    <td>
                        <!-- FIX: broken JS — missing opening brace after confirm(...) -->
                        <!-- FIX: delete URL was pointing to wrong filename "lecturer_sessions.php" -->
                        <button class="btn-sm btn-del"
                            onclick="if(confirm('Delete this session?')) {
                                window.location.href='lecturer_session.php?delete=<?= $s['id'] ?>';
                            }">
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

<script>
function calcDuration() {
    const s = document.getElementById('start_time').value;
    const e = document.getElementById('end_time').value;
    if (s && e) {
        const diff = (new Date('1970-01-01T' + e) - new Date('1970-01-01T' + s)) / 60000;
        document.getElementById('duration').value = diff > 0 ? diff : '';
    }
}
document.getElementById('start_time').addEventListener('change', calcDuration);
document.getElementById('end_time').addEventListener('change', calcDuration);
</script>
</body>
</html>