<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

/* =========================
   ADD SESSION
========================= */
if (isset($_POST['add_session'])) {

    $lecturer = (int)$_POST['lecturer_user_id'];
    $course   = (int)$_POST['course_id'];
    $subject  = trim($_POST['subject']);
    $date     = $_POST['session_date'];
    $start    = $_POST['start_time'];
    $end      = $_POST['end_time'];
    $duration = (int)((strtotime('1970-01-01 ' . $end) - strtotime('1970-01-01 ' . $start)) / 60);

    $stmt = $conn->prepare("
        INSERT INTO class_sessions
        (lecturer_user_id, course_id, subject,
         session_date, start_time, end_time, duration)
        VALUES (?,?,?,?,?,?,?)
    ");

    $stmt->bind_param(
        "iissssi",
        $lecturer,
        $course,
        $subject,
        $date,
        $start,
        $end,
        $duration
    );

    $stmt->execute();

    header("Location: manage_session.php?status=added");
    exit();
}

/* =========================
   UPDATE SESSION
========================= */
if (isset($_POST['update_session'])) {

    $id        = (int)$_POST['session_id'];
    $lecturer  = (int)$_POST['lecturer_user_id'];
    $course    = (int)$_POST['course_id'];
    $subject   = trim($_POST['subject']);
    $date      = $_POST['session_date'];
    $start     = $_POST['start_time'];
    $end       = $_POST['end_time'];
    $duration  = (int)((strtotime('1970-01-01 ' . $end) - strtotime('1970-01-01 ' . $start)) / 60);

    $stmt = $conn->prepare("
        UPDATE class_sessions
        SET lecturer_user_id=?,
            course_id=?,
            subject=?,
            session_date=?,
            start_time=?,
            end_time=?,
            duration=?
        WHERE id=?
    ");

    $stmt->bind_param(
        "iissssii",
        $lecturer,
        $course,
        $subject,
        $date,
        $start,
        $end,
        $duration,
        $id
    );

    $stmt->execute();

    header("Location: manage_session.php?status=updated");
    exit();
}

/* =========================
   DELETE SESSION
========================= */
if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    $conn->query("DELETE FROM class_sessions WHERE id=$id");

    header("Location: manage_session.php?status=deleted");
    exit();
}

/* =========================
   FILTERS
========================= */
$filter_lecturer = isset($_GET['lecturer']) ? (int)$_GET['lecturer'] : 0;
$filter_course   = isset($_GET['course']) ? (int)$_GET['course'] : 0;

$where = "WHERE 1=1";

if ($filter_lecturer) {
    $where .= " AND cs.lecturer_user_id = $filter_lecturer";
}

if ($filter_course) {
    $where .= " AND cs.course_id = $filter_course";
}

/* =========================
   FETCH SESSIONS
========================= */
$sessions = $conn->query("
    SELECT cs.*,
           c.course_code,
           c.course_name,
           u.username AS lecturer_name
    FROM class_sessions cs
    JOIN courses c
        ON cs.course_id = c.id
    JOIN users u
        ON cs.lecturer_user_id = u.id
    $where
    ORDER BY cs.session_date DESC,
             cs.start_time DESC
");

/* =========================
   STATS
========================= */
$total_sessions = $conn->query("
    SELECT COUNT(*) AS c
    FROM class_sessions
")->fetch_assoc()['c'];

$total_lecturers = $conn->query("
    SELECT COUNT(*) AS c
    FROM users
    WHERE role='lecturer'
")->fetch_assoc()['c'];

$total_courses = $conn->query("
    SELECT COUNT(*) AS c
    FROM courses
")->fetch_assoc()['c'];

$days_map = [
    'Sunday',
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday'
];
?>

<html>
<head>

    <title>Manage Sessions</title>

    <link rel="stylesheet" href="style.css">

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

        <h2>Manage Class Sessions</h2>

        <?php if (isset($_GET['status'])): ?>

            <p class="message">

                <?php
                if ($_GET['status'] == 'added') {
                    echo "Session added successfully.";
                }

                if ($_GET['status'] == 'updated') {
                    echo "Session updated successfully.";
                }

                if ($_GET['status'] == 'deleted') {
                    echo "Session deleted successfully.";
                }
                ?>

            </p>

        <?php endif; ?>

        <!-- STATS -->

        <div class="stat-row">

            <div class="stat">
                <div class="stat-num"><?= $total_sessions ?></div>
                <div class="stat-label">Total Sessions</div>
            </div>

            <div class="stat">
                <div class="stat-num"><?= $total_lecturers ?></div>
                <div class="stat-label">Lecturers</div>
            </div>

            <div class="stat">
                <div class="stat-num"><?= $total_courses ?></div>
                <div class="stat-label">Courses</div>
            </div>

        </div>

        <!-- ADD SESSION -->

        <div class="glass-card">

            <h3>Add New Session</h3>

            <form method="POST">

                <select name="lecturer_user_id" required>

                    <option value="">Select Lecturer</option>

                    <?php
                    $lecturer_list = $conn->query("
                        SELECT id, username
                        FROM users
                        WHERE role='lecturer'
                        ORDER BY username
                    ");

                    while($lec = $lecturer_list->fetch_assoc()):
                    ?>

                    <option value="<?= $lec['id'] ?>">
                        <?= htmlspecialchars($lec['username']) ?>
                    </option>

                    <?php endwhile; ?>

                </select>

                <select name="course_id" required>

                    <option value="">Select Course</option>

                    <?php
                    $course_list = $conn->query("
                        SELECT id, course_code, course_name
                        FROM courses
                        ORDER BY course_code
                    ");

                    while($co = $course_list->fetch_assoc()):
                    ?>

                    <option value="<?= $co['id'] ?>">
                        <?= htmlspecialchars($co['course_code'].' - '.$co['course_name']) ?>
                    </option>

                    <?php endwhile; ?>

                </select>

                <input type="text"
                       name="subject"
                       placeholder="Topic / Subject"
                       required>

                <input type="date"
                       name="session_date"
                       required>

                <input type="time"
                       name="start_time"
                       id="add_start"
                       required>

                <input type="time"
                       name="end_time"
                       id="add_end"
                       required>

                <!-- FIX: duration field was missing from Add form -->
                <input type="number"
                       name="duration"
                       id="add_duration"
                       placeholder="Duration (min)"
                       min="1"
                       readonly
                       required>

                <button type="submit" name="add_session">
                    Add Session
                </button>

            </form>

        </div>

        <!-- EDIT -->

        <?php
        if (isset($_GET['edit'])):

        $id = (int)$_GET['edit'];

        $edit = $conn->query("
            SELECT *
            FROM class_sessions
            WHERE id=$id
        ")->fetch_assoc();
        ?>

        <div class="glass-card">

            <h3>Edit Session</h3>

            <form method="POST">

                <input type="hidden"
                       name="session_id"
                       value="<?= $edit['id'] ?>">

                <select name="lecturer_user_id" required>

                    <?php
                    $lecturer_edit = $conn->query("
                        SELECT id, username
                        FROM users
                        WHERE role='lecturer'
                    ");

                    while($lec = $lecturer_edit->fetch_assoc()):
                    ?>

                    <option value="<?= $lec['id'] ?>"
                        <?= ($edit['lecturer_user_id'] == $lec['id']) ? 'selected' : '' ?>>

                        <?= htmlspecialchars($lec['username']) ?>

                    </option>

                    <?php endwhile; ?>

                </select>

                <select name="course_id" required>

                    <?php
                    $course_edit = $conn->query("
                        SELECT id, course_code, course_name
                        FROM courses
                    ");

                    while($co = $course_edit->fetch_assoc()):
                    ?>

                    <option value="<?= $co['id'] ?>"
                        <?= ($edit['course_id'] == $co['id']) ? 'selected' : '' ?>>

                        <?= htmlspecialchars($co['course_code'].' - '.$co['course_name']) ?>

                    </option>

                    <?php endwhile; ?>

                </select>

                <input type="text"
                       name="subject"
                       value="<?= htmlspecialchars($edit['subject']) ?>"
                       required>

                <input type="date"
                       name="session_date"
                       value="<?= $edit['session_date'] ?>"
                       required>

                <input type="time"
                       name="start_time"
                       id="edit_start"
                       value="<?= $edit['start_time'] ?>"
                       required>

                <input type="time"
                       name="end_time"
                       id="edit_end"
                       value="<?= $edit['end_time'] ?>"
                       required>

                <input type="number"
                       id="edit_duration"
                       value="<?= (int)$edit['duration'] ?>"
                       placeholder="Duration (min)"
                       readonly>

                <button type="submit" name="update_session">
                    Update Session
                </button>

            </form>

        </div>

        <?php endif; ?>

        <!-- TABLE -->

        <div class="table-wrapper">

            <table>

                <tr>
                    <th>#</th>
                    <th>Lecturer</th>
                    <th>Course</th>
                    <th>Subject</th>
                    <th>Date</th>
                    <th>Day</th>
                    <th>Time</th>
                    <th>Duration</th>
                    <th>Action</th>
                </tr>

                <?php
                $no = 1;

                while($s = $sessions->fetch_assoc()):

                $day = $days_map[
                    date('w', strtotime($s['session_date']))
                ];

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

                    <td><?= htmlspecialchars($s['lecturer_name']) ?></td>

                    <td>
                        <span class="chip">
                            <?= htmlspecialchars($s['course_code']) ?>
                        </span>
                    </td>

                    <td><?= htmlspecialchars($s['subject']) ?></td>

                    <td><?= date('d M Y', strtotime($s['session_date'])) ?></td>

                    <td><?= $day ?></td>

                    <td>

                        <span class="time-badge">

                            <?= date('g:i A', strtotime($s['start_time'])) ?>

                            -

                            <?= date('g:i A', strtotime($s['end_time'])) ?>

                        </span>

                    </td>

                    <!-- FIX: Duration column was missing from table rows -->
                    <td><?= $dur_label ?></td>

                    <td>

                        <div class="action-buttons">

                            <a href="manage_session.php?edit=<?= $s['id'] ?>">

                                <button type="button" class="btn-sm btn-edit">
                                    Edit
                                </button>

                            </a>

                            <button
                                class="btn-sm btn-del"
                                onclick="if(confirm('Delete this session?'))
                                window.location.href='manage_session.php?delete=<?= $s['id'] ?>'">

                                Delete

                            </button>

                        </div>

                    </td>

                </tr>

                <?php endwhile; ?>

            </table>

        </div>

    </div>

</div>

<script>
// Auto-calculate duration for Add form
function calcDuration(startId, endId, durId) {
    const s = document.getElementById(startId).value;
    const e = document.getElementById(endId).value;
    if (s && e) {
        const diff = (new Date('1970-01-01T' + e) - new Date('1970-01-01T' + s)) / 60000;
        document.getElementById(durId).value = diff > 0 ? diff : '';
    }
}

const addStart = document.getElementById('add_start');
const addEnd   = document.getElementById('add_end');
if (addStart && addEnd) {
    addStart.addEventListener('change', () => calcDuration('add_start', 'add_end', 'add_duration'));
    addEnd.addEventListener('change',   () => calcDuration('add_start', 'add_end', 'add_duration'));
}

const editStart = document.getElementById('edit_start');
const editEnd   = document.getElementById('edit_end');
if (editStart && editEnd) {
    editStart.addEventListener('change', () => calcDuration('edit_start', 'edit_end', 'edit_duration'));
    editEnd.addEventListener('change',   () => calcDuration('edit_start', 'edit_end', 'edit_duration'));
}
</script>

</body>
</html>