<?php
session_start();
require 'db_config.php'; // Your database connection file

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Securely fetch user info and hashed password using Prepared Statements
     $stmt = $conn->prepare("SELECT e.Employee_ID, e.Employee_Name, e.Type_Code, c.Password 
                            FROM EMPLOYEE e 
                            JOIN CREDENTIAL c ON e.Employee_ID = c.Employee_ID 
                            WHERE e.User_Name = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        // Verify the submitted password against the stored hash
        if (password_verify($password, $user['Password'])) {
            session_regenerate_id(true); // Prevent session fixation
            $_SESSION['loggedin'] = true;
            $_SESSION['id'] = $user['Employee_ID'];
            $_SESSION['name'] = $user['Employee_Name'];
			$_SESSION['role'] = $user['Type_Code']; // Stores 101 for Manager, 102 for users
            header("location: index.php");
            exit;
        }
    }
    $error = "Invalid username or password.";
}
?>
<!-- Keep your existing PHP logic at the top -->
<?php 
if(isset($_GET['registered'])) {
    echo "<p style='color: #D4EDDA; text-align:center;'>Registration successful! Please login.</p>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" type="text/css" href="style.css">
    
</head>
<body>
  <div class="login-box">
    <h2>🍑 PeachTrack Login</h2>
    <?php if(isset($error)) echo "<p style='color:red'>$error</p>"; ?>
    <form action="login.php" method="POST">
        <div class="input-group">
            <label>Username</label>
            <input type="text" name="username" required>
        </div>
        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn-login">Login</button>
        
        <!-- Instruction for New Users -->
        <p style="color:white; margin-top:20px; font-size: 0.9em; line-height: 1.4;">
            <strong>New to PeachTrack?</strong><br>
            If you don't have an account yet, please contact your <br>
            <span style="color:lime;">Manager or Administrator</span> to create one for you.
        </p>
    </form>
</div>


</body>
</html>