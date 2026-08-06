<?php
session_start();
include "sistem.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            // ✅ Set all session variables needed
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_id']  = $user['id'];   // <-- FIX: store the user's primary key
            $_SESSION['role']     = $user['role'];

            // Redirect based on role (all go to dashboard for now)
            header("Location: dashboard.php");
            exit();
        }
    }
    $error = "Invalid username or password!";
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>Login - Educ System</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --bs-primary: #1e3a5f;
            --bs-primary-rgb: 30, 58, 95;
            --bs-link-color: #1e3a5f;
            --bs-link-color-rgb: 30, 58, 95;
            --bs-link-hover-color: #16304e;
            --bs-link-hover-color-rgb: 22, 48, 78;
        }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }
        h1, h2 {
            font-family: 'Manrope', system-ui, sans-serif;
            letter-spacing: -0.01em;
        }
    </style>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page bg-body-tertiary min-vh-100 d-flex flex-row align-items-center">

<div class="container" style="max-width: 26rem;">
    <div class="d-flex flex-column gap-4">

        <h1 class="h3 text-center fw-bold mb-0">Educ System</h1>

        <div class="card p-4 shadow-sm border-0">
            <div class="card-body d-flex flex-column gap-3">
                <h2 class="h5 text-center mb-0">Login to your account</h2>

                <?php if ($error): ?>
                    <p class="message error text-danger text-center mb-0"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <form method="POST" class="d-flex flex-column gap-3" autocomplete="off">
                    <div>
                        <label class="form-label" for="username">Username</label>
                        <input class="form-control" id="username" name="username" type="text" placeholder="Your username" required autocomplete="off">
                    </div>
                    <div>
                        <label class="form-label" for="password">Password</label>
                        <div class="input-group">
                            <input class="form-control" id="password" name="password" type="password" placeholder="Your password" required autocomplete="off">
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">Show</button>
                        </div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember">
                        <label class="form-check-label" for="remember">Remember me on this device</label>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Sign in</button>
                </form>
            </div>
        </div>

        <div class="text-center text-body-secondary">
            Don't have an account?
            <button class="btn btn-link p-0 align-baseline" type="button" onclick="window.location.href='register.php'">Register</button>
        </div>
    </div>
</div>

<script>
    window.addEventListener('DOMContentLoaded', () => {
        setTimeout(() => {
            const splash = document.getElementById('splash');
            splash.style.transition = 'opacity 0.5s ease, visibility 0.5s';
            splash.style.opacity = '0';
            splash.style.visibility = 'hidden';
            setTimeout(() => {
                splash.style.display = 'none';
            }, 500);
        }, 1200);
    });

    const toggleBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    toggleBtn.addEventListener('click', () => {
        const isPassword = passwordInput.type === 'password';
        passwordInput.type = isPassword ? 'text' : 'password';
        toggleBtn.textContent = isPassword ? 'Hide' : 'Show';
    });
</script>
</body>
</html>