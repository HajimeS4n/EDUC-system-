<?php
session_start();
include "sistem.php";

/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$page = isset($_GET['page']) ? $_GET['page'] : 'home';


/* =========================================================
   GET USER DATA
========================================================= */

$query = $conn->query("
    SELECT 
        id,
        username,
        full_name,
        email,
        phone,
        ic_number,
        address,
        role
    FROM users
    WHERE username='$username'
");

$user_data = $query->fetch_assoc();


/* =========================================================
   UPDATE PROFILE
========================================================= */

if(isset($_POST['update_profile'])){

    $new_username = mysqli_real_escape_string($conn, $_POST['new_username']);
    $full_name    = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email        = mysqli_real_escape_string($conn, $_POST['email']);
    $phone        = mysqli_real_escape_string($conn, $_POST['phone']);
    $ic_number    = mysqli_real_escape_string($conn, $_POST['ic_number']);
    $address      = mysqli_real_escape_string($conn, $_POST['address']);

    $update = "
        UPDATE users 
        SET 
            username   = '$new_username',
            full_name  = '$full_name',
            email      = '$email',
            phone      = '$phone',
            ic_number  = '$ic_number',
            address    = '$address'
        WHERE username='$username'
    ";

    mysqli_query($conn, $update);

    $_SESSION['username'] = $new_username;

    header("Location: main.php?page=profile&status=success");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>EDUC System</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="dashboard">

    <!-- =====================================================
         NAVBAR
    ====================================================== -->

    <nav class="navbar">

        <a href="main.php?page=home">Home</a>

        <!-- ADMIN -->
        <?php if($_SESSION['role'] == 'admin'): ?>

            <a href="student_manage.php">Manage Student</a>

            <a href="manage_courses.php">Manage Courses</a>

            <a href="manage_lecturers.php">Manage Lecturer</a>

            <a href="manage_session.php">Manage Session</a>

            <a href="manage_registration.php">Manage Registration</a>

            <a href="manage_department.php">Manage Departments</a>

            <a href="report.php">MyReport</a>

            <a href="main.php?page=profile">My Profile</a>

        <!-- LECTURER -->
        <?php elseif($_SESSION['role'] == 'lecturer'): ?>

            <a href="lecturer_session.php">Class Sessions</a>

            <a href="lecturer_student.php">Student List</a>

            <a href="main.php?page=profile">My Profile</a>

        <!-- STUDENT -->
        <?php elseif($_SESSION['role'] == 'student'): ?>

            <a href="main.php?page=courses">My Courses</a>

            <a href="register_courses.php">My Register Courses</a>

            <a href="update_course.php">Updated Course</a>

            <a href="main.php?page=profile">My Profile</a>

        <?php endif; ?>

        <a href="logout.php">Logout</a>

    </nav>


    <!-- =====================================================
         CONTENT
    ====================================================== -->

    <div class="content">

        <!-- HOME PAGE -->
        <?php if($page == 'home'): ?>

            <h2>Welcome To EDUC System</h2>

            <div class="home-box">

                <h3>Hello,
                    <?php echo htmlspecialchars($user_data['full_name'] ?: $username); ?>
                </h3>

                <p>
                    <strong>
                        <?php echo strtoupper($user_data['role']); ?>
                    </strong>
                </p>

            </div>


        <!-- COURSES PAGE -->
        <?php elseif($page == 'courses'): ?>

            <h3>Courses</h3>

            <table border="1" cellpadding="10">

                <tr>
                    <th>Course Code</th>
                    <th>Course Name</th>
                </tr>

                <tr>
                    <td>CSC248</td>
                    <td>Fundamentals of Data Structures</td>
                </tr>

                <tr>
                    <td>ICT450</td>
                    <td>Database Management Systems</td>
                </tr>

                <tr>
                    <td>CSC348</td>
                    <td>Object-Oriented Programming</td>
                </tr>

                <tr>
                    <td>CSC448</td>
                    <td>Software Engineering Principles</td>
                </tr>

                <tr>
                    <td>ITC440</td>
                    <td>Web Development Technologies</td>
                </tr>

                <tr>
                    <td>CSC358</td>
                    <td>Computer Networks</td>
                </tr>

            </table>


        <!-- PROFILE PAGE -->
        <?php elseif($page == 'profile'): ?>

            <div class="profile-box">

                <h3>Edit Profile</h3>

                <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>

                    <p class="message">
                        Profile updated successfully!
                    </p>

                <?php endif; ?>

                <form method="POST">

                    <!-- USERNAME -->
                    <label>Username</label>

                    <input type="text"
                           name="new_username"
                           value="<?php echo htmlspecialchars($user_data['username']); ?>"
                           required>


                    <!-- FULL NAME -->
                    <label>Full Name</label>

                    <input type="text"
                           name="full_name"
                           value="<?php echo htmlspecialchars($user_data['full_name'] ?? ''); ?>">


                    <!-- EMAIL -->
                    <label>Email Address</label>

                    <input type="email"
                           name="email"
                           value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>">


                    <!-- PHONE -->
                    <label>Phone Number</label>

                    <input type="text"
                           name="phone"
                           placeholder="e.g. 0123456789"
                           value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>">


                    <!-- IC NUMBER -->
                    <label>IC Number</label>

                    <input type="text"
                           name="ic_number"
                           placeholder="e.g. 990101-14-1234"
                           value="<?php echo htmlspecialchars($user_data['ic_number'] ?? ''); ?>">


                    <!-- ADDRESS -->
                    <label>Home Address</label>

                    <textarea name="address"
                              rows="4"
                              placeholder="Enter your full address..."><?php echo htmlspecialchars($user_data['address'] ?? ''); ?></textarea>


                    <button type="submit" name="update_profile">
                        Save Changes
                    </button>

                </form>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>