<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check whether the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

$error = "";

// Check whether an ID was provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid found item ID.");
}

$id = (int) $_GET['id'];

// Fetch the found item
$stmt = $conn->prepare("SELECT * FROM found WHERE found_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$item = $result->fetch_assoc();
$stmt->close();

if (!$item) {
    die("Found item not found.");
}

// Only administrators and the person who reported the item can edit it
if ($role !== 'admin' && $item['user_id'] != $user_id) {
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

    // Keep the existing image unless a new one is uploaded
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

    // Check whether the selected category exists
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

    // Process a replacement image if one was selected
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

    // Update the database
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

            // Delete the old image if a replacement was uploaded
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

    // Keep the entered values if validation fails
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

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Found Item | USTED Lost and Found</title>

    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">

    <style>
        body {
            background: #f3f6fb;
            font-family: Arial, sans-serif;
        }

        .edit-container {
            max-width: 850px;
            margin: 45px auto;
            padding: 0 15px;
        }

        .edit-card {
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 5px 22px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .edit-header {
            background: #173b68;
            color: white;
            padding: 25px 30px;
        }

        .edit-header h3 {
            margin: 0;
            font-weight: 700;
        }

        .edit-header p {
            margin: 8px 0 0;
            color: #dce8f5;
        }

        .edit-body {
            padding: 30px;
        }

        .form-label {
            font-weight: 600;
            color: #26384d;
        }

        .form-control,
        .form-select {
            padding: 11px 13px;
            border-radius: 8px;
        }

        textarea.form-control {
            min-height: 120px;
        }

        .current-image {
            width: 150px;
            height: 120px;
            object-fit: cover;
            border-radius: 9px;
            border: 1px solid #ddd;
            margin-bottom: 12px;
        }

        .btn-update {
            background: #173b68;
            color: white;
            border: none;
            padding: 11px 24px;
            border-radius: 8px;
            font-weight: 600;
        }

        .btn-update:hover {
            background: #102b4d;
            color: white;
        }

        .btn-cancel {
            padding: 11px 24px;
            border-radius: 8px;
        }

        @media (max-width: 576px) {
            .edit-body {
                padding: 20px;
            }

            .edit-header {
                padding: 22px 20px;
            }
        }
    </style>
</head>

<body>

<div class="edit-container">

    <div class="edit-card">

        <div class="edit-header">
            <h3>
                <i class="bi bi-pencil-square"></i>
                Edit Found Item
            </h3>

            <p>Update the information of the reported found item.</p>
        </div>

        <div class="edit-body">

            <?php if ($error !== ""): ?>
                <div class="alert alert-danger">
                    <?php echo e($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <div class="mb-3">
                    <label class="form-label">Item Name</label>

                    <input
                        type="text"
                        name="item_name"
                        class="form-control"
                        value="<?php echo e($item['item_name']); ?>"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">Category</label>

                    <select name="category_id" class="form-select" required>
                        <option value="">Select Category</option>

                        <?php while ($category = $categories->fetch_assoc()): ?>

                            <option
                                value="<?php echo e($category['category_id']); ?>"
                                <?php echo (
                                    $item['category_id'] == $category['category_id']
                                ) ? 'selected' : ''; ?>
                            >
                                <?php echo e($category['category_name']); ?>
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>

                    <textarea
                        name="description"
                        class="form-control"
                        required
                    ><?php echo e($item['description']); ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Location Found</label>

                    <input
                        type="text"
                        name="location"
                        class="form-control"
                        value="<?php echo e($item['location']); ?>"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">Date Found</label>

                    <input
                        type="date"
                        name="date_found"
                        class="form-control"
                        value="<?php echo e($item['date_found']); ?>"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">Status</label>

                    <select name="status" class="form-select" required>

                        <option
                            value="available"
                            <?php echo $item['status'] === 'available' ? 'selected' : ''; ?>
                        >
                            Available
                        </option>

                        <option
                            value="claimed"
                            <?php echo $item['status'] === 'claimed' ? 'selected' : ''; ?>
                        >
                            Claimed
                        </option>

                        <option
                            value="returned"
                            <?php echo $item['status'] === 'returned' ? 'selected' : ''; ?>
                        >
                            Returned
                        </option>

                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label">Current Image</label>
                    <br>

                    <?php if (!empty($item['image'])): ?>

                        <img
                            src="../uploads/found_items/<?php echo rawurlencode(basename($item['image'])); ?>"
                            class="current-image"
                            alt="Current found item image"
                        >

                    <?php else: ?>

                        <p class="text-muted">No image uploaded.</p>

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

                    <small class="text-muted">
                        Accepted formats: JPG, PNG, WEBP. Maximum size: 5MB.
                        Leave empty to keep the current image.
                    </small>
                </div>

                <div class="d-flex gap-2 flex-wrap">

                    <button type="submit" class="btn btn-update">
                        <i class="bi bi-check-circle"></i>
                        Update Found Item
                    </button>

                    <a href="index.php" class="btn btn-secondary btn-cancel">
                        <i class="bi bi-arrow-left"></i>
                        Cancel
                    </a>

                </div>

            </form>

        </div>
    </div>
</div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>

</body>
</html>