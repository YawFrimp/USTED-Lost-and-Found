<?php

/**
 * Create a notification for a user.
 *
 * @param mysqli $conn Database connection
 * @param int $user_id ID of the user receiving the notification
 * @param string $message Notification message
 * @return bool
 */

function createNotification($conn, $user_id, $message)
{
    $sql = "INSERT INTO notifications (user_id, message, status)
            VALUES (?, ?, 'unread')";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("is", $user_id, $message);

    $result = $stmt->execute();

    $stmt->close();

    return $result;
}

?>