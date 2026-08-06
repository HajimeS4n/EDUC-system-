<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$course_code = isset($_GET['code']) ? $_GET['code'] : '';
if (empty($course_code)) {
    die("Invalid course code.");
}

$course_result = $conn->query("SELECT * FROM courses WHERE course_code = '$course_code'");
if (!$course_result || $course_result->num_rows == 0) {
    die("Course not found.");
}
$course = $course_result->fetch_assoc();
$course_id = $course['id'];

// Fetch assigned lecturers
$lecturers = $conn->query("
    SELECT u.full_name 
    FROM lecturer_courses lc
    JOIN users u ON lc.lecturer_user_id = u.id
    WHERE lc.course_id = $course_id
");

// Fetch timetable slots
$slots = $conn->query("
    SELECT * FROM course_timetable 
    WHERE course_id = $course_id 
    ORDER BY FIELD(day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), start_time
");

// Count registered students (approved)
$reg_count = $conn->query("
    SELECT COUNT(*) AS total 
    FROM registrations 
    WHERE course_id = $course_id AND status = 'approved'
")->fetch_assoc()['total'];

?>
<!DOCTYPE html>
<html>
<head>
    <title>Course Details</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons (optional) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .course-header {
            border-left: 6px solid #0d6efd;
            background: #f8f9fa;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .stat-badge {
            display: inline-block;
            background: #e9ecef;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-right: 8px;
        }
        .stat-badge i {
            margin-right: 5px;
            color: #0d6efd;
        }
        .lecturer-list li {
            padding: 5px 0;
            border-bottom: 1px dashed #dee2e6;
        }
        .lecturer-list li:last-child {
            border-bottom: none;
        }
        .timetable-card .table th {
            background: #e9ecef;
        }
    </style>
</head>
<body>
<div class="container mt-4">
    <!-- Course Header -->
    <div class="course-header d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-0"><i class="fas fa-book-open text-primary me-2"></i><?= htmlspecialchars($course['course_code']) ?> – <?= htmlspecialchars($course['course_name']) ?></h2>
            <div class="mt-1">
                <span class="stat-badge"><i class="fas fa-credit-card"></i> <?= $course['course_credit'] ?> Credits</span>
                <span class="stat-badge"><i class="fas fa-users"></i> Class <?= htmlspecialchars($course['course_class']) ?></span>
                <span class="stat-badge"><i class="fas fa-user-check"></i> <?= $reg_count ?> / <?= $course['course_kuota'] ?> Registered</span>
            </div>
        </div>
        <a href="dashboard.php?page=courses" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <!-- Two‑column cards -->
    <div class="row g-4">
        <!-- Left column: Course details -->
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-info-circle me-2"></i> Course Information
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr><th style="width: 40%;">Course ID</th><td><?= $course['id'] ?></td></tr>
                        <tr><th>Course Code</th><td><span class="badge bg-secondary"><?= htmlspecialchars($course['course_code']) ?></span></td></tr>
                        <tr><th>Course Name</th><td><?= htmlspecialchars($course['course_name']) ?></td></tr>
                        <tr><th>Credit Hours</th><td><?= $course['course_credit'] ?></td></tr>
                        <tr><th>Class</th><td><?= htmlspecialchars($course['course_class']) ?></td></tr>
                        <tr><th>Quota</th><td><?= $course['course_kuota'] ?></td></tr>
                        <tr><th>Registered Students</th><td><span class="badge bg-success"><?= $reg_count ?></span></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right column: Lecturers + Timetable -->
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-secondary text-white">
                    <i class="fas fa-chalkboard-teacher me-2"></i> Lecturers & Timetable
                </div>
                <div class="card-body">
                    <!-- Lecturers -->
                    <h6 class="fw-bold"><i class="fas fa-user-tie text-primary me-2"></i>Assigned Lecturers</h6>
                    <?php if ($lecturers->num_rows > 0): ?>
                        <ul class="lecturer-list list-unstyled">
                            <?php while ($lec = $lecturers->fetch_assoc()): ?>
                                <li><i class="fas fa-check-circle text-success me-2"></i><?= htmlspecialchars($lec['full_name']) ?></li>
                            <?php endwhile; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted"><i class="fas fa-exclamation-circle"></i> No lecturers assigned.</p>
                    <?php endif; ?>

                    <hr>

                    <!-- Timetable -->
                    <h6 class="fw-bold"><i class="fas fa-calendar-alt text-primary me-2"></i>Weekly Schedule</h6>
                    <?php if ($slots->num_rows > 0): ?>
                        <div class="table-responsive timetable-card">
                            <table class="table table-sm table-striped table-bordered">
                                <thead class="table-light">
                                    <tr><th>Day</th><th>Start</th><th>End</th><th>Venue</th></tr>
                                </thead>
                                <tbody>
                                    <?php while ($slot = $slots->fetch_assoc()): ?>
                                        <tr>
                                            <td><span class="badge bg-info text-dark"><?= htmlspecialchars($slot['day']) ?></span></td>
                                            <td><?= substr($slot['start_time'], 0, 5) ?></td>
                                            <td><?= substr($slot['end_time'], 0, 5) ?></td>
                                            <td><i class="fas fa-map-pin me-1"></i><?= htmlspecialchars($slot['venue']) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted"><i class="fas fa-clock"></i> No timetable set.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>