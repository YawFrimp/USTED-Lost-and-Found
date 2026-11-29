<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check whether the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// Function to count records in a table
function getCount($conn, $table) {
    $allowed_tables = [
        "users",
        "lost_items",
        "found",
        "claims"
    ];

    if (!in_array($table, $allowed_tables)) {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM `$table`");

    if ($result) {
        $row = $result->fetch_assoc();
        return $row['total'];
    }

    return 0;
}

// Dashboard statistics
$total_users = getCount($conn, "users");
$total_lost = getCount($conn, "lost_items");
$total_found = getCount($conn, "found");
$total_claims = getCount($conn, "claims");

$username = $_SESSION['username'];
$role = $_SESSION['role'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | USTED Lost and Found</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
                margin: 0;
                min-height: 100vh;
                background: #f4f6f9;
                font-family: Arial, sans-serif;
                display: flex;
                flex-direction: column;
        }

        .topbar {
            background: #123b64;
            color: white;
            padding: 18px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .topbar h2 {
            margin: 0;
            font-size: 22px;
        }

        .topbar a {
            color: white;
            text-decoration: none;
            background: #dc3545;
            padding: 9px 15px;
            border-radius: 5px;
        }

        .dashboard-container {
            padding: 30px;
            flex: 1;
        }

        .welcome {
            margin-bottom: 30px;
        }

        .welcome h1 {
            color: #123b64;
            margin-bottom: 8px;
        }

        .welcome p {
            color: #666;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            border-left: 5px solid #123b64;
        }

        .stat-card h3 {
            color: #666;
            font-size: 16px;
            margin-top: 0;
        }

        .stat-card h1 {
            color: #123b64;
            font-size: 35px;
            margin-bottom: 0;
        }


        @media (max-width: 600px) {
            .topbar {
                padding: 15px;
                flex-direction: column;
                gap: 15px;
            }

            .dashboard-container {
                padding: 20px;
            }
        }
    </style>
</head>

<body>
    <?php require_once "../includes/navbar.php"; ?>

    <div class="topbar">
        <h2>USTED Lost and Found</h2>

        <a href="../login/logout.php">Logout</a>
    </div>

    <div class="dashboard-container">

        <div class="welcome">
            <h1>Welcome, <?php echo htmlspecialchars($username); ?>!</h1>

            <p>
                Account Type:
                <strong><?php echo htmlspecialchars(ucfirst($role)); ?></strong>
            </p>

            <p>
                Welcome to the USTED Campus Lost and Found Management System.
                Manage and keep track of lost and found belongings on campus.
            </p>
        </div>

        <div class="stats-container">

            <div class="stat-card">
                <h3>Registered Users</h3>
                <h1><?php echo $total_users; ?></h1>
            </div>

            <div class="stat-card">
                <h3>Lost Items</h3>
                <h1><?php echo $total_lost; ?></h1>
            </div>

            <div class="stat-card">
                <h3>Found Items</h3>
                <h1><?php echo $total_found; ?></h1>
            </div>

            <div class="stat-card">
                <h3>Submitted Claims</h3>
                <h1><?php echo $total_claims; ?></h1>
            </div>

        </div>

    </div>

    <?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>

</body>
</html>