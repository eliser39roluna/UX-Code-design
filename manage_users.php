<?php
// Feature 2 & 5: Protected page
include 'header.php';
require_once "db_config.php";
?>
<h2>Manage All Registered Users</h2>
<table>
    <tr><th>ID</th><th>Username</th><th>Background File</th><th>Created Date</th><th>Action</th></tr>
    <?php
    $sql = "SELECT id, username, background_image, created_at FROM users ORDER BY id ASC";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row["id"] . "</td>";
            echo "<td>" . $row["username"] . "</td>";
            echo "<td>" . $row["background_image"] . "</td>";
            echo "<td>" . $row["created_at"] . "</td>";
            // Feature 4: Links to update and delete
            echo "<td>
                    <a href='update_user.php?id=" . $row["id"] . "'>Update</a> | 
                    <a href='delete_user.php?id=" . $row["id"] . "' onclick='return confirm(\"Are you sure?\")'>Delete</a>
                  </td>";
            echo "</tr>";
        }
    } else {
        echo "<tr><td colspan='5'>No users found.</td></tr>";
    }
    $conn->close();
    ?>
</table>

<style>
    table { width: 100%; border-collapse: collapse; margin-top: 15px; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; background: rgba(255,255,255,0.8); color: black; }
    th { background: #4CAF50; color: white; }
</style>

<?php include 'footer.php'; ?>