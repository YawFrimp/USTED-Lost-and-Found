<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Check item ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid lost item ID.");
}

$id = (int) $_GET['id'];

// Fetch item
$stmt = $conn->prepare(
    "SELECT user_id, image FROM lost_items WHERE lost_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Lost item not found.");
}

$item = $result->fetch_assoc();

// Allow administrators or the item owner
if ($role !== 'admin' && $item['user_id'] != $user_id) {
    die("Access denied. You cannot delete this item.");
}

// Delete item from database
$delete = $conn->prepare(
    "DELETE FROM lost_items WHERE lost_id = ?"
);

$delete->bind_param("i", $id);

if ($delete->execute()) {

    // Delete uploaded image if it exists
    if (!empty($item['image'])) {

        $imagePath = __DIR__ . "/../uploads/lost_items/" .
                     basename($item['image']);

        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
    }

    $_SESSION['success'] = "Lost item deleted successfully.";

    header("Location: index.php");
    exit();

} else {

    die("Error deleting lost item: " . $conn->error);

}

?>