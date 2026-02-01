<?php
require_once "db_config.php";
session_start();

// Security: Only Managers (101) can access this management page
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] != 101) {
    header("location: index.php");
    exit;
}

// --- HANDLE DELETE ACTION ---
if (isset($_GET['delete_tip_id'])) {
    $del_id = $_GET['delete_tip_id'];
    $stmt = $conn->prepare("DELETE FROM TIP WHERE Tip_ID = ?");
    $stmt->bind_param("i", $del_id);
    if ($stmt->execute()) {
        header("Location: manage_shifts.php?msg=Tip deleted successfully");
        exit;
    }
}

// Fetch all employees for the filter dropdown
$employees = $conn->query("SELECT Employee_ID, Employee_Name FROM EMPLOYEE ORDER BY Employee_Name");

// Set default filter values
$selected_emp = $_GET['employee_filter'] ?? '';
$current_date = date("Y-m-d"); // Strictly using current date for 2025
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Shifts | PeachTrack</title>
   

    <link rel="stylesheet" type="text/css" href="style.css">
   <style>
   :root {
            --peach-primary: #FF8A5B;
            --peach-soft: #FFD8BE;
            --dark-text: #2D3436;
            --bg-color: #F9F9F9;
        }

        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: var(--bg-color); color: var(--dark-text); margin: 0; padding: 20px; }
	 .container { max-width: 800px; margin: 0 auto; background: #FFD8BE; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
	 
	   table { width: 100%; border-collapse: collapse; margin-top: 30px; }
        th { background-color: var(--peach-soft); padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
   </style>

    

</head>
<body>
<div class="container">
<nav>
        <ul>
            <li><a href="index.php">🏠 Home</a></li>
            <li><a href="logout.php" class="logout-link">🚪 Logout</a></li>
        </ul>
    </nav>
    <header><h1>🛠️ Manager: Shift & Tip Management</h1></header>
    
    <!-- Filter Section -->
    <section class="shift-action-box" style="text-align: left;">
        <form method="GET">
            <div class="form-group">
                <label>Filter by Employee Name:</label>
                <select name="employee_filter" onchange="this.form.submit()">
                    <option value="">-- All Employees --</option>
                    <?php while($emp = $employees->fetch_assoc()): ?>
                        <option value="<?php echo $emp['Employee_ID']; ?>" <?php echo ($selected_emp == $emp['Employee_ID']) ? 'selected' : ''; ?>>
                            <?php echo $emp['Employee_Name']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <p>Showing records for today: <strong><?php echo $current_date; ?></strong></p>
        </form>
    </section>

    <!-- Management Table -->
    <table>
        <thead>
            <tr>
                <th>Emp Name</th>
                <th>Shift ID</th>
                <th>Start Time</th>
                <th>Sale Amt</th>
                <th>Tip Amt</th>
                <th>Method</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Build query: JOIN Employee, Shift, and Tip tables
            $query = "SELECT e.Employee_Name, s.Shift_ID, s.Start_Time, s.Sale_Amount, t.Tip_ID, t.Tip_Amount, t.Is_It_Cash 
                      FROM TIP t 
                      JOIN SHIFT s ON t.Shift_ID = s.Shift_ID 
                      JOIN EMPLOYEE e ON s.Employee_ID = e.Employee_ID 
                      WHERE s.Start_Time >= NOW() - INTERVAL 1 DAY"; // Filters for current date 2025
            
            if ($selected_emp != '') {
                $query .= " AND e.Employee_ID = " . (int)$selected_emp;
            }
            
            $result = $conn->query($query);
            while($row = $result->fetch_assoc()):
                $method = $row['Is_It_Cash'] ? 'Cash' : 'Electronic';
            ?>
                <tr>
                    <td><?php echo $row['Employee_Name']; ?></td>
                    <td><?php echo $row['Shift_ID']; ?></td>
                    <td><?php echo date('H:i', strtotime($row['Start_Time'])); ?></td>
                    <td>$<?php echo number_format($row['Sale_Amount'], 2); ?></td>
                    <td>$<?php echo number_format($row['Tip_Amount'], 2); ?></td>
                    <td><?php echo $method; ?></td>
                    <td>
                        <a href="edit_tips.php?id=<?php echo $row['Tip_ID']; ?>" class="btn-edit" style="color: blue;">Update</a> | 
                        <a href="manage_shifts.php?delete_tip_id=<?php echo $row['Tip_ID']; ?>" 
                           onclick="return confirm('Delete this tip entry?')" style="color: red;">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
</body>
</html>