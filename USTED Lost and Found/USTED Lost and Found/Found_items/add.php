<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$error = "";

// Preserve form values
$item_name = "";
$category_id = "";
$description = "";
$location = "";
$date_found = "";

// Fetch categories
$categories_sql = "SELECT category_id, category_name
                   FROM categories
                   ORDER BY category_name ASC";

$categories_result = $conn->query($categories_sql);

// Set today's date as maximum date
$today = date("Y-m-d");

// Process form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $item_name = trim($_POST['item_name'] ?? "");
    $category_id = trim($_POST['category_id'] ?? "");
    $description = trim($_POST['description'] ?? "");
    $location = trim($_POST['location'] ?? "");
    $date_found = trim($_POST['date_found'] ?? "");

    // Validate required fields
    if (
        empty($item_name) ||
        empty($category_id) ||
        empty($description) ||
        empty($location) ||
        empty($date_found)
    ) {

        $error = "Please fill in all required fields.";

    } elseif (!is_numeric($category_id)) {

        $error = "Please select a valid category.";

    } elseif (strtotime($date_found) === false || $date_found > $today) {

        $error = "Please enter a valid date that is not in the future.";

    } else {

        // Verify category exists
        $check_category = $conn->prepare(
            "SELECT category_id FROM categories WHERE category_id = ?"
        );

        $check_category->bind_param("i", $category_id);
        $check_category->execute();

        $category_result = $check_category->get_result();

        if ($category_result->num_rows === 0) {

            $error = "The selected category does not exist.";

        } else {

            $image = "";

            // Handle optional image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {

                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {

                    $error = "There was an error uploading the image.";

                } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {

                    $error = "Image size must not exceed 5MB.";

                } else {

                    $image_info = getimagesize($_FILES['image']['tmp_name']);
                    $mime_type = mime_content_type($_FILES['image']['tmp_name']);

                    $allowed_types = [
                        "image/jpeg" => ".jpg",
                        "image/png" => ".png",
                        "image/webp" => ".webp"
                    ];

                    if (
                        !$image_info ||
                        !isset($allowed_types[$mime_type])
                    ) {

                        $error = "Only JPG, PNG and WEBP images are allowed.";

                    } else {

                        // Create upload directory if it does not exist
                        $upload_dir = "../uploads/found_items/";

                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }

                        // Generate unique image name
                        $image_name = bin2hex(random_bytes(16)) . $allowed_types[$mime_type];

                        $image_path = $upload_dir . $image_name;

                        if (move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {

                            $image = $image_name;

                        } else {

                            $error = "Failed to upload the image.";

                        }

                    }
                }
            }

            // Insert found item into database
            if (empty($error)) {

                $status = "available";

                $sql = "INSERT INTO found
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
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";

                $stmt = $conn->prepare($sql);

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

                    $_SESSION['success'] = "Found item reported successfully.";

                    header("Location: index.php");
                    exit();

                } else {

                    // Delete uploaded image if database insertion fails
                    if (!empty($image) && file_exists($image_path)) {
                        unlink($image_path);
                    }

                    $error = "Failed to report found item. Please try again.";

                }

            }

        }

        $check_category->close();

    }

}

function clean($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Report Found Item | USTED</title>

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

        .section-description {
            color: #8492a1;
            font-size: 14px;
            margin-bottom: 25px;
        }

        /* Form Fields */

        .form-label {
            font-weight: 600;
            color: #35536e;
            margin-bottom: 8px;
        }

        .form-control,
        .form-select {
            padding: 12px 14px;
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
            min-height: 120px;
        }

        .form-text {
            color: #8492a1;
            font-size: 13px;
        }

        /* Image Upload */

        .image-upload-box {
            background: #f8fbff;
            border: 2px dashed #cbd9e7;
            border-radius: 10px;
            padding: 25px;
            text-align: center;
        }

        .image-upload-box i {
            font-size: 35px;
            color: #23669d;
            margin-bottom: 10px;
        }

        .image-upload-box p {
            color: #8492a1;
            font-size: 13px;
            margin-top: 8px;
        }

        /* Buttons */

        .btn-submit {
            background: #23669d;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 8px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-submit:hover {
            background: #123b64;
            color: white;
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: #edf2f7;
            color: #536273;
            border: none;
            padding: 12px 22px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
        }

        .btn-cancel:hover {
            background: #dce5ee;
            color: #263445;
        }

        .required {
            color: #dc3545;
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
            <i class="bi bi-plus-circle me-2"></i>
            Report Found Item
        </h2>

        <p>
            Provide details about an item you have found on campus or within the community.
        </p>

    </div>


    <!-- Form Card -->

    <div class="content-card">

        <div class="mb-4">

            <h4 class="section-title">
                <i class="bi bi-clipboard-plus me-2"></i>
                Found Item Information
            </h4>

            <p class="section-description">
                Complete the form below to report a found item.
                Fields marked with <span class="required">*</span> are required.
            </p>

        </div>


        <!-- Error Message -->

        <?php if (!empty($error)): ?>

            <div class="alert alert-danger alert-dismissible fade show" role="alert">

                <i class="bi bi-exclamation-triangle-fill me-2"></i>

                <?= clean($error) ?>

                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

            </div>

        <?php endif; ?>


        <!-- Found Item Form -->

        <form method="POST" enctype="multipart/form-data">

            <div class="row g-4">


                <!-- Item Name -->

                <div class="col-md-6">

                    <label class="form-label">
                        Item Name <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        name="item_name"
                        class="form-control"
                        maxlength="100"
                        placeholder="Enter the name of the found item"
                        value="<?= clean($item_name) ?>"
                        required
                    >

                </div>


                <!-- Category -->

                <div class="col-md-6">

                    <label class="form-label">
                        Category <span class="required">*</span>
                    </label>

                    <select name="category_id" class="form-select" required>

                        <option value="">Select Category</option>

                        <?php if ($categories_result && $categories_result->num_rows > 0): ?>

                            <?php while ($category = $categories_result->fetch_assoc()): ?>

                                <option
                                    value="<?= (int)$category['category_id'] ?>"
                                    <?= (string)$category_id === (string)$category['category_id'] ? 'selected' : '' ?>
                                >
                                    <?= clean($category['category_name']) ?>
                                </option>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </select>

                </div>


                <!-- Location -->

                <div class="col-md-6">

                    <label class="form-label">
                        Location Found <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        name="location"
                        class="form-control"
                        maxlength="150"
                        placeholder="Where did you find the item?"
                        value="<?= clean($location) ?>"
                        required
                    >

                </div>


                <!-- Date Found -->

                <div class="col-md-6">

                    <label class="form-label">
                        Date Found <span class="required">*</span>
                    </label>

                    <input
                        type="date"
                        name="date_found"
                        class="form-control"
                        max="<?= $today ?>"
                        value="<?= clean($date_found) ?>"
                        required
                    >

                </div>


                <!-- Description -->

                <div class="col-12">

                    <label class="form-label">
                        Description <span class="required">*</span>
                    </label>

                    <textarea
                        name="description"
                        class="form-control"
                        rows="4"
                        placeholder="Provide details that can help identify the found item..."
                        required
                    ><?= clean($description) ?></textarea>

                </div>


                <!-- Image Upload -->

                <div class="col-12">

                    <label class="form-label">
                        Item Image
                    </label>

                    <div class="image-upload-box">

                        <i class="bi bi-cloud-arrow-up d-block"></i>

                        <input
                            type="file"
                            name="image"
                            class="form-control"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                        <p>
                            Upload a clear image of the found item.
                            Accepted formats: JPG, PNG and WEBP.
                            Maximum size: 5MB.
                        </p>

                    </div>

                </div>


                <!-- Buttons -->

                <div class="col-12">

                    <hr>

                    <div class="d-flex justify-content-end flex-wrap gap-2">

                        <a href="index.php" class="btn-cancel">
                            <i class="bi bi-arrow-left me-2"></i>
                            Cancel
                        </a>

                        <button type="submit" class="btn-submit">

                            <i class="bi bi-check-circle me-2"></i>
                            Submit Found Item

                        </button>

                    </div>

                </div>

            </div>

        </form>

    </div>

</div>


<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>