<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check whether user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// Check administrator permission
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Only administrators can view user details.");
}

// Validate user ID
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die("Invalid user ID.");
}

$id = (int) $_GET['id'];

// Retrieve user information
$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, phone, role, date_registered
     FROM users
     WHERE user_id = ?"
);

if (!$stmt) {
    die("Database query error: " . $conn->error);
}

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("No user was found with ID: " . htmlspecialchars((string)$id));
}

$user = $result->fetch_assoc();

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View User | USTED Lost and Found</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
            margin: 0;
        }

        .topbar {
            background: #123b64;
            color: white;
            padding: 18px 30px;
        }

        .container {
            max-width: 750px;
            margin: 40px auto;
            padding: 20px;
        }

        .user-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        .user-card h2 {
            color: #123b64;
            margin-bottom: 25px;
        }

        .detail {
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }

        .detail strong {
            display: inline-block;
            width: 180px;
            color: #444;
        }

        .btn {
            display: inline-block;
            margin-top: 25px;
            padding: 11px 20px;
            background: #123b64;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .btn:hover {
            background: #0b2947;
        }
    </style>
</head>

<body>

    <div class="topbar">
        <h2>USTED Lost and Found</h2>
    </div>

    <div class="container">

        <div class="user-card">

            <h2>User Details</h2>

            <div class="detail">
                <strong>User ID:</strong>
                <?php echo htmlspecialchars((string)$user['user_id']); ?>
            </div>

            <div class="detail">
                <strong>Full Name:</strong>
                <?php echo htmlspecialchars($user['full_name']); ?>
            </div>

            <div class="detail">
                <strong>Email Address:</strong>
                <?php echo htmlspecialchars($user['email']); ?>
            </div>

            <div class="detail">
                <strong>Phone Number:</strong>
                <?php echo htmlspecialchars($user['phone']); ?>
            </div>

            <div class="detail">
                <strong>Account Type:</strong>
                <?php echo htmlspecialchars(ucfirst($user['role'])); ?>
            </div>

            <div class="detail">
                <strong>Date Registered:</strong>
                <?php echo htmlspecialchars($user['date_registered']); ?>
            </div>

            <a href="index.php" class="btn">
                Back to Users
            </a>

        </div>

    </div>

</body>
</html>