<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check whether user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$error = "";

// Fetch categories
$categoryQuery = $conn->query(
    "SELECT category_id, category_name FROM categories ORDER BY category_name ASC"
);

if (!$categoryQuery) {
    die("Error fetching categories: " . $conn->error);
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $user_id = $_SESSION['user_id'];
    $category_id = intval($_POST['category_id']);
    $item_name = trim($_POST['item_name']);
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    $date_lost = $_POST['date_lost'];

    $image = "";
    $destination = "";

    // Validate required fields
    if (
        empty($category_id) ||
        empty($item_name) ||
        empty($description) ||
        empty($location) ||
        empty($date_lost)
    ) {

        $error = "Please fill in all required fields.";

    } else {

        // Validate selected category
        $checkCategory = $conn->prepare(
            "SELECT category_id FROM categories WHERE category_id = ?"
        );

        $checkCategory->bind_param("i", $category_id);
        $checkCategory->execute();

        if ($checkCategory->get_result()->num_rows == 0) {

            $error = "Please select a valid category.";

        }

        $checkCategory->close();

        // Validate date
        if (!$error && $date_lost > date('Y-m-d')) {
            $error = "Date lost cannot be in the future.";
        }

        // Handle image upload
        if (!$error && isset($_FILES['image']) &&
            $_FILES['image']['error'] != UPLOAD_ERR_NO_FILE) {

            if ($_FILES['image']['error'] != UPLOAD_ERR_OK) {

                $error = "There was an error uploading the image.";

            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {

                $error = "Image size must not exceed 5MB.";

            } else {

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                $fileInfo = finfo_open(FILEINFO_MIME_TYPE);

                $mimeType = finfo_file(
                    $fileInfo,
                    $_FILES['image']['tmp_name']
                );

                finfo_close($fileInfo);

                if (!isset($allowedTypes[$mimeType]) ||
                    getimagesize($_FILES['image']['tmp_name']) === false) {

                    $error = "Only JPG, PNG and WEBP images are allowed.";

                } else {

                    // Create upload directory if it doesn't exist
                    $uploadDir = dirname(__DIR__) . "/uploads/lost_items/";

                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    // Generate a unique filename
                    $image = bin2hex(random_bytes(16)) .
                             "." . $allowedTypes[$mimeType];

                    $destination = $uploadDir . $image;

                    if (!move_uploaded_file(
                        $_FILES['image']['tmp_name'],
                        $destination
                    )) {

                        $error = "Failed to save the uploaded image.";
                        $image = NULL;

                    }
                }
            }
        }

        // Insert lost item into database
        if (!$error) {

            $stmt = $conn->prepare(
                "INSERT INTO lost_items
                (user_id, category_id, item_name, description,
                 location, date_lost, image, status, date_reported)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'open', NOW())"
            );

            $stmt->bind_param(
                "iisssss",
                $user_id,
                $category_id,
                $item_name,
                $description,
                $location,
                $date_lost,
                $image
            );

            if ($stmt->execute()) {

                $_SESSION['success'] = "Lost item reported successfully!";

                $stmt->close();
                $conn->close();

                header("Location: index.php");
                exit();

            } else {

                if (!empty($destination) && file_exists($destination)) {
                    unlink($destination);

                }

                $error = "Error reporting lost item: " . $stmt->error;

            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Report Lost Item | USTED Lost and Found</title>

    <link rel="stylesheet"
          href="../assets/css/bootstrap.min.css">

    <link rel="stylesheet"
          href="../assets/css/bootstrap-icons.css">

    <link rel="stylesheet"
          href="../assets/css/style.css">

    <style>

        body {
            background: #f4f6fa;
            font-family: Arial, sans-serif;
        }

        .form-container {
            max-width: 850px;
            margin: 30px auto;
        }

        .form-card {
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        .form-header {
            background: linear-gradient(135deg, #172554, #2563eb);
            color: white;
            padding: 25px;
        }

        .form-header h4 {
            font-weight: bold;
        }

        .form-body {
            padding: 30px;
        }

        .form-label {
            font-weight: 600;
            color: #334155;
        }

        .form-control,
        .form-select {
            padding: 11px;
            border-radius: 7px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 0.2rem rgba(37,99,235,0.12);
        }

        .btn-submit {
            background: #2563eb;
            color: white;
            padding: 11px 25px;
            border-radius: 7px;
        }

        .btn-submit:hover {
            background: #1d4ed8;
            color: white;
        }

        .required {
            color: red;
        }

    </style>

</head>

<body>

<div class="container form-container">

    <!-- Form Header -->

    <div class="mb-3">

        <a href="index.php"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left"></i>
            Back to Lost Items

        </a>

    </div>


    <div class="card form-card">

        <div class="form-header">

            <h4>
                <i class="bi bi-plus-circle me-2"></i>
                Report a Lost Item
            </h4>

            <p class="mb-0">
                Provide the details of the item you lost on campus.
            </p>

        </div>


        <div class="form-body">

            <!-- Error Notification -->

            <?php if (!empty($error)): ?>

                <div class="alert alert-danger alert-dismissible fade show">

                    <i class="bi bi-exclamation-circle me-2"></i>

                    <?= htmlspecialchars($error); ?>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"></button>

                </div>

            <?php endif; ?>


            <!-- Lost Item Form -->

            <form method="POST"
                  action=""
                  enctype="multipart/form-data">

                <div class="row">

                    <!-- Item Name -->

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Item Name <span class="required">*</span>
                        </label>

                        <input type="text"
                               name="item_name"
                               class="form-control"
                               placeholder="e.g. HP Laptop"
                               maxlength="100"
                               value="<?= htmlspecialchars($_POST['item_name'] ?? ''); ?>"
                               required>

                    </div>


                    <!-- Category -->

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Category <span class="required">*</span>
                        </label>

                        <select name="category_id"
                                class="form-select"
                                required>

                            <option value="">
                                Select Category
                            </option>

                            <?php while ($category = $categoryQuery->fetch_assoc()): ?>

                                <option
                                    value="<?= $category['category_id']; ?>"
                                    <?= (($_POST['category_id'] ?? '') == $category['category_id']) ? 'selected' : ''; ?>>

                                    <?= htmlspecialchars($category['category_name']); ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <!-- Description -->

                    <div class="col-12 mb-3">

                        <label class="form-label">
                            Description <span class="required">*</span>
                        </label>

                        <textarea name="description"
                                  class="form-control"
                                  rows="4"
                                  placeholder="Describe the lost item, including its colour, brand and other identifying features."
                                  required><?= htmlspecialchars($_POST['description'] ?? ''); ?></textarea>

                    </div>


                    <!-- Location -->

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Location Lost <span class="required">*</span>
                        </label>

                        <input type="text"
                               name="location"
                               class="form-control"
                               placeholder="e.g. Main Library"
                               maxlength="150"
                               value="<?= htmlspecialchars($_POST['location'] ?? ''); ?>"
                               required>

                    </div>


                    <!-- Date Lost -->

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Date Lost <span class="required">*</span>
                        </label>

                        <input type="date"
                               name="date_lost"
                               class="form-control"
                               max="<?= date('Y-m-d'); ?>"
                               value="<?= htmlspecialchars($_POST['date_lost'] ?? ''); ?>"
                               required>

                    </div>


                    <!-- Image Upload -->

                    <div class="col-12 mb-4">

                        <label class="form-label">
                            Upload Item Photograph
                        </label>

                        <input type="file"
                               name="image"
                               class="form-control"
                               accept=".jpg,.jpeg,.png,.webp">

                        <small class="text-muted">
                            Accepted formats: JPG, PNG and WEBP.
                            Maximum size: 5MB.
                        </small>

                    </div>

                </div>


                <!-- Buttons -->

                <div class="d-flex justify-content-end gap-2">

                    <a href="index.php"
                       class="btn btn-outline-secondary">

                        Cancel

                    </a>

                    <button type="submit"
                            class="btn btn-submit">

                        <i class="bi bi-send me-2"></i>
                        Submit Report

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<script src="../assets/js/bootstrap.bundle.min.js"></script>

<script src="../assets/js/script.js"></script>

</body>
</html>