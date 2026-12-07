<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check whether user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Get item ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$item_id = intval($_GET['id']);

// Fetch lost item
$stmt = $conn->prepare("SELECT * FROM lost_items WHERE lost_id = ?");
$stmt->bind_param("i", $item_id);
$stmt->execute();

$result = $stmt->get_result();
$item = $result->fetch_assoc();

if (!$item) {
    die("Lost item not found.");
}

// Allow administrators or the person who reported the item
if ($role !== 'admin' && $item['user_id'] != $user_id) {
    die("Access denied. You cannot edit this report.");
}

// Fetch categories
$categories = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name ASC"
);

$error = "";

// Update item
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $item_name = trim($_POST['item_name']);
    $category_id = intval($_POST['category_id']);
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    $date_lost = $_POST['date_lost'];
    $status = $_POST['status'];

    // Keep existing image if no new image is uploaded
    $image = $item['image'];

    $upload_dir = "../uploads/lost_items/";

    // Handle new image upload
    if (!empty($_FILES['image']['name'])) {

        $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
        $file_type = mime_content_type($_FILES['image']['tmp_name']);

        if (!in_array($file_type, $allowed_types)) {
            $error = "Only JPG, PNG and WEBP images are allowed.";

        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            $error = "Image size must not exceed 5MB.";

        } else {

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $extension = strtolower(
                pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION)
            );

            $new_image = uniqid("lost_", true) . "." . $extension;
            $destination = $upload_dir . $new_image;

            if (move_uploaded_file(
                $_FILES['image']['tmp_name'],
                $destination
            )) {
                $image = $new_image;
            } else {
                $error = "Failed to upload the new image.";
            }
        }
    }

    // Validate required fields
    if (
        empty($item_name) ||
        empty($category_id) ||
        empty($description) ||
        empty($location) ||
        empty($date_lost)
    ) {
        $error = "Please fill in all required fields.";
    }

    if (empty($error)) {

        $update = $conn->prepare(
            "UPDATE lost_items
             SET item_name = ?,
                 category_id = ?,
                 description = ?,
                 location = ?,
                 date_lost = ?,
                 image = ?,
                 status = ?
             WHERE lost_id = ?"
        );

        $update->bind_param(
            "sisssssi",
            $item_name,
            $category_id,
            $description,
            $location,
            $date_lost,
            $image,
            $status,
            $item_id
        );

        if ($update->execute()) {

            // Delete previous image if a new one was uploaded
            if (
                !empty($_FILES['image']['name']) &&
                !empty($item['image']) &&
                file_exists($upload_dir . $item['image'])
            ) {
                unlink($upload_dir . $item['image']);
            }

            $_SESSION['success'] = "Lost item updated successfully!";
            header("Location: index.php");
            exit();

        } else {
            $error = "Failed to update lost item.";
        }
    }

    // Keep submitted values if validation fails
    $item['item_name'] = $item_name;
    $item['category_id'] = $category_id;
    $item['description'] = $description;
    $item['location'] = $location;
    $item['date_lost'] = $date_lost;
    $item['status'] = $status;
    $item['image'] = $image;
}

function clean($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Lost Item | USTED</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #f4f7fb;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #263445;
        }

        .page-container {
            padding: 30px;
            max-width: 1100px;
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

        .content-card {
            background: white;
            border-radius: 14px;
            padding: 30px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #183b5b;
            margin-bottom: 5px;
        }

        .form-label {
            color: #35536e;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control,
        .form-select {
            padding: 11px 13px;
            border: 1px solid #dce3eb;
            border-radius: 8px;
            color: #263445;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #23669d;
            box-shadow: 0 0 0 3px rgba(35,102,157,0.1);
        }

        textarea.form-control {
            resize: vertical;
        }

        .form-text {
            color: #8492a1;
            font-size: 13px;
        }

        /* Current Image */

        .current-image-box {
            background: #f4f7fb;
            border: 1px solid #e1e7ee;
            border-radius: 10px;
            padding: 15px;
            display: inline-block;
        }

        .current-image {
            width: 150px;
            height: 130px;
            object-fit: cover;
            border-radius: 8px;
        }

        .no-image {
            width: 150px;
            height: 130px;
            border-radius: 8px;
            background: #e9eff5;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8291a2;
            font-size: 35px;
        }

        /* Buttons */

        .btn-update {
            background: #123b64;
            color: white;
            border: none;
            padding: 11px 22px;
            border-radius: 8px;
            font-weight: 600;
        }

        .btn-update:hover {
            background: #23669d;
            color: white;
        }

        .btn-back {
            background: #e8edf3;
            color: #35536e;
            border: none;
            padding: 11px 22px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
        }

        .btn-back:hover {
            background: #d9e2ec;
            color: #183b5b;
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

            .content-card {
                padding: 20px;
            }

        }

    </style>

</head>

<body>

<?php include "../includes/navbar.php"; ?>

<div class="page-container">

    <!-- Page Header -->

    <div class="page-header">

        <h2>
            <i class="bi bi-pencil-square me-2"></i>
            Edit Lost Item
        </h2>

        <p>
            Update the details, category, image and status of this lost item.
        </p>

    </div>

    <!-- Edit Form -->

    <div class="content-card">

        <div class="mb-4">

            <h4 class="section-title">
                <i class="bi bi-card-list me-2"></i>
                Lost Item Information
            </h4>

            <small class="text-muted">
                Make the necessary changes and save your updates.
            </small>

        </div>

        <?php if (!empty($error)): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-triangle-fill me-2"></i>

                <?= clean($error) ?>

            </div>

        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="row g-4">

                <!-- Item Name -->

                <div class="col-md-6">

                    <label class="form-label">
                        Item Name
                    </label>

                    <input
                        type="text"
                        name="item_name"
                        class="form-control"
                        value="<?= clean($item['item_name']) ?>"
                        placeholder="Enter item name"
                        required
                    >

                </div>

                <!-- Category -->

                <div class="col-md-6">

                    <label class="form-label">
                        Category
                    </label>

                    <select name="category_id" class="form-select" required>

                        <option value="">Select Category</option>

                        <?php while ($category = $categories->fetch_assoc()): ?>

                            <option
                                value="<?= (int)$category['category_id'] ?>"
                                <?= ($item['category_id'] == $category['category_id']) ? 'selected' : '' ?>
                            >
                                <?= clean($category['category_name']) ?>
                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <!-- Description -->

                <div class="col-12">

                    <label class="form-label">
                        Description
                    </label>

                    <textarea
                        name="description"
                        class="form-control"
                        rows="4"
                        placeholder="Describe the lost item..."
                        required
                    ><?= clean($item['description']) ?></textarea>

                </div>

                <!-- Location -->

                <div class="col-md-6">

                    <label class="form-label">
                        Location Lost
                    </label>

                    <input
                        type="text"
                        name="location"
                        class="form-control"
                        value="<?= clean($item['location']) ?>"
                        placeholder="Enter location"
                        required
                    >

                </div>

                <!-- Date Lost -->

                <div class="col-md-6">

                    <label class="form-label">
                        Date Lost
                    </label>

                    <input
                        type="date"
                        name="date_lost"
                        class="form-control"
                        value="<?= clean($item['date_lost']) ?>"
                        required
                    >

                </div>

                <!-- Status -->

                <div class="col-md-6">

                    <label class="form-label">
                        Item Status
                    </label>

                    <select name="status" class="form-select" required>

                        <?php
                        $statuses = ['open', 'matched', 'recovered', 'closed'];

                        foreach ($statuses as $status_option):
                        ?>

                            <option
                                value="<?= $status_option ?>"
                                <?= ($item['status'] == $status_option) ? 'selected' : '' ?>
                            >
                                <?= ucfirst($status_option) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Current Image -->

                <div class="col-md-6">

                    <label class="form-label">
                        Current Image
                    </label>

                    <div>

                        <div class="current-image-box">

                            <?php if (!empty($item['image'])): ?>

                                <img
                                    src="../uploads/lost_items/<?= rawurlencode(basename($item['image'])) ?>"
                                    alt="Lost item"
                                    class="current-image"
                                >

                            <?php else: ?>

                                <div class="no-image">
                                    <i class="bi bi-image"></i>
                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

                <!-- New Image -->

                <div class="col-12">

                    <label class="form-label">
                        Upload New Image (Optional)
                    </label>

                    <input
                        type="file"
                        name="image"
                        class="form-control"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <div class="form-text mt-2">
                        <i class="bi bi-info-circle me-1"></i>
                        Leave empty to keep the current image. Allowed formats: JPG, PNG and WEBP. Maximum size: 5MB.
                    </div>

                </div>

            </div>

            <hr class="my-4">

            <!-- Form Buttons -->

            <div class="d-flex justify-content-between flex-wrap gap-3">

                <a href="index.php" class="btn-back">

                    <i class="bi bi-arrow-left me-1"></i>
                    Back to Lost Items

                </a>

                <button type="submit" class="btn-update">

                    <i class="bi bi-save me-1"></i>
                    Update Lost Item

                </button>

            </div>

        </form>

    </div>

</div>

<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>