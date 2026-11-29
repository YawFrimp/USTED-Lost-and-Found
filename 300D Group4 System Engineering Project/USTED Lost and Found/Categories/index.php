<?php
require_once "../config/session.php";
require_once "../config/database.php";
require_once "../includes/back_to_dashboard.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Only administrators can manage categories.");
}

$search = trim($_GET['search'] ?? '');

if (!empty($search)) {

    $stmt = $conn->prepare(
        "SELECT * FROM categories
         WHERE category_name LIKE ?
         ORDER BY category_id DESC"
    );

    $search_term = "%" . $search . "%";
    $stmt->bind_param("s", $search_term);
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $result = $conn->query(
        "SELECT * FROM categories ORDER BY category_id DESC"
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Categories Management | USTED Lost and Found</title>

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
            padding: 30px;
        }

        .page-title {
            color: #123b64;
            margin-bottom: 20px;
        }

        .table-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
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

        button, .add-btn {
            padding: 10px 18px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
        }

        .search-btn {
            background: #123b64;
            color: white;
        }

        .add-btn {
            background: #198754;
            color: white;
            display: inline-block;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 500px;
        }

        th, td {
            padding: 13px;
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
            margin-right: 10px;
            color: #123b64;
        }

        .delete-link {
            color: #dc3545;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            text-decoration: none;
            color: #123b64;
        }

        .message {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<div class="topbar">
    <h2>USTED Lost and Found</h2>
</div>

<div class="container">

    <h1 class="page-title">Categories Management</h1>

    <div class="table-container">

        <?php if (isset($_GET['message']) && $_GET['message'] === 'added'): ?>
            <div class="message">Category added successfully!</div>
        <?php elseif (isset($_GET['message']) && $_GET['message'] === 'updated'): ?>
            <div class="message">Category updated successfully!</div>
        <?php elseif (isset($_GET['message']) && $_GET['message'] === 'deleted'): ?>
            <div class="message">Category deleted successfully!</div>
        <?php endif; ?>

        <a href="add.php" class="add-btn">+ Add New Category</a>

        <form method="GET" action="index.php" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search category..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit" class="search-btn">Search</button>

            <a href="index.php">Reset</a>

        </form>

        <table>

            <thead>
                <tr>
                    <th>Category ID</th>
                    <th>Category Name</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($category = $result->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($category['category_id']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($category['category_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($category['description'] ?? ''); ?>
                            </td>

                            <td>

                                <a class="action-link"
                                   href="edit.php?id=<?php echo $category['category_id']; ?>">
                                    Edit
                                </a>

                                <a class="action-link delete-link"
                                   href="delete.php?id=<?php echo $category['category_id']; ?>"
                                   onclick="return confirm('Are you sure you want to delete this category?');">
                                    Delete
                                </a>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4">No categories found.</td>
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