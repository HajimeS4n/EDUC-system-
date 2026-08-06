<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "sistem";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Log any action to the logs table
function log_action($conn, $user_id, $action) {

    $stmt = $conn->prepare("
        INSERT INTO logs (user_id, action)
        VALUES (?, ?)
    ");

    $stmt->bind_param("is", $user_id, $action);
    $stmt->execute();
}

// Safe HTML output — always use this instead of echo $var
function h($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}


// Include this in sistem.php or a functions file

function canRegister($user_id, $course_id, $conn) {
    // 1. Check if already registered (avoid duplicates)
    $stmt = $conn->prepare("SELECT id FROM registrations WHERE user_id = ? AND course_id = ? AND status != 'rejected'");
    $stmt->bind_param("ii", $user_id, $course_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'msg' => 'Already registered for this course.'];
    }

    // 2. Check total approved credits for the student (assuming max 18)
    $stmt = $conn->prepare("
        SELECT SUM(c.course_credit) AS total
        FROM registrations r
        JOIN courses c ON r.course_id = c.id
        WHERE r.user_id = ? AND r.status = 'approved'
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $current_credits = (int) $row['total'];

    // 3. Get course credit for the new course
    $stmt = $conn->prepare("SELECT course_credit, course_kuota, id FROM courses WHERE id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $course = $stmt->get_result()->fetch_assoc();
    if (!$course) {
        return ['success' => false, 'msg' => 'Course not found.'];
    }
    $new_credit = (int) $course['course_credit'];
    if ($current_credits + $new_credit > 18) {
        return ['success' => false, 'msg' => 'Exceeds 18 credit limit (current: ' . $current_credits . ').'];
    }

    // 4. Check quota – count approved registrations for this course
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM registrations WHERE course_id = ? AND status = 'approved'");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $cnt = (int) $stmt->get_result()->fetch_assoc()['cnt'];
    if ($cnt >= $course['course_kuota']) {
        return ['success' => false, 'msg' => 'Course is full (quota reached).'];
    }

    // 5. Schedule conflict: get student's approved timetable slots
    $stmt = $conn->prepare("
        SELECT ct.day, ct.start_time, ct.end_time
        FROM registrations r
        JOIN course_timetable ct ON r.course_id = ct.course_id
        WHERE r.user_id = ? AND r.status = 'approved'
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $student_slots = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Get slots of the new course
    $stmt = $conn->prepare("SELECT day, start_time, end_time FROM course_timetable WHERE course_id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $new_slots = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($new_slots as $ns) {
        foreach ($student_slots as $ss) {
            if ($ns['day'] == $ss['day']) {
                // Check if times overlap
                $ns_start = strtotime($ns['start_time']);
                $ns_end   = strtotime($ns['end_time']);
                $ss_start = strtotime($ss['start_time']);
                $ss_end   = strtotime($ss['end_time']);
                if (($ns_start < $ss_end) && ($ss_start < $ns_end)) {
                    return ['success' => false, 'msg' => 'Schedule conflict with an existing course.'];
                }
            }
        }
    }

    return ['success' => true, 'msg' => 'OK'];
}
?>


