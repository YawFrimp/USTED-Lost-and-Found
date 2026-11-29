<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// Check item ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid found item ID.");
}

$id = (int) $_GET['id'];

// Fetch found item details
$stmt = $conn->prepare(
    "SELECT
        f.*,
        c.category_name,
        u.full_name
     FROM found f
     LEFT JOIN categories c
        ON f.category_id = c.category_id
     LEFT JOIN users u
        ON f.user_id = u.user_id
     WHERE f.found_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Found item not found.");
}

$item = $result->fetch_assoc();

// Status badge
$status = strtolower($item['status']);

$badge = "secondary";

if ($status === "available") {
    $badge = "warning";
} elseif ($status === "claimed") {
    $badge = "info";
} elseif ($status === "returned") {
    $badge = "success";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>View Found Item</title>

<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/bootstrap-icons.css">
<link rel="stylesheet" href="../assets/css/style.css">

<style>

body {
    background: #f4f7fb;
    font-family: Arial, sans-serif;
}

.view-container {
    max-width: 950px;
    margin: 35px auto;
}

.view-card {
    border: none;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 3px 15px rgba(0,0,0,0.06);
}

.view-header {
    background: linear-gradient(135deg, #142d4e, #2364a0);
    color: white;
    padding: 25px;
}

.view-header h3 {
    font-weight: 700;
    margin-bottom: 8px;
}

.view-header p {
    color: #dce8f5;
    margin-bottom: 0;
}

.view-body {
    padding: 30px;
}

.item-image {
    width: 100%;
    max-height: 380px;
    object-fit: contain;
    background: #f4f7fb;
    border-radius: 10px;
    padding: 10px;
}

.no-image {
    height: 280px;
    background: #f4f7fb;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #9aa6b2;
    font-size: 60px;
}

.detail-label {
    color: #788696;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    margin-bottom: 6px;
}

.detail-value {
    color: #34495e;
    font-size: 15px;
    margin-bottom: 22px;
    word-wrap: break-word;
}

.badge {
    padding: 9px 13px;
    border-radius: 20px;
    font-size: 12px;
}

.back-btn {
    background: #2364a0;
    color: white;
    padding: 11px 22px;
    border-radius: 7px;
}

.back-btn:hover {
    background: #142d4e;
    color: white;
}

@media(max-width: 576px) {
    .view-body {
        padding: 20px;
    }
}

</style>

</head>

<body>

<div class="container view-container">

    <div class="card view-card">

        <!-- HEADER -->

        <div class="view-header">

            <h3>
                <i class="bi bi-box-seam me-2"></i>
                Found Item Details
            </h3>

            <p>
                View complete information about this found item.
            </p>

        </div>


        <!-- BODY -->

        <div class="view-body">

            <div class="row g-4">

                <!-- ITEM IMAGE -->

                <div class="col-md-5">

                    <?php if (!empty($item['image'])): ?>

                        <img
                            src="../uploads/found_items/<?php
                                echo rawurlencode(basename($item['image']));
                            ?>"
                            class="item-image"
                            alt="Found item photograph"
                        >

                    <?php else: ?>

                        <div class="no-image">
                            <i class="bi bi-image"></i>
                        </div>

                    <?php endif; ?>

                </div>


                <!-- ITEM DETAILS -->

                <div class="col-md-7">

                    <div class="detail-label">
                        Item ID
                    </div>

                    <div class="detail-value">
                        #<?php echo (int) $item['found_id']; ?>
                    </div>


                    <div class="detail-label">
                        Item Name
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($item['item_name']); ?>
                    </div>


                    <div class="detail-label">
                        Category
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($item['category_name'] ?? 'N/A'); ?>
                    </div>


                    <div class="detail-label">
                        Reported By
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($item['full_name'] ?? 'Unknown'); ?>
                    </div>


                    <div class="detail-label">
                        Location Found
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($item['location']); ?>
                    </div>


                    <div class="detail-label">
                        Date Found
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($item['date_found']); ?>
                    </div>


                    <div class="detail-label">
                        Current Status
                    </div>

                    <div class="detail-value">

                        <span class="badge bg-<?php echo $badge; ?>">
                            <?php echo htmlspecialchars($status); ?>
                        </span>

                    </div>

                </div>

            </div>


            <!-- DESCRIPTION -->

            <hr class="my-4">

            <div class="detail-label">
                Item Description
            </div>

            <div class="detail-value">
                <?php
                    echo nl2br(htmlspecialchars($item['description']));
                ?>
            </div>


            <!-- DATE REPORTED -->

            <div class="detail-label">
                Date Reported
            </div>

            <div class="detail-value">
                <?php echo htmlspecialchars($item['date_reported']); ?>
            </div>


            <!-- BACK BUTTON -->

            <div class="mt-4">

                <a href="index.php" class="btn back-btn">

                    <i class="bi bi-arrow-left me-2"></i>
                    Back to Found Items

                </a>

            </div>

        </div>

    </div>

</div>


<script src="../assets/js/bootstrap.bundle.min.js"></script>

</body>
</html>