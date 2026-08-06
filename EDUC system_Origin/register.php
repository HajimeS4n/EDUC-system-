<?php include "sistem.php"; ?>

<html>
<head>
    <title>Register</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
<div class="container">
    <h2>Create Account</h2>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="text" name="full_name" placeholder="Full Name" required>
        <input type="text" name="ic_number" placeholder="IC Number" required>
        <input type="text" name="address" placeholder="Address" required>
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="text" name="phone" placeholder="Phone Number" required>
        <input type="password" name="password" placeholder="Password" required>
      
            
            <label for="role">Select Role:</label>
            <select name="role" id="role">
                <option value="student">Student</option>
                <option value="lecturer">Lecturer</option>
                <option value="admin">Admin</option>
            </select>   
        
        <button type="submit" name="register">Register</button>
    </form>
    
   <a href="login.php"><button style="margin-top: 10px; background: #7f8c8d;">Back to Login</button></a>

    <?php
    if(isset($_POST['register'])){
        $u = $_POST['username'];
        $e = $_POST['email'];
        $ph = $_POST['phone'];
        $fn = $_POST['full_name'];
        $ic = $_POST['ic_number'];
        $addr = $_POST['address'];
        $p = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $r = $_POST['role'];

        // Inserting all fields into the database
        $sql = "INSERT INTO users (username, email, phone, full_name, ic_number, address, password, role) 
                VALUES ('$u', '$e', '$ph', '$fn', '$ic', '$addr', '$p', '$r')";
        
        if($conn->query($sql)) {
            echo "<div class='message'>Account created as: " . htmlspecialchars($r) . "</div>";
        } else {
            echo "<div class='message error'>Error: " . $conn->error . "</div>";
        }
    }
    ?>
</div>
</body>
</html>
