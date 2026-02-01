<?php
require_once "db_config.php";

session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("location: login.php");
    exit;
}

$message = "";
$current_shift_id = isset($_SESSION['active_shift_id']) ? $_SESSION['active_shift_id'] : "";

// --- HANDLE SHIFT START ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['start_shift'])) {
    $emp_id = $_SESSION['id'];
    $start_time = date("Y-m-d H:i:s"); // Current 2025 time

    // Insert new shift (Sale_Amount defaults to 0 or NULL initially)
    $stmt = $conn->prepare("INSERT INTO SHIFT (Employee_ID, Start_Time, Sale_Amount) VALUES (?, ?, 0.00)");
    $stmt->bind_param("is", $emp_id, $start_time);

    if ($stmt->execute()) {
        $current_shift_id = $conn->insert_id; // Get the auto-increment ID
        $_SESSION['active_shift_id'] = $current_shift_id; // Store in session
        $message = "<div class='alert success'>Shift #$current_shift_id started at $start_time</div>";
    } else {
        $message = "<div class='alert error'>Error starting shift: " . $conn->error . "</div>";
    }
}


// --- HANDLE TIP AND SALE SUBMISSION ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_tip'])) {
    $shift_id = $_POST['shift_id'];
    $amount = $_POST['tip_amount'];
    $is_cash = $_POST['is_cash'];
    $sales = $_POST['sale_amount'];

    // Start Transaction
    $conn->begin_transaction();

    try {
        // 1. Insert the Tip
        $stmt1 = $conn->prepare("INSERT INTO TIP (Shift_ID, Tip_Amount, Is_It_Cash) VALUES (?, ?, ?)");
        $stmt1->bind_param("idi", $shift_id, $amount, $is_cash);
        $stmt1->execute();

        // 2. Update the Shift Sales
        $stmt2 = $conn->prepare("UPDATE SHIFT SET Sale_Amount = ? WHERE Shift_ID = ?");
        $stmt2->bind_param("di", $sales, $shift_id);
        $stmt2->execute();

        // If both succeed, save changes to database
        $conn->commit();
        $message = "<div class='alert success'>Tip and Sales logged successfully for Shift #$shift_id!</div>";
        
    } catch (Exception $e) {
        // If anything fails, undo everything
        $conn->rollback();
        $message = "<div class='alert error'>Error: Data not saved. " . $conn->error . "</div>";
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PeachTrack | Tips & Sales</title>
    <!-- Keep your existing CSS here -->
    <style>
	
	section h2 {
    color: var(--peach-primary);
    border-left: 5px solid var(--peach-primary);
    padding-left: 10px;
    margin-top: 0;
}

small {
    color: #666;
    display: block;
    margin-top: 5px;
    font-style: italic;
}
        	  :root {
            --peach-primary: #FF8A5B;
            --peach-soft: #FFD8BE;
            --dark-text: #2D3436;
            --bg-color: #F9F9F9;
        }

        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: var(--bg-color); color: var(--dark-text); margin: 0; padding: 20px; }
	 .container { max-width: 800px; margin: 0 auto; background: #FFD8BE; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        
        header { border-bottom: 3px solid var(--peach-primary); margin-bottom: 20px; padding-bottom: 10px; }
        h1 { color: var(--peach-primary); margin: 0; }

        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; }
        
        input[type="number"], input[type="text"], select {
            width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box;
        }

        button {
            background-color: var(--peach-primary); color: white; border: none; padding: 12px 20px;
            border-radius: 5px; cursor: pointer; font-size: 16px; font-weight: bold; transition: 0.3s;
        }

        button:hover { background-color: #E67A4D; }

        .alert { padding: 15px; margin-bottom: 20px; border-radius: 5px; }
        .success { background-color: #D4EDDA; color: #155724; border: 1px solid #C3E6CB; }
        .error { background-color: #F8D7DA; color: #721C24; }

        table { width: 100%; border-collapse: collapse; margin-top: 30px; }
        th { background-color: var(--peach-soft); padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
		
		/* Manager Navigation Styling */
.manager-nav {
    background: rgba(255, 255, 255, 0.9);
    border-radius: 12px;
    padding: 0;
    margin-bottom: 30px;
    box-shadow: 0 4px 15px rgba(255, 138, 91, 0.2);
    overflow: hidden;
    border: 1px solid rgba(255, 138, 91, 0.3);
}

.nav-header {
    background: var(--peach-primary);
    color: white;
    padding: 10px 20px;
    font-weight: bold;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.manager-nav ul {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex; /* Makes the menu horizontal */
}

.manager-nav li {
    flex: 1;
    border-right: 1px solid rgba(255, 138, 91, 0.1);
}

.manager-nav li:last-child {
    border-right: none;
}

.manager-nav a {
    display: block;
    padding: 15px 20px;
    text-decoration: none;
    color: var(--dark-text);
    font-weight: 600;
    transition: all 0.3s ease;
    text-align: center;
}

.manager-nav a:hover {
    background: var(--peach-soft);
    color: var(--peach-primary);
}

.manager-nav .icon {
    margin-right: 8px;
    font-style: normal;
}

/* Mobile Responsive: Stack menu vertically on small screens */
@media (max-width: 600px) {
    .manager-nav ul {
        flex-direction: column;
    }
    .manager-nav li {
        border-right: none;
        border-bottom: 1px solid rgba(255, 138, 91, 0.1);
    }
}

.main-nav ul {
    list-style: none;
    padding: 10px;
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(10px);
    border-radius: 12px;
    display: flex;
    justify-content: flex-end;
    gap: 20px;
    margin-bottom: 20px;
}

/* Logout Link Styling */
.logout-link {
    color: #e74c3c !important; /* Muted Red for warning */
    font-weight: bold;
    text-decoration: none;
    padding: 8px 16px;
    border-radius: 8px;
    transition: background 0.3s;
}

.logout-link:hover {
    background: rgba(231, 76, 60, 0.1);
    text-shadow: 0 0 8px rgba(231, 76, 60, 0.2);
}
        .shift-action-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 2px dashed var(--peach-primary);
            text-align: center;
        }
        .readonly-input { background-color: #eee; cursor: not-allowed; }
    </style>
</head>
<body>

<div class="container">
    <header>
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?></h1>
    </header>

    <nav class="main-nav">
        <ul>
            <li><a href="index.php">🏠 Home</a></li>
			<li><a href="settings.php">👤 Profile</a></li> 
            <li><a href="logout.php" class="logout-link">🚪 Logout</a></li>
        </ul>
    </nav>

    <?php if ($_SESSION['role'] == 101): ?>
    <nav class="manager-nav">
        <div class="nav-header"><span>🛠️ Manager Control Panel</span></div>
        <ul>
            <li><a href="register.php">+ Register Employee</a></li>
            <li><a href="reports.php">📊 View Reports</a></li>
            <li><a href="manage_shifts.php">⏱ Manage Tips</a></li>
        </ul>
    </nav>
    <?php endif; ?>

    <header>
        <h1>🍑 PeachTrack System</h1>
        <p>Employee Tips & Performance Report</p>
    </header>

    <?php echo $message; ?>

    <?php if ($_SESSION['role'] == 102): ?>
    <!-- 1. START SHIFT SECTION -->
    <section class="shift-action-box">
        <h3>Shift Management</h3>
        <form method="POST">
            <?php if (!$current_shift_id): ?>
                <button type="submit" name="start_shift" style="background-color: #2ecc71;">▶ Start New Shift</button>
            <?php else: ?>
                <p>Status: 🟢 <strong>Active Shift #<?php echo $current_shift_id; ?></strong></p>
                <button type="submit" name="start_shift" style="background-color: #95a5a6;" onclick="return confirm('Start a new shift? This will replace your current active ID.')">Start Different Shift</button>
            <?php endif; ?>
        </form>
    </section>

    <!-- 2. LOG TIP FORM -->
    <section>
        <h2>Log New Tip</h2>
        <form method="POST">
            <div class="form-group">
                <label>Current Shift ID</label>
                <!-- This is now readonly and auto-populated -->
                <input type="number" name="shift_id" value="<?php echo $current_shift_id; ?>" class="readonly-input" readonly required>
                <small>Shift ID is generated automatically when you Start Shift.</small>
            </div>
            <div class="form-group">
                <label>Tip Amount ($)</label>
                <input type="number" step="0.01" name="tip_amount" placeholder="0.00" required>
            </div>
			 <div class="form-group">
                <label>Total Sales ($)</label>
                <input type="number" step="0.01" name="sale_amount" placeholder="0.00" required>
            </div>
            <div class="form-group">
                <label>Payment Type</label>
                <select name="is_cash">
                    <option value="1">Cash</option>
                    <option value="0">Electronic (Card)</option>
                </select>
            </div>
            <button type="submit" name="submit_tip">Submit Tips</button>
        </form>
    </section>
<br>
    <!-- 3. RECENT TIPS TABLE -->
    <section>
        <h2>Recent Tip Report</h2>
        <table>
            <thead>
                <tr>
                    <th>Tip ID</th>
                    <th>Shift ID</th>
                    <th>Tip Amount</th>
					<th>Sales Amount</th>
                    <th>Method</th>
                </tr>
            </thead>
            <tbody>
               <?php
// 1. UPDATED SQL: Added s.Sale_Amount to the SELECT statement
$stmt = $conn->prepare("SELECT t.*, s.Sale_Amount 
                        FROM TIP t 
                        JOIN SHIFT s ON t.Shift_ID = s.Shift_ID 
                        WHERE s.Employee_ID = ? 
                        ORDER BY t.Tip_ID DESC LIMIT 5");

$stmt->bind_param("i", $_SESSION['id']);
$stmt->execute();
$result = $stmt->get_result();

while($row = $result->fetch_assoc()) {
    $method = $row['Is_It_Cash'] ? 'Cash' : 'Electronic';
    
    // 2. FORMATTING: Use number_format to make it look like currency
    $tip_display = number_format($row['Tip_Amount'], 2);
    $sale_display = number_format($row['Sale_Amount'], 2);

    echo "<tr>
            <td>{$row['Tip_ID']}</td>
            <td>{$row['Shift_ID']}</td>
            <td>\${$tip_display}</td>
            <td>\${$sale_display}</td>
            <td>$method</td>
          </tr>";
}
?>
            </tbody>
        </table>
    </section>
    <?php endif; ?>
</div>

</body>
</html>