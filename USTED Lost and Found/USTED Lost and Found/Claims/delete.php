<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'student';

// Validate claim ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid claim selected.";
    header("Location: index.php");
    exit();
}

$claim_id = (int) $_GET['id'];

// Administrators can delete any claim.
// Other users can delete only their own pending claims.
if ($role === 'admin') {

    $sql = "DELETE FROM claims WHERE claim_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $claim_id);

} else {

    $sql = "DELETE FROM claims 
            WHERE claim_id = ? 
            AND user_id = ? 
            AND status = 'pending'";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $claim_id, $user_id);
}

// Execute deletion
if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {

        $_SESSION['success'] = "Claim deleted successfully.";

    } else {

        $_SESSION['error'] = "Claim not found or you do not have permission to delete it.";

    }

} else {

    $_SESSION['error'] = "Unable to delete the claim. Please try again.";

}

$stmt->close();

header("Location: index.php");
exit();

?>