<?php
session_start();
include "sistem.php";

/* =========================
   STUDENT ONLY
========================= */
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: main.php");
    exit();
}

/* =========================
   GET USER ID
========================= */
$uname = $conn->real_escape_string($_SESSION['username']);

$user_q = $conn->query("
    SELECT id
    FROM users
    WHERE username = '$uname'
");

if ($user_q->num_rows == 0) {
    header("Location: logout.php");
    exit();
}

$user = $user_q->fetch_assoc();
$user_id = $user['id'];

/* =========================
   REGISTER COURSE
========================= */
if (isset($_POST['save_courses'])) {

    if (!empty($_POST['courses'])) {

        foreach ($_POST['courses'] as $cid) {

            $cid = (int)$cid;

            // Check duplicate
            $check = $conn->query("
                SELECT *
                FROM registrations
                WHERE user_id = '$user_id'
                AND course_id = '$cid'
            ");

            // Get quota
            $quota_q = $conn->query("
                SELECT course_kuota
                FROM courses
                WHERE id = '$cid'
            ");

            $quota_row = $quota_q->fetch_assoc();
            $quota = $quota_row['course_kuota'];

            // Count enrolled
            $count_q = $conn->query("
                SELECT COUNT(*) AS total
                FROM registrations
                WHERE course_id = '$cid'
            ");

            $count_row = $count_q->fetch_assoc();
            $count = $count_row['total'];

            // Insert
            if ($check->num_rows == 0 && $count < $quota) {

                $conn->query("
                    INSERT INTO registrations(user_id, course_id)
                    VALUES('$user_id', '$cid')
                ");
            }
        }
    }

    header("Location: register_courses.php?success=1");
    exit();
}

/* =========================
   DROP COURSE
========================= */
if (isset($_POST['drop_course'])) {

    $cid = (int)$_POST['course_id'];

    $conn->query("
        DELETE FROM registrations
        WHERE user_id = '$user_id'
        AND course_id = '$cid'
    ");

    header("Location: register_courses.php?dropped=1");
    exit();
}

/* =========================
   GET COURSES
========================= */
$courses = $conn->query("
    SELECT *
    FROM courses
    ORDER BY course_code ASC
");

/* =========================
   REGISTERED COURSES
========================= */
$registered = [];

$reg_q = $conn->query("
    SELECT course_id
    FROM registrations
    WHERE user_id = '$user_id'
");

while ($r = $reg_q->fetch_assoc()) {
    $registered[] = $r['course_id'];
}

/* =========================
   QUOTA COUNTS
========================= */
$quota_counts = [];

$count_q = $conn->query("
    SELECT course_id, COUNT(*) AS total
    FROM registrations
    GROUP BY course_id
");

while ($row = $count_q->fetch_assoc()) {
    $quota_counts[$row['course_id']] = $row['total'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register Courses</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="dashboard">

    <!-- NAVBAR -->
    <nav class="navbar">
        <a href="main.php?page=home">Home</a>
        <a href="main.php?page=courses">My Courses</a>
        <a href="register_courses.php">My Register Courses</a>
        <a href="update_course.php">Update Course</a>
         <a href="main.php?page=profile">My Profile</a> 
        <a href="logout.php">Logout</a>
    </nav>


    <!-- CONTENT -->
    <div class="content">

        <h2>Course Registration</h2>

        <?php if (isset($_GET['success'])): ?>
            <p class="message">
                Courses registered successfully!
            </p>
        <?php endif; ?>

        <?php if (isset($_GET['dropped'])): ?>
            <p class="message"
               style="background:#1c1400;color:#fcd34d;border-left-color:#f59e0b;">
                Course dropped successfully.
            </p>
        <?php endif; ?>

        <!-- REGISTER FORM -->
        <form method="POST">

        <div class="table-wrapper">
        <table>

            <tr>
                <th>Select</th>
                <th>Code</th>
                <th>Course Name</th>
                <th>Credit</th>
                <th>Class</th>
                <th>Quota</th>
                <th>Enrolled</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php
            $any_available = false;

            while ($c = $courses->fetch_assoc()):

                $cid = $c['id'];

                $isReg = in_array($cid, $registered);

                $enrolled = $quota_counts[$cid] ?? 0;

                $quota = $c['course_kuota'];

                $isFull = $enrolled >= $quota;

                $pct = $quota > 0
                    ? min(100, round(($enrolled / $quota) * 100))
                    : 0;

                if (!$isReg && !$isFull) {
                    $any_available = true;
                }
            ?>

            <tr>

                <!-- CHECKBOX -->
                <td>

                    <?php if ($isReg): ?>

                        <span style="color:#22c55e;font-size:16px;">
                            ✔
                        </span>

                    <?php elseif ($isFull): ?>

                        <input type="checkbox" disabled>

                    <?php else: ?>

                        <input type="checkbox"
                               name="courses[]"
                               value="<?= $cid ?>">

                    <?php endif; ?>

                </td>

                <td><?= h($c['course_code']) ?></td>

                <td><?= h($c['course_name']) ?></td>

                <td><?= (int)$c['course_credit'] ?></td>

                <td><?= h($c['course_class']) ?></td>

                <td><?= (int)$quota ?></td>

                <!-- ENROLLED -->
                <td>

                    <?= $enrolled ?> / <?= $quota ?>

                    <span class="quota-bar-wrap">
                        <span class="quota-bar <?= $isFull ? 'full' : '' ?>"
                              style="width:<?= $pct ?>%">
                        </span>
                    </span>

                </td>

                <!-- STATUS -->
                <td>

                    <?php if ($isReg): ?>

                        <span class="status-reg">
                            Registered
                        </span>

                    <?php elseif ($isFull): ?>

                        <span class="status-full">
                            Full
                        </span>

                    <?php else: ?>

                        <span class="status-open">
                            Open
                        </span>

                    <?php endif; ?>

                </td>

                <!-- DROP -->
                <td>

                    <?php if ($isReg): ?>

                        <form method="POST">

                            <input type="hidden"
                                   name="course_id"
                                   value="<?= $cid ?>">

                            <button type="submit"
                                    name="drop_course"
                                    class="btn-drop">
                                Drop
                            </button>

                        </form>

                    <?php endif; ?>

                </td>

            </tr>

            <?php endwhile; ?>

        </table>
        </div>

        <br>

        <?php if ($any_available): ?>

            <button type="submit" name="save_courses">
                Register Selected Courses
            </button>

        <?php else: ?>

            <button type="button"
                    disabled
                    style="opacity:0.5;cursor:not-allowed;">
                No Available Courses
            </button>

        <?php endif; ?>

        </form>

    </div>
</div>

</body>
</html>