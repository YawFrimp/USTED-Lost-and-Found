<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$message = "";
$message_type = "";

// Fetch categories
$categories = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name ASC"
);

if (!$categories) {
    die("Error fetching categories: " . $conn->error);
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $category_id = (int) $_POST['category_id'];
    $item_name = trim($_POST['item_name']);
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    $date_found = $_POST['date_found'];

    // Image must not be NULL
    $image = "";

    // Validate required fields
    if (
        empty($category_id) ||
        empty($item_name) ||
        empty($description) ||
        empty($location) ||
        empty($date_found)
    ) {

        $message = "Please complete all required fields.";
        $message_type = "danger";

    } else {

        // Validate category
        $checkCategory = $conn->prepare(
            "SELECT category_id FROM categories WHERE category_id = ?"
        );

        $checkCategory->bind_param("i", $category_id);
        $checkCategory->execute();

        if ($checkCategory->get_result()->num_rows === 0) {

            $message = "Please select a valid category.";
            $message_type = "danger";

        } else {

            // Handle image upload
            if (
                isset($_FILES['image']) &&
                $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {

                    $message = "There was a problem uploading the image.";
                    $message_type = "danger";

                } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {

                    $message = "Image size must not exceed 5MB.";
                    $message_type = "danger";

                } else {

                    $tmp_name = $_FILES['image']['tmp_name'];

                    $imageInfo = getimagesize($tmp_name);

                    $mimeType = mime_content_type($tmp_name);

                    $allowedTypes = [
                        "image/jpeg" => "jpg",
                        "image/png"  => "png",
                        "image/webp" => "webp"
                    ];

                    if (
                        $imageInfo === false ||
                        !isset($allowedTypes[$mimeType])
                    ) {

                        $message = "Only JPG, PNG and WEBP images are allowed.";
                        $message_type = "danger";

                    } else {

                        $uploadDir = dirname(__DIR__) . "/uploads/found_items/";

                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0775, true);
                        }

                        $image = bin2hex(random_bytes(16)) .
                                 "." . $allowedTypes[$mimeType];

                        $destination = $uploadDir . $image;

                        if (!move_uploaded_file($tmp_name, $destination)) {

                            $message = "Failed to save the uploaded image.";
                            $message_type = "danger";

                            $image = "";
                        }
                    }
                }
            }

            // Insert record if there are no errors
            if (empty($message)) {

                $status = "available";

                $stmt = $conn->prepare(
                    "INSERT INTO found
                    (
                        user_id,
                        category_id,
                        item_name,
                        description,
                        location,
                        date_found,
                        image,
                        status,
                        date_reported
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())"
                );

                $stmt->bind_param(
                    "iissssss",
                    $user_id,
                    $category_id,
                    $item_name,
                    $description,
                    $location,
                    $date_found,
                    $image,
                    $status
                );

                if ($stmt->execute()) {

                    $_SESSION['success'] =
                        "Found item reported successfully!";

                    header("Location: index.php");
                    exit();

                } else {

                    // Remove uploaded image if database insert fails
                    if (!empty($image)) {

                        $imagePath = dirname(__DIR__) .
                                     "/uploads/found_items/" . $image;

                        if (file_exists($imagePath)) {
                            unlink($imagePath);
                        }
                    }

                    $message = "Error reporting found item: " .
                               $stmt->error;

                    $message_type = "danger";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Report Found Item</title>

<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/bootstrap-icons.css">
<link rel="stylesheet" href="../assets/css/style.css">

<style>

body {
    background: #f4f7fb;
    font-family: Arial, sans-serif;
}

.form-container {
    max-width: 850px;
    margin: 30px auto;
}

.form-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.06);
    overflow: hidden;
}

.form-header {
    background: linear-gradient(135deg, #142d4e, #2364a0);
    color: white;
    padding: 25px;
}

.form-header h3 {
    font-weight: 700;
    margin-bottom: 8px;
}

.form-header p {
    color: #dce8f5;
    margin-bottom: 0;
}

.form-body {
    padding: 30px;
}

.form-label {
    font-weight: 600;
    color: #34495e;
}

.form-control,
.form-select {
    padding: 11px;
    border-radius: 7px;
}

.form-control:focus,
.form-select:focus {
    border-color: #2364a0;
    box-shadow: 0 0 0 0.2rem rgba(35,100,160,0.12);
}

.submit-btn {
    background: #2364a0;
    color: white;
    padding: 11px 25px;
    border-radius: 7px;
    font-weight: 600;
}

.submit-btn:hover {
    background: #142d4e;
    color: white;
}

.back-btn {
    border-radius: 7px;
    padding: 11px 20px;
}

@media(max-width: 576px) {
    .form-body {
        padding: 20px;
    }
}

</style>

</head>

<body>

<div class="container form-container">

    <div class="card form-card">

        <!-- FORM HEADER -->

        <div class="form-header">

            <h3>
                <i class="bi bi-box-seam me-2"></i>
                Report Found Item
            </h3>

            <p>
                Provide the details of the item you found.
            </p>

        </div>


        <!-- FORM BODY -->

        <div class="form-body">

            <!-- ERROR MESSAGE -->

            <?php if (!empty($message)): ?>

                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">

                    <?php echo htmlspecialchars($message); ?>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert">
                    </button>

                </div>

            <?php endif; ?>


            <form method="POST"
                  action=""
                  enctype="multipart/form-data">

                <!-- ITEM NAME -->

                <div class="mb-3">

                    <label class="form-label">
                        Item Name <span class="text-danger">*</span>
                    </label>

                    <input
                        type="text"
                        name="item_name"
                        class="form-control"
                        placeholder="Enter item name"
                        value="<?php echo htmlspecialchars($_POST['item_name'] ?? ''); ?>"
                        maxlength="100"
                        required
                    >

                </div>


                <!-- CATEGORY -->

                <div class="mb-3">

                    <label class="form-label">
                        Category <span class="text-danger">*</span>
                    </label>

                    <select name="category_id"
                            class="form-select"
                            required>

                        <option value="">Select Category</option>

                        <?php while ($category = $categories->fetch_assoc()): ?>

                            <option
                                value="<?php echo $category['category_id']; ?>"
                                <?php
                                if (
                                    isset($_POST['category_id']) &&
                                    $_POST['category_id'] == $category['category_id']
                                ) {
                                    echo "selected";
                                }
                                ?>
                            >

                                <?php echo htmlspecialchars($category['category_name']); ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>


                <!-- DESCRIPTION -->

                <div class="mb-3">

                    <label class="form-label">
                        Description <span class="text-danger">*</span>
                    </label>

                    <textarea
                        name="description"
                        class="form-control"
                        rows="4"
                        placeholder="Describe the found item..."
                        required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>

                </div>


                <!-- LOCATION -->

                <div class="mb-3">

                    <label class="form-label">
                        Location Found <span class="text-danger">*</span>
                    </label>

                    <input
                        type="text"
                        name="location"
                        class="form-control"
                        placeholder="Where did you find the item?"
                        value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>"
                        maxlength="150"
                        required
                    >

                </div>


                <!-- DATE FOUND -->

                <div class="mb-3">

                    <label class="form-label">
                        Date Found <span class="text-danger">*</span>
                    </label>

                    <input
                        type="date"
                        name="date_found"
                        class="form-control"
                        value="<?php echo htmlspecialchars($_POST['date_found'] ?? ''); ?>"
                        max="<?php echo date('Y-m-d'); ?>"
                        required
                    >

                </div>


                <!-- IMAGE -->

                <div class="mb-4">

                    <label class="form-label">
                        Item Photograph
                    </label>

                    <input
                        type="file"
                        name="image"
                        class="form-control"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <small class="text-muted">
                        Accepted formats: JPG, PNG and WEBP. Maximum size: 5MB.
                        Photograph is optional.
                    </small>

                </div>


                <!-- BUTTONS -->

                <div class="d-flex justify-content-between flex-wrap gap-2">

                    <a href="index.php"
                       class="btn btn-secondary back-btn">

                        <i class="bi bi-arrow-left me-2"></i>
                        Back

                    </a>


                    <button type="submit"
                            class="btn submit-btn">

                        <i class="bi bi-check-circle me-2"></i>
                        Submit Report

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<script src="../assets/js/bootstrap.bundle.min.js"></script>

</body>
</html>