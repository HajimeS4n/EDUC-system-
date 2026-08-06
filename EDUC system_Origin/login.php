<?php
session_start();
include "sistem.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password= $_POST['password'];

    $sql = "SELECT * FROM users WHERE username='$username'";
    $result = $conn->query($sql);

    /* Inside login.php */
if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
  if (password_verify($password, $user['password'])) {
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role']; // Store the role in session
        
        // Redirect based on role
        if ($_SESSION['role'] == 'student') {
            header("Location: main.php");
        } else if ($_SESSION['role'] == 'admin') {
            header("Location: main.php");
        }
        else if ($_SESSION['role'] == 'lecturer') {
            header("Location: main.php");
        }
        exit();
    }
}
    echo "<p class='error'>Invalid username or password!</p>";
}

?>

<html>
<head>
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page" >

<!-- SPLASH SCREEN -->
<div id="splash">
    <div class="splash-title">Educ System</div>
    <div class="splash-sub">Loading...</div>
    <div class="splash-bar-wrap">
        <div class="splash-bar"></div>
    </div>
</div>

<div class="container">
    <h2>Login</h2>
    <form method="POST">
        <label>Username:</label>
        <input type="text" name="username" required>
        <label>Password:</label>
        <input type="password" name="password" required>
        <button type="submit">Login</button>
    </form>
    <p>Don't have an account?  <button onclick="window.location.href='register.php'">Register</button></p>
</div>  

<script>
    window.addEventListener('DOMContentLoaded', () => {
        // Wait 1200ms (1.2 seconds) so the user sees the 1-second animation finish
        setTimeout(() => {
            const splash = document.getElementById('splash');
            
            // Smoothly fade out
            splash.style.transition = 'opacity 0.5s ease, visibility 0.5s';
            splash.style.opacity = '0';
            splash.style.visibility = 'hidden';
            
            // Completely remove it from layout after fade finishes
            setTimeout(() => {
                splash.style.display = 'none';
            }, 500); 
        }, 1200);
    });
</script>
</body>
</html>
