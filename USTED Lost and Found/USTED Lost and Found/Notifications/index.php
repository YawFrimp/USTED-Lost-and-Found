<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Escape output
function clean($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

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

$unread_count = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;

// Count total notifications
$total_stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM notifications
    WHERE user_id = ?
");

$total_stmt->bind_param("i", $user_id);
$total_stmt->execute();

$total_notifications = $total_stmt->get_result()->fetch_assoc()['total'] ?? 0;

$read_count = $total_notifications - $unread_count;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notifications | USTED Lost and Found</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #f4f7fb;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #263445;
        }

        .page-container {
            padding: 30px;
            max-width: 1500px;
            margin: auto;
        }

        /* Page Header */

        .page-header {
            background: linear-gradient(135deg, #123b64, #23669d);
            padding: 30px;
            border-radius: 15px;
            color: white;
            margin-bottom: 30px;
            box-shadow: 0 5px 18px rgba(18, 59, 100, 0.15);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .page-header h2 {
            font-weight: 700;
            margin-bottom: 8px;
        }

        .page-header p {
            margin: 0;
            color: #e0ecf7;
        }

        .btn-report {
            background: white;
            color: #123b64;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-report:hover {
            background: #e7f0f8;
            color: #123b64;
            transform: translateY(-2px);
        }

        /* Statistics */

        .stat-card {
            background: white;
            border-radius: 13px;
            padding: 23px;
            display: flex;
            align-items: center;
            gap: 18px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            transition: 0.3s;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 7px 18px rgba(0,0,0,0.09);
        }

        .stat-icon {
            width: 55px;
            height: 55px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
        }

        .icon-blue {
            background: #e4effb;
            color: #23669d;
        }

        .icon-orange {
            background: #fff0dc;
            color: #e58a19;
        }

        .icon-green {
            background: #e1f5e9;
            color: #269653;
        }

        .stat-card h3 {
            font-size: 25px;
            font-weight: 700;
            margin: 0;
            color: #183b5b;
        }

        .stat-card p {
            color: #7b8794;
            margin: 4px 0 0;
            font-size: 14px;
        }

        /* Notification Section */

        .content-card {
            background: white;
            border-radius: 14px;
            padding: 25px;
            margin-top: 30px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #183b5b;
        }

        .search-box {
            position: relative;
            width: 280px;
            max-width: 100%;
        }

        .search-box input {
            padding: 11px 15px 11px 40px;
            border-radius: 8px;
            border: 1px solid #dce3eb;
            width: 100%;
            outline: none;
        }

        .search-box input:focus {
            border-color: #23669d;
            box-shadow: 0 0 0 3px rgba(35,102,157,0.1);
        }

        .search-box i {
            position: absolute;
            left: 13px;
            top: 13px;
            color: #8794a3;
        }

        /* Notification Cards */

        .notification-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 15px;
            border: 1px solid #e5ebf2;
            border-left: 5px solid #269653;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            transition: 0.3s;
        }

        .notification-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transform: translateY(-2px);
        }

        .notification-card.unread {
            background: #f0f6ff;
            border-left-color: #23669d;
        }

        .notification-icon {
            width: 48px;
            height: 48px;
            min-width: 48px;
            border-radius: 12px;
            background: #e4effb;
            color: #23669d;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .notification-card:not(.unread) .notification-icon {
            background: #e1f5e9;
            color: #269653;
        }

        .notification-message {
            color: #35536e;
            font-size: 15px;
            font-weight: 600;
            line-height: 1.6;
            margin-bottom: 8px;
        }

        .notification-date {
            color: #8794a3;
            font-size: 13px;
        }

        /* Status Badges */

        .status-badge {
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-unread {
            background: #e4effb;
            color: #23669d;
        }

        .status-read {
            background: #def4e6;
            color: #218447;
        }

        /* Action Buttons */

        .btn-mark-read {
            background: #def4e6;
            color: #218447;
            border: none;
            font-size: 12px;
            padding: 7px 11px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
            transition: 0.3s;
        }

        .btn-mark-read:hover {
            background: #269653;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #8492a1;
        }

        .empty-state i {
            font-size: 55px;
            margin-bottom: 15px;
            color: #b8c8d8;
        }

        .empty-state h5 {
            color: #35536e;
            font-weight: 700;
        }

        @media (max-width: 768px) {

            .page-container {
                padding: 15px;
            }

            .page-header {
                padding: 22px;
            }

            .header-content {
                align-items: flex-start;
            }

            .content-card {
                padding: 15px;
            }

            .search-box {
                width: 100%;
            }

            .notification-content {
                flex-wrap: wrap;
            }

            .notification-actions {
                margin-left: 65px;
                margin-top: 12px;
            }

        }

    </style>

</head>

<body>

<?php include "../includes/navbar.php"; ?>

<div class="page-container">

    <!-- Page Header -->

    <div class="page-header">

        <div class="header-content">

            <div>

                <h2>
                    <i class="bi bi-bell me-2"></i>
                    Notifications
                </h2>

                <p>
                    View and manage updates about your lost and found activities.
                </p>

            </div>

            <?php if ($unread_count > 0): ?>

                <a href="index.php?read_all=1"
                   class="btn-report"
                   onclick="return confirm('Mark all notifications as read?')">

                    <i class="bi bi-check-all me-2"></i>
                    Mark All as Read

                </a>

            <?php endif; ?>

        </div>

    </div>


    <!-- Statistics Cards -->

    <div class="row g-4">

        <div class="col-lg-4 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-blue">
                    <i class="bi bi-bell"></i>
                </div>

                <div>
                    <h3><?= (int)$total_notifications ?></h3>
                    <p>Total Notifications</p>
                </div>

            </div>

        </div>


        <div class="col-lg-4 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-orange">
                    <i class="bi bi-envelope"></i>
                </div>

                <div>
                    <h3><?= (int)$unread_count ?></h3>
                    <p>Unread Notifications</p>
                </div>

            </div>

        </div>


        <div class="col-lg-4 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-green">
                    <i class="bi bi-envelope-open"></i>
                </div>

                <div>
                    <h3><?= (int)$read_count ?></h3>
                    <p>Read Notifications</p>
                </div>

            </div>

        </div>

    </div>


    <!-- Notifications Section -->

    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

            <div>

                <h4 class="section-title mb-1">

                    <i class="bi bi-list-ul me-2"></i>
                    All Notifications

                </h4>

                <small class="text-muted">
                    Review your latest notifications and updates.
                </small>

            </div>

            <div class="search-box">

                <i class="bi bi-search"></i>

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Search notifications..."
                    onkeyup="searchNotifications()"
                >

            </div>

        </div>


        <!-- Notifications List -->

        <div id="notificationsList">

            <?php if ($notifications->num_rows > 0): ?>

                <?php while ($row = $notifications->fetch_assoc()): ?>

                    <?php
                    $is_unread = ($row['status'] === 'unread');
                    ?>

                    <div class="notification-card <?= $is_unread ? 'unread' : '' ?>">

                        <div class="d-flex justify-content-between notification-content gap-3">

                            <div class="d-flex gap-3 flex-grow-1">

                                <div class="notification-icon">

                                    <i class="bi bi-bell-fill"></i>

                                </div>

                                <div class="flex-grow-1">

                                    <div class="notification-message">

                                        <?= clean($row['message']) ?>

                                    </div>

                                    <div class="notification-date">

                                        <i class="bi bi-clock me-1"></i>

                                        <?= clean(date(
                                            "d M Y, h:i A",
                                            strtotime($row['date_created'])
                                        )) ?>

                                    </div>

                                </div>

                            </div>


                            <div class="notification-actions text-end">

                                <?php if ($is_unread): ?>

                                    <span class="status-badge status-unread">
                                        Unread
                                    </span>

                                    <br>

                                    <a
                                        href="index.php?read=<?= (int)$row['notification_id'] ?>"
                                        class="btn-mark-read"
                                    >

                                        <i class="bi bi-check-circle me-1"></i>
                                        Mark as Read

                                    </a>

                                <?php else: ?>

                                    <span class="status-badge status-read">
                                        <i class="bi bi-check-circle me-1"></i>
                                        Read
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty-state">

                    <i class="bi bi-bell-slash"></i>

                    <h5>No Notifications Yet</h5>

                    <p>
                        You will see your notifications here when there are updates.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>


<!-- Search Function -->

<script>

function searchNotifications() {

    let input = document.getElementById("searchInput");
    let filter = input.value.toLowerCase();

    let notifications = document.querySelectorAll(".notification-card");

    notifications.forEach(function(notification) {

        let text = notification.textContent.toLowerCase();

        notification.style.display =
            text.includes(filter) ? "" : "none";

    });

}

</script>


<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>