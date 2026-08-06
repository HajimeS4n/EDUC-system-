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
?>