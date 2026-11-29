<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check whether the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

// Validate the found item ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid found item ID.";
    header("Location: index.php");
    exit();
}

$id = (int) $_GET['id'];

// Fetch the found item
$stmt = $conn->prepare(
    "SELECT user_id, image FROM found WHERE found_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$item = $result->fetch_assoc();
$stmt->close();

// Check whether the item exists
if (!$item) {
    $_SESSION['error'] = "Found item not found.";
    header("Location: index.php");
    exit();
}

// Allow only administrators or the person who reported the item
if ($role !== 'admin' && $item['user_id'] != $user_id) {
    $_SESSION['error'] = "Access denied. You cannot delete this item.";
    header("Location: index.php");
    exit();
}

// Delete the found item from the database
$delete = $conn->prepare(
    "DELETE FROM found WHERE found_id = ?"
);

$delete->bind_param("i", $id);

if ($delete->execute()) {

    // Delete the associated image
    if (!empty($item['image'])) {

        $image_path = dirname(__DIR__) .
            "/uploads/found_items/" .
            basename($item['image']);

        if (file_exists($image_path)) {
            unlink($image_path);
        }
    }

    $_SESSION['success'] = "Found item deleted successfully.";

} else {

    $_SESSION['error'] = "Unable to delete the found item.";
}

$delete->close();

header("Location: index.php");
exit();
?>