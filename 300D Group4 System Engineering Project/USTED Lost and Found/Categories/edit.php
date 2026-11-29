<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// Allow administrators only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Only administrators can edit categories.");
}

// Check category ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid category ID.");
}

$id = (int) $_GET['id'];

$message = "";
$message_type = "";

// Fetch category details
$stmt = $conn->prepare(
    "SELECT * FROM categories WHERE category_id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$category = $result->fetch_assoc();
$stmt->close();

if (!$category) {
    die("Category not found.");
}

// Update category
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_name = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($category_name)) {
        $message = "Category name is required.";
        $message_type = "danger";
    } else {

        // Check for duplicate category names
        $check = $conn->prepare(
            "SELECT category_id FROM categories
             WHERE category_name = ? AND category_id != ?"
        );

        $check->bind_param("si", $category_name, $id);
        $check->execute();

        $duplicate = $check->get_result();

        if ($duplicate->num_rows > 0) {

            $message = "This category name already exists.";
            $message_type = "danger";

        } else {

            $update = $conn->prepare(
                "UPDATE categories
                 SET category_name = ?, description = ?
                 WHERE category_id = ?"
            );

            $update->bind_param("ssi", $category_name, $description, $id);

            if ($update->execute()) {
                header("Location: index.php?message=updated");
                exit();
            } else {
                $message = "Unable to update category.";
                $message_type = "danger";
            }

            $update->close();
        }

        $check->close();
    }

    // Preserve entered values if validation fails
    $category['category_name'] = $category_name;
    $category['description'] = $description;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Category | USTED Lost and Found</title>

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
            max-width: 650px;
            margin: 40px auto;
            padding: 20px;
        }

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        h2 {
            color: #123b64;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }

        textarea {
            resize: vertical;
            min-height: 110px;
        }

        .btn {
            padding: 12px 20px;
            background: #123b64;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            text-decoration: none;
            color: #123b64;
        }

        .alert {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .danger {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>

<body>

<div class="topbar">
    <h2>USTED Lost and Found</h2>
</div>

<div class="container">

    <a href="index.php" class="back-link">
        &larr; Back to Categories
    </a>

    <div class="form-card">

        <h2>Edit Category</h2>

        <?php if (!empty($message)): ?>
            <div class="alert <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-group">
                <label>Category Name</label>

                <input
                    type="text"
                    name="category_name"
                    value="<?php echo htmlspecialchars($category['category_name']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Description</label>

                <textarea name="description"><?php
                    echo htmlspecialchars($category['description'] ?? '');
                ?></textarea>
            </div>

            <button type="submit" class="btn">
                Update Category
            </button>

        </form>

    </div>

</div>

</body>
</html>