<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

$error = "";

// Check item ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid found item ID.");
}

$id = (int) $_GET['id'];

// Fetch found item
$stmt = $conn->prepare("SELECT * FROM found WHERE found_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$item = $result->fetch_assoc();
$stmt->close();

if (!$item) {
    die("Found item not found.");
}

// Check permissions
if ($role !== 'admin' && (int)$item['user_id'] !== (int)$user_id) {
    die("Access denied. You are not allowed to edit this item.");
}

// Fetch categories
$categories = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name ASC"
);

// Process form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_id = (int) ($_POST['category_id'] ?? 0);
    $item_name = trim($_POST['item_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $date_found = $_POST['date_found'] ?? '';
    $status = $_POST['status'] ?? '';

    $allowed_statuses = ['available', 'claimed', 'returned'];

    // Keep existing image
    $image = $item['image'];
    $new_image_uploaded = false;
    $new_image_path = "";

    // Validate required fields
    if (
        $category_id <= 0 ||
        $item_name === '' ||
        $description === '' ||
        $location === '' ||
        $date_found === '' ||
        !in_array($status, $allowed_statuses, true)
    ) {
        $error = "Please complete all required fields and select a valid status.";
    }

    // Validate category
    if ($error === "") {

        $category_check = $conn->prepare(
            "SELECT category_id FROM categories WHERE category_id = ?"
        );

        $category_check->bind_param("i", $category_id);
        $category_check->execute();

        if ($category_check->get_result()->num_rows === 0) {
            $error = "Please select a valid category.";
        }

        $category_check->close();
    }

    // Process replacement image
    if (
        $error === "" &&
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {

            $error = "There was a problem uploading the image.";

        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {

            $error = "The image must not exceed 5MB.";

        } else {

            $image_info = getimagesize($_FILES['image']['tmp_name']);

            $allowed_mime_types = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            $mime_type = mime_content_type($_FILES['image']['tmp_name']);

            if (
                $image_info === false ||
                !isset($allowed_mime_types[$mime_type])
            ) {

                $error = "Only JPG, PNG, and WEBP images are allowed.";

            } else {

                $upload_dir = dirname(__DIR__) . "/uploads/found_items/";

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $extension = $allowed_mime_types[$mime_type];
                $new_filename = "found_" . uniqid() . "." . $extension;

                $new_image_path = $upload_dir . $new_filename;

                if (
                    move_uploaded_file(
                        $_FILES['image']['tmp_name'],
                        $new_image_path
                    )
                ) {

                    $image = $new_filename;
                    $new_image_uploaded = true;

                } else {

                    $error = "Unable to save the uploaded image.";

                }
            }
        }
    }

    // Update database
    if ($error === "") {

        $update = $conn->prepare(
            "UPDATE found
             SET category_id = ?,
                 item_name = ?,
                 description = ?,
                 location = ?,
                 date_found = ?,
                 image = ?,
                 status = ?
             WHERE found_id = ?"
        );

        $update->bind_param(
            "issssssi",
            $category_id,
            $item_name,
            $description,
            $location,
            $date_found,
            $image,
            $status,
            $id
        );

        if ($update->execute()) {

            $update->close();

            // Delete old image after successful replacement
            if ($new_image_uploaded && !empty($item['image'])) {

                $old_image_path =
                    dirname(__DIR__) .
                    "/uploads/found_items/" .
                    basename($item['image']);

                if (file_exists($old_image_path)) {
                    unlink($old_image_path);
                }
            }

            $_SESSION['success'] = "Found item updated successfully.";

            header("Location: index.php");
            exit();

        } else {

            if ($new_image_uploaded && file_exists($new_image_path)) {
                unlink($new_image_path);
            }

            $error = "Unable to update the found item. Please try again.";

            $update->close();
        }
    }

    // Preserve entered values
    $item['category_id'] = $category_id;
    $item['item_name'] = $item_name;
    $item['description'] = $description;
    $item['location'] = $location;
    $item['date_found'] = $date_found;
    $item['status'] = $status;

    if ($new_image_uploaded && $error !== "") {
        $item['image'] = $image;
    }
}

// Escape output
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Found Item | USTED</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>

        body {
            background: #f4f7fb;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #263445;
        }

        .page-container {
            padding: 30px;
            max-width: 1500px;
            margin: auto;
        }

        /* Page Header */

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

        /* Form Card */

        .form-card {
            background: white;
            border-radius: 14px;
            padding: 30px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #183b5b;
            margin-bottom: 8px;
        }

        .section-description {
            color: #8794a3;
            font-size: 14px;
            margin-bottom: 25px;
        }

        /* Form Fields */

        .form-label {
            font-weight: 600;
            color: #35536e;
            margin-bottom: 9px;
        }

        .form-control,
        .form-select {
            padding: 12px 14px;
            border: 1px solid #dce3eb;
            border-radius: 8px;
            font-size: 14px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #23669d;
            box-shadow: 0 0 0 3px rgba(35,102,157,0.1);
        }

        textarea.form-control {
            min-height: 130px;
            resize: vertical;
        }

        .form-text {
            color: #8794a3;
            font-size: 12px;
        }

        .required {
            color: #dc3545;
        }

        /* Image Section */

        .image-section {
            background: #f8fafc;
            border: 1px solid #e6edf4;
            padding: 20px;
            border-radius: 10px;
        }

        .current-image {
            width: 170px;
            height: 140px;
            object-fit: contain;
            background: white;
            border: 1px solid #dce3eb;
            border-radius: 9px;
            padding: 5px;
            margin-bottom: 15px;
        }

        .no-image {
            width: 170px;
            height: 140px;
            background: #edf2f7;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9aa6b2;
            font-size: 45px;
            margin-bottom: 15px;
        }

        /* Buttons */

        .btn-update {
            background: #123b64;
            color: white;
            border: none;
            padding: 12px 23px;
            border-radius: 8px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-update:hover {
            background: #23669d;
            color: white;
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: #edf2f7;
            color: #35536e;
            padding: 12px 23px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-cancel:hover {
            background: #dce6f0;
            color: #123b64;
        }

        .alert {
            border-radius: 9px;
        }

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
                display: flex;
                flex-direction: column;
            }

            .form-actions .btn,
            .form-actions a {
                width: 100%;
                text-align: center;
            }

        }

    </style>

</head>

<body>

<?php include "../includes/navbar.php"; ?>

<div class="page-container">

    <!-- PAGE HEADER -->

    <div class="page-header">

        <h2>
            <i class="bi bi-pencil-square me-2"></i>
            Edit Found Item
        </h2>

        <p>
            Update the information and details of this found item.
        </p>

    </div>


    <!-- FORM CARD -->

    <div class="form-card">

        <h4 class="section-title">
            <i class="bi bi-box-seam me-2"></i>
            Item Information
        </h4>

        <p class="section-description">
            Make the necessary changes to the found item details below.
        </p>


        <!-- ERROR MESSAGE -->

        <?php if ($error !== ""): ?>

            <div class="alert alert-danger alert-dismissible fade show">

                <i class="bi bi-exclamation-circle me-2"></i>

                <?= e($error) ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
                </button>

            </div>

        <?php endif; ?>


        <!-- EDIT FORM -->

        <form method="POST" enctype="multipart/form-data">

            <div class="row">

                <div class="col-md-6 mb-4">

                    <label class="form-label">
                        Item Name <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        name="item_name"
                        class="form-control"
                        value="<?= e($item['item_name']) ?>"
                        placeholder="Enter item name"
                        required
                    >

                </div>


                <div class="col-md-6 mb-4">

                    <label class="form-label">
                        Category <span class="required">*</span>
                    </label>

                    <select name="category_id" class="form-select" required>

                        <option value="">Select Category</option>

                        <?php while ($category = $categories->fetch_assoc()): ?>

                            <option
                                value="<?= e($category['category_id']) ?>"
                                <?= ($item['category_id'] == $category['category_id']) ? 'selected' : '' ?>
                            >
                                <?= e($category['category_name']) ?>
                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

            </div>


            <!-- DESCRIPTION -->

            <div class="mb-4">

                <label class="form-label">
                    Description <span class="required">*</span>
                </label>

                <textarea
                    name="description"
                    class="form-control"
                    placeholder="Describe the found item..."
                    required
                ><?= e($item['description']) ?></textarea>

            </div>


            <div class="row">

                <div class="col-md-6 mb-4">

                    <label class="form-label">
                        Location Found <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        name="location"
                        class="form-control"
                        value="<?= e($item['location']) ?>"
                        placeholder="Enter location"
                        required
                    >

                </div>


                <div class="col-md-6 mb-4">

                    <label class="form-label">
                        Date Found <span class="required">*</span>
                    </label>

                    <input
                        type="date"
                        name="date_found"
                        class="form-control"
                        value="<?= e($item['date_found']) ?>"
                        required
                    >

                </div>

            </div>


            <!-- STATUS -->

            <div class="mb-4">

                <label class="form-label">
                    Current Status <span class="required">*</span>
                </label>

                <select name="status" class="form-select" required>

                    <option
                        value="available"
                        <?= $item['status'] === 'available' ? 'selected' : '' ?>
                    >
                        Available
                    </option>

                    <option
                        value="claimed"
                        <?= $item['status'] === 'claimed' ? 'selected' : '' ?>
                    >
                        Claimed
                    </option>

                    <option
                        value="returned"
                        <?= $item['status'] === 'returned' ? 'selected' : '' ?>
                    >
                        Returned
                    </option>

                </select>

            </div>


            <!-- IMAGE SECTION -->

            <div class="mb-4">

                <label class="form-label">
                    Item Image
                </label>

                <div class="image-section">

                    <p class="fw-semibold text-secondary mb-2">
                        Current Image
                    </p>

                    <?php if (!empty($item['image'])): ?>

                        <img
                            src="../uploads/found_items/<?= rawurlencode(basename($item['image'])) ?>"
                            class="current-image"
                            alt="Current found item image"
                        >

                    <?php else: ?>

                        <div class="no-image">
                            <i class="bi bi-image"></i>
                        </div>

                        <p class="text-muted small">
                            No image has been uploaded.
                        </p>

                    <?php endif; ?>


                    <label class="form-label d-block mt-2">
                        Replace Image (Optional)
                    </label>

                    <input
                        type="file"
                        name="image"
                        class="form-control"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <div class="form-text mt-2">
                        Accepted formats: JPG, PNG and WEBP.
                        Maximum size: 5MB.
                        Leave empty to keep the current image.
                    </div>

                </div>

            </div>


            <!-- FORM BUTTONS -->

            <div class="form-actions d-flex gap-3 flex-wrap mt-4">

                <button type="submit" class="btn btn-update">

                    <i class="bi bi-check-circle me-2"></i>
                    Update Found Item

                </button>

                <a href="index.php" class="btn-cancel">

                    <i class="bi bi-arrow-left me-2"></i>
                    Cancel

                </a>

            </div>

        </form>

    </div>

</div>


<!-- FOOTER -->

<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>


<!-- Bootstrap JavaScript -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>