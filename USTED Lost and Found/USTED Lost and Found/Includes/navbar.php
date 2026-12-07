<?php
$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'student';

// Count unread notifications
$unread_count = 0;

if (isset($_SESSION['user_id'])) {
    $user_id = (int) $_SESSION['user_id'];

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM notifications
        WHERE user_id = ? AND status = 'unread'
    ");

    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();
        $unread_count = (int) $row['total'];

        $stmt->close();
    }
}
?>

<style>
.main-navbar {
    background-color: #123b64 !important;
    padding: 15px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    box-shadow: 0 3px 8px rgba(0,0,0,0.15);
}

.main-navbar .nav-brand,
.main-navbar .nav-links a,
.main-navbar .user-info {
    color: #ffffff !important;
    font-weight: bold;
}

.main-navbar .nav-brand {
    font-size: 20px;
    text-decoration: none;
}

.main-navbar .nav-links {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    list-style: none;
    padding: 0;
    margin: 0;
}

.main-navbar .nav-links a {
    display: inline-block;
    text-decoration: none !important;
    padding: 10px 12px;
    border-radius: 5px;
}

.main-navbar .nav-links a:hover {
    background-color: #ffffff;
    color: #123b64 !important;
}

.main-navbar .user-info {
    white-space: nowrap;
}

.main-navbar .notification-badge {
    background-color: #dc3545;
    color: white;
    padding: 3px 7px;
    border-radius: 20px;
    font-size: 12px;
}

@media (max-width: 900px) {
    .main-navbar {
        flex-direction: column;
        align-items: flex-start;
    }

    .main-navbar .nav-links {
        width: 100%;
    }
}
</style>

<nav class="main-navbar">



    <ul class="nav-links">

        <li>
            <a href="../Dashboard/index.php">
                <i class="bi bi-house-door"></i> Dashboard
            </a>
        </li>

        <li>
            <a href="../Lost_items/index.php">
                <i class="bi bi-search"></i> Lost Items
            </a>
        </li>

        <li>
            <a href="../found_items/index.php">
                <i class="bi bi-box-seam"></i> Found Items
            </a>
        </li>

        <li>
            <a href="../search/index.php">
                <i class="bi bi-binoculars"></i> Search
            </a>
        </li>

        <li>
            <a href="../claims/index.php">
                <i class="bi bi-clipboard-check"></i> Claims
            </a>
        </li>

        <?php if ($role === 'admin'): ?>

            <li>
                <a href="../users/index.php">
                    <i class="bi bi-people"></i> Users
                </a>
            </li>

            <li>
                <a href="../categories/index.php">
                    <i class="bi bi-tags"></i> Categories
                </a>
            </li>

        <?php endif; ?>

        <li>
            <a href="../notifications/index.php">
                <i class="bi bi-bell"></i> Notifications

                <?php if ($unread_count > 0): ?>
                    <span class="notification-badge">
                        <?= $unread_count ?>
                    </span>
                <?php endif; ?>
            </a>
        </li>

    </ul>

    <div class="user-info">
        <i class="bi bi-person-circle"></i>
        <?= htmlspecialchars($username) ?>
        (<?= htmlspecialchars(ucfirst($role)) ?>)
    </div>

</nav>