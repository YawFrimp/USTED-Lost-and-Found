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
    die("Access denied. Only administrators can add categories.");
}

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_name = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($category_name)) {

        $message = "Category name is required.";
        $message_type = "danger";

    } else {

        // Check whether category already exists
        $check = $conn->prepare(
            "SELECT category_id FROM categories WHERE category_name = ?"
        );

        $check->bind_param("s", $category_name);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "This category already exists.";
            $message_type = "danger";

        } else {

            // Insert new category
            $stmt = $conn->prepare(
                "INSERT INTO categories (category_name, description)
                 VALUES (?, ?)"
            );

            $stmt->bind_param("ss", $category_name, $description);

            if ($stmt->execute()) {

                header("Location: index.php?message=added");
                exit();

            } else {

                $message = "Unable to add category.";
                $message_type = "danger";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Category | USTED Lost and Found</title>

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

        .btn:hover {
            background: #0b2947;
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

        <h2>Add New Category</h2>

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
                    placeholder="Enter category name"
                    value="<?php echo htmlspecialchars($_POST['category_name'] ?? ''); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Description</label>

                <textarea
                    name="description"
                    placeholder="Enter category description"
                ><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>

            <button type="submit" class="btn">
                Save Category
            </button>

        </form>

    </div>

</div>

</body>
</html>