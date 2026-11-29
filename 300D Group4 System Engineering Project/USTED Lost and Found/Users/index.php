<?php
require_once "../config/session.php";
require_once "../config/database.php";
require_once "../includes/back_to_dashboard.php";

// Check whether user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// Allow administrators only
if ($_SESSION['role'] !== 'admin') {
    die("Access denied. Only administrators can manage users.");
}

// Search functionality
$search = "";

if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

if (!empty($search)) {
    $stmt = $conn->prepare(
        "SELECT user_id, full_name, email, phone, role, date_registered
         FROM users
         WHERE full_name LIKE ?
         OR email LIKE ?
         ORDER BY user_id DESC"
    );

    $search_term = "%" . $search . "%";
    $stmt->bind_param("ss", $search_term, $search_term);
    $stmt->execute();
    $result = $stmt->get_result();

} else {
    $result = $conn->query(
        "SELECT user_id, full_name, email, phone, role, date_registered
         FROM users
         ORDER BY user_id DESC"
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Management | USTED Lost and Found</title>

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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .topbar a {
            color: white;
            text-decoration: none;
        }

        .container {
            padding: 30px;
        }

        .table-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            overflow-x: auto;
        }

        .search-form {
            margin-bottom: 20px;
        }

        .search-form input {
            padding: 10px;
            width: 280px;
            max-width: 70%;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .search-form button {
            padding: 10px 18px;
            background: #123b64;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #123b64;
            color: white;
        }

        tr:hover {
            background: #f1f1f1;
        }

        .action-link {
            text-decoration: none;
            margin-right: 8px;
            color: #123b64;
        }

        .delete-link {
            color: #dc3545;
}

        .page-title {
            color: #123b64;
            margin-bottom: 20px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            text-decoration: none;
            color: #123b64;
        }
    </style>
</head>

<body>

<div class="topbar">
    <h2>USTED Lost and Found</h2>
</div>

<div class="container">

    <h1 class="page-title">User Management</h1>

    <div class="table-container">
        <?php if (isset($_GET['message']) && $_GET['message'] === 'deleted'): ?>

    <div style="background:#d4edda; color:#155724; padding:12px; margin-bottom:15px; border-radius:5px;">
        User deleted successfully!
    </div>

<?php endif; ?>

        <form method="GET" action="index.php" class="search-form">
            <input
                type="text"
                name="search"
                placeholder="Search by name or email"
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit">Search</button>

            <a href="index.php">Reset</a>
        </form>

        <table>
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Date Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($result && $result->num_rows > 0): ?>

                <?php while ($user = $result->fetch_assoc()): ?>

                    <tr>
                        <td><?php echo htmlspecialchars($user['user_id']); ?></td>

                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>

                        <td><?php echo htmlspecialchars($user['email']); ?></td>

                        <td><?php echo htmlspecialchars($user['phone']); ?></td>

                        <td><?php echo htmlspecialchars(ucfirst($user['role'])); ?></td>

                        <td><?php echo htmlspecialchars($user['date_registered']); ?></td>

                        <td>
                            <a class="action-link"
                               href="view.php?id=<?php echo $user['user_id']; ?>">
                                View
                            </a>

                            <a class="action-link"
                               href="edit.php?id=<?php echo $user['user_id']; ?>">
                                Edit
                            </a>

                            <a class="action-link delete-link"
                               href="delete.php?id=<?php echo $user['user_id']; ?>"
                               onclick="return confirm('Are you sure you want to delete this user?');">
                                Delete
                            </a>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7">No users found.</td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>
<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>
</body>
</html>