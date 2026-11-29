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

    // Keep the existing image if no new image is uploaded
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
    if (empty($item_name) || empty($category_id) ||
        empty($description) || empty($location) ||
        empty($date_lost)) {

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

            // Delete the previous image if a new one was uploaded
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
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Lost Item</title>

    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<div class="container py-5">

    <div class="card shadow mx-auto" style="max-width: 750px;">

        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">
                <i class="bi bi-pencil-square"></i>
                Edit Lost Item
            </h4>
        </div>

        <div class="card-body">

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <div class="mb-3">
                    <label class="form-label">Item Name</label>

                    <input
                        type="text"
                        name="item_name"
                        class="form-control"
                        value="<?php echo htmlspecialchars($item['item_name']); ?>"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">Category</label>

                    <select name="category_id" class="form-select" required>

                        <option value="">Select Category</option>

                        <?php while ($category = $categories->fetch_assoc()): ?>

                            <option
                                value="<?php echo $category['category_id']; ?>"
                                <?php echo ($item['category_id'] == $category['category_id']) ? 'selected' : ''; ?>
                            >
                                <?php echo htmlspecialchars($category['category_name']); ?>
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>

                    <textarea
                        name="description"
                        class="form-control"
                        rows="4"
                        required
                    ><?php echo htmlspecialchars($item['description']); ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Location Lost</label>

                    <input
                        type="text"
                        name="location"
                        class="form-control"
                        value="<?php echo htmlspecialchars($item['location']); ?>"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">Date Lost</label>

                    <input
                        type="date"
                        name="date_lost"
                        class="form-control"
                        value="<?php echo htmlspecialchars($item['date_lost']); ?>"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">Status</label>

                    <select name="status" class="form-select" required>
                        <?php
                        $statuses = ['open', 'matched', 'recovered', 'closed'];

                        foreach ($statuses as $status_option):
                        ?>
                            <option
                                value="<?php echo $status_option; ?>"
                                <?php echo ($item['status'] == $status_option) ? 'selected' : ''; ?>
                            >
                                <?php echo ucfirst($status_option); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Current Image</label><br>

                    <?php if (!empty($item['image'])): ?>

                        <img
                            src="../uploads/lost_items/<?php echo htmlspecialchars($item['image']); ?>"
                            alt="Lost item"
                            width="120"
                            class="rounded mb-2"
                        >

                    <?php else: ?>

                        <p class="text-muted">No image uploaded.</p>

                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="form-label">Upload New Image (Optional)</label>

                    <input
                        type="file"
                        name="image"
                        class="form-control"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <small class="text-muted">
                        Leave empty to keep the current image. Maximum size: 5MB.
                    </small>
                </div>

                <div class="d-flex justify-content-between">

                    <a href="index.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Item
                    </button>

                </div>

            </form>

        </div>
    </div>

</div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>

</body>
</html>