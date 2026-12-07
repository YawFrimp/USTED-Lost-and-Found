**File: `users/delete.php`**

```php
<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check whether user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// Allow administrators only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Only administrators can delete users.");
}

// Validate user ID
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die("Invalid user ID.");
}

$id = (int) $_GET['id'];

// Prevent administrator from deleting their own account
if ($id === (int) $_SESSION['user_id']) {
    die("You cannot delete your own administrator account.");
}

// Check whether user exists
$stmt = $conn->prepare(
    "SELECT user_id FROM users WHERE user_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("User not found.");
}

$stmt->close();

// Delete user
$delete = $conn->prepare(
    "DELETE FROM users WHERE user_id = ?"
);

$delete->bind_param("i", $id);

if ($delete->execute()) {

    header("Location: index.php?message=deleted");
    exit();

} else {

    die("Unable to delete user. This account may have related records in the system.");
}

$delete->close();
?>
```