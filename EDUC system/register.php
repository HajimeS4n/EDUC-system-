<?php
include "sistem.php";

$error = "";
$success = "";

if (isset($_POST['register'])) {
    $u = $_POST['username'];
    $e = $_POST['email'];
    $ph = $_POST['phone'];
    $fn = $_POST['full_name'];
    $ic = $_POST['ic_number'];
    $addr = $_POST['address'];
    $p = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $r = $_POST['role'];

    $stmt = $conn->prepare("INSERT INTO users (username, email, phone, full_name, ic_number, address, password, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $u, $e, $ph, $fn, $ic, $addr, $p, $r);

    if ($stmt->execute()) {
        $success = "Account created as " . htmlspecialchars($r) . ". You can now sign in.";
    } else {
        $error = "Error: " . htmlspecialchars($stmt->error);
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>Register - Educ System</title>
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
<body class="login-page bg-body-tertiary min-vh-100 py-5">

<div class="container" style="max-width: 38rem;">
    <div class="d-flex flex-column gap-4">

        <h1 class="h3 text-center fw-bold mb-0">Educ System</h1>

        <div class="card p-4 shadow-sm border-0">
            <div class="card-body d-flex flex-column gap-3">
                <h2 class="h5 text-center mb-0">Create your account</h2>

                <?php if ($error): ?>
                    <p class="message error text-danger text-center mb-0"><?php echo $error; ?></p>
                <?php endif; ?>
                <?php if ($success): ?>
                    <p class="message text-success text-center mb-0"><?php echo $success; ?></p>
                <?php endif; ?>

                <form method="POST" class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="username">Username</label>
                        <input class="form-control" id="username" name="username" type="text" placeholder="Choose a username" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="full_name">Full Name</label>
                        <input class="form-control" id="full_name" name="full_name" type="text" placeholder="As per IC" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="ic_number">IC Number</label>
                        <input class="form-control" id="ic_number" name="ic_number" type="text" placeholder="e.g. 020101-14-5678" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="phone">Phone Number</label>
                        <input class="form-control" id="phone" name="phone" type="text" placeholder="e.g. 013-520 4485" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="address">Address</label>
                        <input class="form-control" id="address" name="address" type="text" placeholder="Street, city, postcode, state" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="email">Email Address</label>
                        <input class="form-control" id="email" name="email" type="email" placeholder="your@email.com" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="role">Select Role</label>
                        <select class="form-select" name="role" id="role">
                            <option value="student">Student</option>
                            <option value="lecturer">Lecturer</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-group">
                            <input class="form-control" id="password" name="password" type="password" placeholder="Create a password" required autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">Show</button>
                        </div>
                    </div>
                    <div class="col-12 d-flex flex-column gap-2 mt-2">
                        <button class="btn btn-primary w-100" type="submit" name="register">Register</button>
                        <button class="btn btn-outline-secondary w-100" type="button" onclick="window.location.href='login.php'">Back to Login</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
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