<?php
require 'db_config.php';


session_start();

// 1. Check if they are logged in
// 2. Check if they are a Manager (Type_Code 101)
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] != 101) {
    // Redirect them to the dashboard with an error message
    header("location: index.php?error=no_permission");
    exit;
}

// Only if they pass the check above does the registration HTML load below...


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role']; // 101 for Manager, 102 for Server
    
    // Generate a random 5-digit ID (as per your Data Dictionary length 5)
    $emp_id = $_POST['emp_id'];

    // Start Transaction to ensure both tables update or none do
    $conn->begin_transaction();

    try {
        // 1. Insert into EMPLOYEE
        $stmt1 = $conn->prepare("INSERT INTO EMPLOYEE (Employee_ID, Type_Code, Employee_Name, User_Name) VALUES (?, ?, ?, ?)");
        $stmt1->bind_param("iiss", $emp_id, $role, $fullname, $username);
        $stmt1->execute();

        // 2. Insert into CREDENTIAL
        $stmt2 = $conn->prepare("INSERT INTO CREDENTIAL (Employee_ID, Password) VALUES (?, ?)");
        $stmt2->bind_param("is", $emp_id, $password);
        $stmt2->execute();

        $conn->commit();
        header("location: login.php?registered=true");
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Registration failed. Username might already be taken.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" type="text/css" href="style.css">
    <title>Join PeachTrack</title>
	
   <style>
   /* Ensure the whole page can scroll if content is long */
body {
    min-height: 100vh;
    overflow-y: auto; /* Allows vertical scrolling */
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0;
    padding: 20px; /* Gives space at top/bottom on small screens */
    background-color: #333; /* Or your preferred background */
}

/* Ensure the box itself doesn't get cut off on mobile */
.login-box {
    max-height: 90vh; /* Prevents box from being taller than screen */
    overflow-y: auto; /* Adds a scrollbar INSIDE the box if content overflows */
    width: 100%;
    max-width: 400px;
    padding: 20px;
    /* Add your existing styles (background, border-radius, etc.) below */
}

/* Modern Scrollbar Styling (Optional) */
::-webkit-scrollbar {
    width: 8px;
}
::-webkit-scrollbar-thumb {
    background: #FFD8BE; /* Matches your peach theme */
    border-radius: 10px;
}
   </style>
</head>
<body>
    <div class="login-box">
        <h2>🍑 Account Registration</h2>
        <?php if(isset($error)) echo "<p style='color:red'>$error</p>"; ?>
        <form action="register.php" method="POST">
		<div class="input-group">
                <label>Employee ID</label>
                <input type="number" name="emp_id" min="10000" max="99999" required>
            </div>
            <div class="input-group">
                <label>Full Name</label>
                <input type="text" name="fullname" required>
            </div>
           <<div class="input-group">
    <label>Username</label>
    <!-- The pattern .*@peach means "any characters followed by @peach" -->
    <input type="text" name="username" 
           pattern=".*@peach" 
           title="Username must end with @peach" 
           required>
</div>
            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <div class="input-group">
                <label>Role</label>
                <select name="role" style="width:100%; padding:10px; border-radius:5px;">
                    <option value="102">User - Employee</option>
                    <option value="101">Admin - Manager</option>
                </select>
            </div>
            <button type="submit" class="btn-login">Create Account</button>
            <p style="color:white; margin-top:15px;">Already have an account? <a href="login.php" style="color:#FFD8BE;">Login here</a></p>
        </form>
    </div>
	
	<script>
const form = document.querySelector('form');
const usernameInput = document.querySelector('input[name="username"]');

form.addEventListener('submit', function(event) {
    // Check if the value ends with @peach
    if (!usernameInput.value.endsWith('@peach')) {
        // Prevent form from sending
        event.preventDefault(); 
        alert("Wait! Your username must include @peach at the end.");
    }
});
</script>
</body>
</html>