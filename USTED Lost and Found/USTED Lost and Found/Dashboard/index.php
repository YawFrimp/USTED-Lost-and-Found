<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// Count records
function getCount($conn, $table) {
    $allowed_tables = ["users", "lost_items", "found", "claims"];

    if (!in_array($table, $allowed_tables)) {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM `$table`");

    if ($result) {
        return (int) $result->fetch_assoc()['total'];
    }

    return 0;
}

// Dashboard statistics
$total_users = getCount($conn, "users");
$total_lost = getCount($conn, "lost_items");
$total_found = getCount($conn, "found");
$total_claims = getCount($conn, "claims");

$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'student';

// Claim statistics
$pending_claims = 0;
$approved_claims = 0;
$rejected_claims = 0;

$status_query = $conn->query(
    "SELECT status, COUNT(*) AS total
     FROM claims
     GROUP BY status"
);

if ($status_query) {
    while ($row = $status_query->fetch_assoc()) {
        $status = strtolower($row['status']);

        if ($status === 'pending') {
            $pending_claims = (int) $row['total'];
        } elseif ($status === 'approved') {
            $approved_claims = (int) $row['total'];
        } elseif ($status === 'rejected') {
            $rejected_claims = (int) $row['total'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard | USTED Lost and Found</title>

<link rel="stylesheet" href="../assets/css/style.css">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    background: #f4f6fa;
    font-family: Arial, sans-serif;
    display: flex;
    flex-direction: column;
    color: #263445;
}

/* TOP BAR */

.topbar {
    background: #123b64;
    color: white;
    padding: 20px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.topbar h2 {
    margin: 0;
    font-size: 22px;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 18px;
}

.account-info {
    text-align: right;
}

.account-info strong {
    display: block;
    font-size: 14px;
}

.account-info small {
    color: #d5e3f0;
    text-transform: capitalize;
}

.topbar a {
    color: white;
    text-decoration: none;
    background: #dc3545;
    padding: 10px 16px;
    border-radius: 6px;
    font-size: 13px;
}

.topbar a:hover {
    background: #bd2130;
}

/* MAIN CONTENT */

.dashboard-container {
    padding: 30px;
    flex: 1;
    width: 100%;
    max-width: 1600px;
    margin: auto;
}

/* WELCOME */

.welcome {
    margin-bottom: 30px;
}

.welcome h1 {
    color: #123b64;
    font-size: 28px;
    margin-bottom: 8px;
}

.welcome p {
    color: #777;
    line-height: 1.6;
    margin: 5px 0;
}

/* STATISTICS */

.stats-container {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 23px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 3px solid transparent;
    transition: 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 7px 18px rgba(0,0,0,0.09);
}

.stat-card h3 {
    color: #777;
    font-size: 14px;
    font-weight: normal;
    margin: 0 0 12px;
}

.stat-card h1 {
    color: #123b64;
    font-size: 32px;
    margin: 0;
}

.stat-icon {
    width: 53px;
    height: 53px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    font-size: 22px;
}

.users-card {
    border-bottom-color: #2364a5;
}

.users-card .stat-icon {
    background: #e5eefb;
    color: #2364a5;
}

.lost-card {
    border-bottom-color: #e68a22;
}

.lost-card .stat-icon {
    background: #fff0df;
    color: #e68a22;
}

.found-card {
    border-bottom-color: #21965b;
}

.found-card .stat-icon {
    background: #e1f5eb;
    color: #21965b;
}

.claims-card {
    border-bottom-color: #7953c8;
}

.claims-card .stat-icon {
    background: #eee8ff;
    color: #7953c8;
}

/* CHART SECTION */

.charts-container {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 22px;
    margin-bottom: 30px;
}

.chart-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.chart-card h3 {
    color: #123b64;
    margin: 0 0 8px;
    font-size: 17px;
}

.chart-card p {
    color: #888;
    font-size: 13px;
    margin-bottom: 20px;
}

.chart-box {
    position: relative;
    height: 300px;
}

/* QUICK ACCESS */

.quick-access {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
    margin-bottom: 25px;
}

.quick-access h3 {
    color: #123b64;
    margin-top: 0;
    margin-bottom: 20px;
}

.quick-links {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 15px;
}

.quick-links a {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 17px;
    border: 1px solid #e5eaf0;
    border-radius: 9px;
    text-decoration: none;
    color: #123b64;
    transition: 0.3s;
    font-size: 14px;
}

.quick-links a:hover {
    background: #eef4fa;
    border-color: #123b64;
}

.quick-links i {
    font-size: 21px;
}

/* FOOTER */

.dashboard-container + footer {
    margin-top: auto;
}

/* RESPONSIVE */

@media (max-width: 1050px) {

    .stats-container {
        grid-template-columns: repeat(2, 1fr);
    }

    .charts-container {
        grid-template-columns: 1fr;
    }

}

@media (max-width: 600px) {

    .topbar {
        padding: 17px;
        flex-direction: column;
        gap: 15px;
    }

    .topbar h2 {
        font-size: 19px;
    }

    .dashboard-container {
        padding: 18px;
    }

    .welcome h1 {
        font-size: 23px;
    }

    .stats-container {
        grid-template-columns: 1fr;
    }

    .topbar-right {
        width: 100%;
        justify-content: space-between;
    }

    .chart-card {
        padding: 17px;
    }

    .chart-box {
        height: 260px;
    }

}

</style>

</head>

<body>

<?php require_once "../includes/navbar.php"; ?>

<!-- TOP BAR -->

<div class="topbar">

    <h2>
        <i class="fas fa-search-location"></i>
        USTED Lost and Found
    </h2>

    <div class="topbar-right">

        <div class="account-info">

            <strong>
                <?php echo htmlspecialchars($username); ?>
            </strong>

            <small>
                <?php echo htmlspecialchars(ucfirst($role)); ?>
            </small>

        </div>

        <a href="../login/logout.php">
            <i class="fas fa-sign-out-alt"></i>
            Logout
        </a>

    </div>

</div>


<!-- DASHBOARD CONTENT -->

<div class="dashboard-container">

    <!-- WELCOME -->

    <div class="welcome">

        <h1>
            Welcome back, <?php echo htmlspecialchars($username); ?>!
        </h1>

        <p>
            Welcome to the USTED Campus Lost and Found Management System.
        </p>

        <p>
            Here is an overview of lost belongings, found belongings,
            registered users and submitted claims.
        </p>

    </div>


    <!-- STATISTICS CARDS -->

    <div class="stats-container">

        <div class="stat-card users-card">

            <div>
                <h3>Registered Users</h3>
                <h1><?php echo $total_users; ?></h1>
            </div>

            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>

        </div>


        <div class="stat-card lost-card">

            <div>
                <h3>Lost Items</h3>
                <h1><?php echo $total_lost; ?></h1>
            </div>

            <div class="stat-icon">
                <i class="fas fa-box-open"></i>
            </div>

        </div>


        <div class="stat-card found-card">

            <div>
                <h3>Found Items</h3>
                <h1><?php echo $total_found; ?></h1>
            </div>

            <div class="stat-icon">
                <i class="fas fa-hand-holding"></i>
            </div>

        </div>


        <div class="stat-card claims-card">

            <div>
                <h3>Submitted Claims</h3>
                <h1><?php echo $total_claims; ?></h1>
            </div>

            <div class="stat-icon">
                <i class="fas fa-file-circle-check"></i>
            </div>

        </div>

    </div>


    <!-- CHARTS -->

    <div class="charts-container">

        <div class="chart-card">

            <h3>System Statistics</h3>

            <p>
                Overview of users, lost items, found items and claims.
            </p>

            <div class="chart-box">
                <canvas id="statisticsChart"></canvas>
            </div>

        </div>


        <div class="chart-card">

            <h3>Claims Overview</h3>

            <p>
                Breakdown of claims according to their current status.
            </p>

            <div class="chart-box">
                <canvas id="claimsChart"></canvas>
            </div>

        </div>

    </div>


    <!-- QUICK ACCESS -->

    <div class="quick-access">

        <h3>
            <i class="fas fa-bolt"></i>
            Quick Access
        </h3>

        <div class="quick-links">

            <a href="../lost_items/index.php">
                <i class="fas fa-box-open"></i>
                View Lost Items
            </a>

            <a href="../found_items/index.php">
                <i class="fas fa-hand-holding"></i>
                View Found Items
            </a>

            <a href="../claims/index.php">
                <i class="fas fa-file-alt"></i>
                View Claims
            </a>

            <?php if ($role === 'admin'): ?>

            <a href="../users/index.php">
                <i class="fas fa-users-cog"></i>
                Manage Users
            </a>

            <a href="../categories/index.php">
                <i class="fas fa-list"></i>
                Manage Categories
            </a>

            <?php endif; ?>

        </div>

    </div>

</div>


<!-- CHARTS JAVASCRIPT -->

<script>

// BAR CHART

new Chart(document.getElementById('statisticsChart'), {

    type: 'bar',

    data: {

        labels: [
            'Users',
            'Lost Items',
            'Found Items',
            'Claims'
        ],

        datasets: [{

            label: 'Total Records',

            data: [
                <?php echo $total_users; ?>,
                <?php echo $total_lost; ?>,
                <?php echo $total_found; ?>,
                <?php echo $total_claims; ?>
            ],

            backgroundColor: [
                '#2364a5',
                '#e68a22',
                '#21965b',
                '#7953c8'
            ],

            borderRadius: 7

        }]

    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: false
            }
        },

        scales: {

            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }

        }

    }

});


// DOUGHNUT CHART

new Chart(document.getElementById('claimsChart'), {

    type: 'doughnut',

    data: {

        labels: [
            'Pending',
            'Approved',
            'Rejected'
        ],

        datasets: [{

            data: [
                <?php echo $pending_claims; ?>,
                <?php echo $approved_claims; ?>,
                <?php echo $rejected_claims; ?>
            ],

            backgroundColor: [
                '#e6a23c',
                '#21965b',
                '#dc3545'
            ],

            borderWidth: 3,
            borderColor: '#ffffff'

        }]

    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        plugins: {

            legend: {
                position: 'bottom'
            }

        }

    }

});

</script>


<?php include $_SERVER['DOCUMENT_ROOT'] .
"/USTED Lost and Found/includes/footer.php"; ?>

</body>
</html>