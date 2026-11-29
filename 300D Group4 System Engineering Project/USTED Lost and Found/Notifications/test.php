<?php

require_once "../config/database.php";
require_once "functions.php";

$user_id = 1;

$message = "This is a test notification.";

if (createNotification($conn, $user_id, $message)) {
    echo "Notification created successfully!";
} else {
    echo "Failed to create notification.";
}

?>