<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check whether user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// Allow administrators only
if ($_SESSION['role'] !== 'admin') {
    die("Access denied. Only administrators can delete categories.");
}

// Check whether category ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = intval($_GET['id']);

// Delete category using prepared statement
$stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $_SESSION['success'] = "Category deleted successfully!";
    header("Location: index.php");
    exit();
} else {
    $_SESSION['error'] = "Unable to delete category!";
    header("Location: index.php");
    exit();
}
?>