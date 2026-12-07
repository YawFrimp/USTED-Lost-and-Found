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

// Fetch categories
$categories = $conn->query("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name ASC
");

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_id = (int) ($_POST['category_id'] ?? 0);
    $item_name = trim($_POST['item_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $date_lost = trim($_POST['date_lost'] ?? '');

    $image_name = "";
    $uploaded_path = "";

    // Validate required fields
    if (
        $category_id <= 0 ||
        $item_name === "" ||
        $description === "" ||
        $location === "" ||
        $date_lost === ""
    ) {

        $error = "Please fill in all required fields.";

    } else {

        // Validate category
        $check_category = $conn->prepare("
            SELECT category_id
            FROM categories
            WHERE category_id = ?
        ");

        $check_category->bind_param("i", $category_id);
        $check_category->execute();

        $category_result = $check_category->get_result();

        if ($category_result->num_rows === 0) {
            $error = "Please select a valid category.";
        }

        $check_category->close();

        // Validate date
        if ($error === "") {

            $date_object = DateTime::createFromFormat('Y-m-d', $date_lost);

            if (
                !$date_object ||
                $date_object->format('Y-m-d') !== $date_lost
            ) {

                $error = "Please enter a valid date.";

            } elseif ($date_lost > date('Y-m-d')) {

                $error = "The date lost cannot be in the future.";

            }
        }

        // Handle image upload
        if (
            $error === "" &&
            isset($_FILES['image']) &&
            $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {

                $error = "There was a problem uploading the image.";

            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {

                $error = "Image size must not exceed 5MB.";

            } else {

                $allowed_types = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                $finfo = new finfo(FILEINFO_MIME_TYPE);

                $mime_type = $finfo->file($_FILES['image']['tmp_name']);

                if (!isset($allowed_types[$mime_type])) {

                    $error = "Only JPG, PNG and WEBP images are allowed.";

                } elseif (getimagesize($_FILES['image']['tmp_name']) === false) {

                    $error = "The uploaded file is not a valid image.";

                } else {

                    $upload_directory = dirname(__DIR__) . "/uploads/lost_items/";

                    if (!is_dir($upload_directory)) {
                        mkdir($upload_directory, 0755, true);
                    }

                    $image_name = bin2hex(random_bytes(16)) .
                        "." . $allowed_types[$mime_type];

                    $uploaded_path = $upload_directory . $image_name;

                    if (!move_uploaded_file(
                        $_FILES['image']['tmp_name'],
                        $uploaded_path
                    )) {

                        $error = "Failed to upload the image.";

                        $image_name = "";
                        $uploaded_path = "";

                    }
                }
            }
        }

        // Insert lost item
        if ($error === "") {

            $stmt = $conn->prepare("
                INSERT INTO lost_items
                (
                    user_id,
                    category_id,
                    item_name,
                    description,
                    location,
                    date_lost,
                    image,
                    status,
                    date_reported
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, 'open', NOW())
            ");

            $stmt->bind_param(
                "iisssss",
                $user_id,
                $category_id,
                $item_name,
                $description,
                $location,
                $date_lost,
                $image_name
            );

            if ($stmt->execute()) {

                $_SESSION['success'] = "Lost item reported successfully!";

                $stmt->close();
                $conn->close();

                header("Location: index.php");
                exit();

            } else {

                $error = "Failed to report lost item. Please try again.";

                // Remove uploaded image if database insertion fails
                if (!empty($uploaded_path) && file_exists($uploaded_path)) {
                    unlink($uploaded_path);
                }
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

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Report Lost Item | USTED</title>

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
            padding: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #183b5b;
        }

        .section-subtitle {
            color: #7b8794;
            font-size: 14px;
        }

        .form-label {
            font-weight: 600;
            color: #35536e;
            font-size: 14px;
            margin-bottom: 9px;
        }

        .form-control,
        .form-select {
            padding: 12px 14px;
            border-radius: 8px;
            border: 1px solid #dce3eb;
            color: #536273;
            font-size: 14px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #23669d;
            box-shadow: 0 0 0 3px rgba(35,102,157,0.1);
        }

        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }

        .help-text {
            color: #8794a3;
            font-size: 13px;
            margin-top: 7px;
            display: block;
        }

        /* Buttons */

        .btn-submit {
            background: #123b64;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 8px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-submit:hover {
            background: #23669d;
            color: white;
            transform: translateY(-2px);
        }

        .btn-cancel {
            padding: 12px 22px;
            border-radius: 8px;
            font-weight: 600;
        }

        /* Upload Section */

        .upload-section {
            background: #f8fbff;
            border: 1px dashed #b9cde0;
            border-radius: 10px;
            padding: 20px;
        }

        .upload-icon {
            color: #23669d;
            font-size: 25px;
            margin-bottom: 8px;
        }

        .form-divider {
            border-color: #edf0f4;
            margin: 25px 0;
        }

        /* Responsive */

        @media (max-width: 768px) {

            .page-container {
                padding: 15px;
            }

            .page-header {
                padding: 22px;
            }

            .content-card {
                padding: 18px;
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

            <i class="bi bi-plus-circle me-2"></i>

            Report Lost Item

        </h2>

        <p>
            Provide accurate information about the item you have lost.
        </p>

    </div>


    <!-- FORM CARD -->

    <div class="content-card">

        <div class="mb-4">

            <h4 class="section-title mb-1">

                <i class="bi bi-clipboard-plus me-2"></i>

                Lost Item Information

            </h4>

            <small class="section-subtitle">

                Complete the form below to report your lost item.

            </small>

        </div>


        <!-- ERROR MESSAGE -->

        <?php if ($error !== ""): ?>

            <div class="alert alert-danger alert-dismissible fade show">

                <i class="bi bi-exclamation-circle me-2"></i>

                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
                </button>

            </div>

        <?php endif; ?>


        <form method="POST" enctype="multipart/form-data">

            <div class="row g-4">


                <!-- ITEM NAME -->

                <div class="col-md-6">

                    <label class="form-label" for="item_name">

                        <i class="bi bi-tag me-1"></i>

                        Item Name

                    </label>

                    <input
                        type="text"
                        name="item_name"
                        id="item_name"
                        class="form-control"
                        placeholder="Enter item name"
                        value="<?= htmlspecialchars($_POST['item_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >

                </div>


                <!-- CATEGORY -->

                <div class="col-md-6">

                    <label class="form-label" for="category_id">

                        <i class="bi bi-grid me-1"></i>

                        Item Category

                    </label>

                    <select
                        name="category_id"
                        id="category_id"
                        class="form-select"
                        required
                    >

                        <option value="">
                            -- Select Category --
                        </option>

                        <?php if ($categories): ?>

                            <?php while ($category = $categories->fetch_assoc()): ?>

                                <option
                                    value="<?= (int)$category['category_id'] ?>"
                                    <?= (
                                        ($_POST['category_id'] ?? '') == $category['category_id']
                                    ) ? 'selected' : '' ?>
                                >

                                    <?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?>

                                </option>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </select>

                </div>


                <!-- LOCATION -->

                <div class="col-md-6">

                    <label class="form-label" for="location">

                        <i class="bi bi-geo-alt me-1"></i>

                        Location Where Item Was Lost

                    </label>

                    <input
                        type="text"
                        name="location"
                        id="location"
                        class="form-control"
                        placeholder="Example: Library, Room 20"
                        value="<?= htmlspecialchars($_POST['location'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >

                </div>


                <!-- DATE LOST -->

                <div class="col-md-6">

                    <label class="form-label" for="date_lost">

                        <i class="bi bi-calendar-event me-1"></i>

                        Date Lost

                    </label>

                    <input
                        type="date"
                        name="date_lost"
                        id="date_lost"
                        class="form-control"
                        max="<?= date('Y-m-d') ?>"
                        value="<?= htmlspecialchars($_POST['date_lost'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >

                </div>


                <!-- DESCRIPTION -->

                <div class="col-12">

                    <label class="form-label" for="description">

                        <i class="bi bi-card-text me-1"></i>

                        Item Description

                    </label>

                    <textarea
                        name="description"
                        id="description"
                        class="form-control"
                        placeholder="Describe the item, including its colour, brand and other identifying features..."
                        required
                    ><?= htmlspecialchars($_POST['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                </div>


                <!-- IMAGE UPLOAD -->

                <div class="col-12">

                    <label class="form-label">

                        <i class="bi bi-image me-1"></i>

                        Item Image (Optional)

                    </label>

                    <div class="upload-section">

                        <div class="upload-icon">

                            <i class="bi bi-cloud-arrow-up"></i>

                        </div>

                        <input
                            type="file"
                            name="image"
                            id="image"
                            class="form-control"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                        <small class="help-text">

                            Upload a clear image of the lost item.

                            Allowed formats: JPG, PNG and WEBP.

                            Maximum size: 5MB.

                        </small>

                    </div>

                </div>


                <!-- BUTTONS -->

                <div class="col-12">

                    <hr class="form-divider">

                    <div class="d-flex flex-wrap gap-2">

                        <button
                            type="submit"
                            class="btn btn-submit"
                        >

                            <i class="bi bi-check-circle me-2"></i>

                            Submit Report

                        </button>


                        <a
                            href="index.php"
                            class="btn btn-outline-secondary btn-cancel"
                        >

                            <i class="bi bi-arrow-left me-2"></i>

                            Cancel

                        </a>

                    </div>

                </div>

            </div>

        </form>

    </div>

</div>


<!-- FOOTER -->

<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>