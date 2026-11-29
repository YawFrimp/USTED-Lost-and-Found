<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check whether the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

// Validate claim ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid claim ID.";
    header("Location: index.php");
    exit();
}

$id = (int) $_GET['id'];

// Admins can delete any claim.
// Other users can only delete their own claims while they are still pending.
if ($role === 'admin') {

    $stmt = $conn->prepare("
        DELETE FROM claims
        WHERE claim_id = ?
    ");

    $stmt->bind_param("i", $id);

} else {

    $stmt = $conn->prepare("
        DELETE FROM claims
        WHERE claim_id = ?
          AND user_id = ?
          AND status = 'pending'
    ");

    $stmt->bind_param("ii", $id, $user_id);
}

$stmt->execute();

if ($stmt->affected_rows === 1) {
    $_SESSION['success'] = "Claim deleted successfully.";
} else {
    $_SESSION['error'] = "Claim not found, or you do not have permission to delete it.";
}

$stmt->close();

header("Location: index.php");
exit();
?>