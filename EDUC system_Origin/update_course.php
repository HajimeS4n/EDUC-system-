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

$username = $_SESSION['username'];

/* =========================
   GET USER ID
========================= */
$user_q = $conn->query("
    SELECT id
    FROM users
    WHERE username = '$username'
");

$user = $user_q->fetch_assoc();

$user_id = $user['id'];

/* =========================
   GET REGISTERED COURSES
========================= */
$courses_q = $conn->query("
    SELECT
        courses.course_code,
        courses.course_name,
        courses.course_credit,
        courses.course_class,
        registrations.created_at

    FROM registrations

    INNER JOIN courses
        ON registrations.course_id = courses.id

    WHERE registrations.user_id = '$user_id'

    ORDER BY registrations.created_at DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Registered Courses</title>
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

        <h2>My Registered Courses</h2>

        <?php if ($courses_q->num_rows > 0): ?>

        <div class="table-wrapper">

        <table>

            <tr>
                <th>#</th>
                <th>Course Code</th>
                <th>Course Name</th>
                <th>Credit</th>
                <th>Class</th>
                <th>Registered Date</th>
            </tr>

            <?php
            $no = 1;

            while ($course = $courses_q->fetch_assoc()):
            ?>

            <tr>

                <td><?= $no++ ?></td>

                <td>
                    <?= h($course['course_code']) ?>
                </td>

                <td>
                    <?= h($course['course_name']) ?>
                </td>

                <td>
                    <?= (int)$course['course_credit'] ?>
                </td>

                <td>
                    <?= h($course['course_class']) ?>
                </td>

                <td>
                    <?= $course['created_at'] ?>
                </td>

            </tr>

            <?php endwhile; ?>

        </table>

        </div>

        <?php else: ?>

            <p class="message">
                No registered courses yet.
            </p>

        <?php endif; ?>

    </div>
</div>

</body>
</html>