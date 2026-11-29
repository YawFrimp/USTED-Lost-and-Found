<?php
require_once "../config/session.php";
require_once "../config/database.php";
require_once "../includes/back_to_dashboard.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Mark notification as read
if (isset($_GET['read'])) {

    $notification_id = intval($_GET['read']);

    $stmt = $conn->prepare("
        UPDATE notifications
        SET status = 'read'
        WHERE notification_id = ? AND user_id = ?
    ");

    $stmt->bind_param("ii", $notification_id, $user_id);
    $stmt->execute();

    header("Location: index.php");
    exit();
}

// Mark all notifications as read
if (isset($_GET['read_all'])) {

    $stmt = $conn->prepare("
        UPDATE notifications
        SET status = 'read'
        WHERE user_id = ?
    ");

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    header("Location: index.php");
    exit();
}

// Get notifications
$stmt = $conn->prepare("
    SELECT *
    FROM notifications
    WHERE user_id = ?
    ORDER BY date_created DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$notifications = $stmt->get_result();

// Count unread notifications
$count_stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM notifications
    WHERE user_id = ? AND status = 'unread'
");

$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();

$unread_count = $count_stmt->get_result()->fetch_assoc()['total'];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notifications | USTED Lost and Found</title>

    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">

    <style>
        body {
            background: #f4f6f9;
        }

        .page-header {
            background: #173b68;
            color: white;
            padding: 25px;
            border-radius: 10px;
        }

        .notification-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 5px solid #173b68;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .unread {
            background: #eaf2ff;
            border-left-color: #0d6efd;
        }

        .notification-icon {
            font-size: 25px;
            color: #173b68;
        }

        .notification-date {
            color: #777;
            font-size: 13px;
        }
    </style>
</head>

<body>

<div class="container py-4">

    <div class="page-header d-flex justify-content-between align-items-center mb-4">

        <div>
            <h3>
                <i class="bi bi-bell"></i>
                Notifications
            </h3>

            <p class="mb-0">
                You have <?= $unread_count ?> unread notification(s).
            </p>
        </div>

        <?php if ($unread_count > 0): ?>
            <a href="index.php?read_all=1"
               class="btn btn-light"
               onclick="return confirm('Mark all notifications as read?')">

                <i class="bi bi-check-all"></i>
                Mark All as Read

            </a>
        <?php endif; ?>

    </div>


    <?php if ($notifications->num_rows > 0): ?>

        <?php while ($row = $notifications->fetch_assoc()): ?>

            <div class="notification-card
                <?= $row['status'] === 'unread' ? 'unread' : '' ?>">

                <div class="d-flex justify-content-between">

                    <div class="d-flex gap-3">

                        <div class="notification-icon">
                            <i class="bi bi-bell-fill"></i>
                        </div>

                        <div>

                            <h6 class="fw-bold mb-1">
                                <?= htmlspecialchars($row['message']) ?>
                            </h6>

                            <div class="notification-date">
                                <i class="bi bi-clock"></i>

                                <?= date(
                                    "d M Y, h:i A",
                                    strtotime($row['date_created'])
                                ) ?>
                            </div>

                        </div>

                    </div>

                    <div>

                        <?php if ($row['status'] === 'unread'): ?>

                            <span class="badge bg-primary">
                                Unread
                            </span>

                            <a href="index.php?read=<?= $row['notification_id'] ?>"
                               class="btn btn-sm btn-outline-success mt-2">

                                Mark as Read

                            </a>

                        <?php else: ?>

                            <span class="badge bg-success">
                                Read
                            </span>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="alert alert-info text-center p-4">

            <i class="bi bi-bell-slash fs-2"></i>

            <h5 class="mt-2">No Notifications Yet</h5>

            <p class="mb-0">
                You will see your notifications here when there are updates.
            </p>

        </div>

    <?php endif; ?>

</div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>

<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>
</body>
</html>