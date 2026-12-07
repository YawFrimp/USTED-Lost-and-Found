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

$category_name = "";
$description = "";

// Add category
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

// Clean output
function clean($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Category | USTED</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>

        /* GENERAL */

        body {
            background: #f4f7fb;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #263445;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .page-container {
            max-width: 1000px;
            width: 100%;
            margin: auto;
            padding: 30px;
            flex: 1;
        }


        /* PAGE HEADER */

        .page-header {
            background: linear-gradient(135deg, #123b64, #23669d);
            padding: 30px;
            border-radius: 15px;
            color: white;
            margin-bottom: 30px;
            box-shadow: 0 5px 18px rgba(18, 59, 100, 0.15);
        }

        .page-header h2 {
            font-weight: 700;
            margin-bottom: 8px;
        }

        .page-header p {
            margin: 0;
            color: #e0ecf7;
        }


        /* FORM CARD */

        .form-card {
            background: white;
            border-radius: 14px;
            padding: 30px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.05);
        }

        .form-icon {
            width: 55px;
            height: 55px;
            background: #e4effb;
            color: #23669d;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            margin-bottom: 18px;
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #183b5b;
            margin-bottom: 8px;
        }

        .section-description {
            color: #7b8794;
            font-size: 14px;
            margin-bottom: 25px;
        }


        /* FORM FIELDS */

        .form-label {
            font-weight: 600;
            color: #35536e;
            margin-bottom: 9px;
        }

        .form-control {
            padding: 12px 14px;
            border: 1px solid #dce3eb;
            border-radius: 8px;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #23669d;
            box-shadow: 0 0 0 3px rgba(35, 102, 157, 0.1);
        }

        textarea.form-control {
            min-height: 140px;
            resize: vertical;
        }

        .form-text {
            color: #8794a3;
            font-size: 12px;
        }


        /* FORM BUTTONS */

        .form-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
            margin-top: 25px;
        }

        .form-actions .btn {
            font-size: 14px;
            padding: 11px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: 0.2s;
        }

        .btn-save {
            background: #23669d;
            color: white;
            border: none;
        }

        .btn-save:hover {
            background: #123b64;
            color: white;
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: #edf0f4;
            color: #536273;
            border: none;
            text-decoration: none;
        }

        .btn-cancel:hover {
            background: #dce3eb;
            color: #263445;
        }


        /* ALERTS */

        .alert {
            border-radius: 9px;
        }


        /* RESPONSIVE DESIGN */

        @media (max-width: 768px) {

            .page-container {
                padding: 15px;
            }

            .page-header {
                padding: 22px;
            }

            .form-card {
                padding: 20px;
            }

            .form-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .form-actions .btn {
                width: 100%;
                text-align: center;
            }

        }

    </style>

</head>

<body>

    <!-- NAVBAR -->

    <?php include "../includes/navbar.php"; ?>


    <div class="page-container">

        <!-- PAGE HEADER -->

        <div class="page-header">

            <h2>

                <i class="bi bi-plus-circle me-2"></i>
                Add New Category

            </h2>

            <p>
                Create a new category for organising lost and found items.
            </p>

        </div>


        <!-- FORM CARD -->

        <div class="form-card">

            <div class="form-icon">
                <i class="bi bi-tags"></i>
            </div>

            <h4 class="section-title">
                Category Information
            </h4>

            <p class="section-description">
                Enter the category name and provide a short description.
            </p>


            <!-- ERROR MESSAGE -->

            <?php if (!empty($message)): ?>

                <div class="alert alert-<?= clean($message_type) ?> alert-dismissible fade show">

                    <i class="bi bi-exclamation-circle me-2"></i>

                    <?= clean($message) ?>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                    </button>

                </div>

            <?php endif; ?>


            <!-- CATEGORY FORM -->

            <form method="POST" action="">

                <!-- CATEGORY NAME -->

                <div class="mb-4">

                    <label class="form-label">

                        Category Name <span class="text-danger">*</span>

                    </label>

                    <input
                        type="text"
                        name="category_name"
                        class="form-control"
                        placeholder="Example: Electronics"
                        value="<?= clean($category_name) ?>"
                        required
                    >

                    <div class="form-text">
                        Enter a unique name for this category.
                    </div>

                </div>


                <!-- DESCRIPTION -->

                <div class="mb-4">

                    <label class="form-label">
                        Description
                    </label>

                    <textarea
                        name="description"
                        class="form-control"
                        placeholder="Enter a short description of this category..."
                    ><?= clean($description) ?></textarea>

                    <div class="form-text">
                        Briefly explain the types of items that belong to this category.
                    </div>

                </div>


                <!-- FORM BUTTONS -->

                <div class="form-actions">

                    <button type="submit" class="btn btn-save">

                        <i class="bi bi-check-circle me-2"></i>
                        Save Category

                    </button>

                    <a href="index.php" class="btn btn-cancel">

                        <i class="bi bi-arrow-left me-2"></i>
                        Back to Categories

                    </a>

                </div>

            </form>

        </div>

    </div>


    <!-- FOOTER -->

    <?php include $_SERVER['DOCUMENT_ROOT'] .
        "/USTED Lost and Found/includes/footer.php"; ?>


    <!-- BOOTSTRAP JAVASCRIPT -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>