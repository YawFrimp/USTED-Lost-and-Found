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

$stmt->close();

// Status badge
$status = strtolower($item['status'] ?? '');

$badge = "secondary";

if ($status === "available") {
    $badge = "warning";
} elseif ($status === "claimed") {
    $badge = "info";
} elseif ($status === "returned") {
    $badge = "success";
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

    <title>Found Item Details | USTED</title>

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

        /* Details Card */

        .details-card {
            background: white;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .card-heading {
            padding: 22px 28px;
            border-bottom: 1px solid #edf0f4;
        }

        .card-heading h5 {
            color: #183b5b;
            font-weight: 700;
            margin: 0;
        }

        .card-body-custom {
            padding: 30px;
        }

        /* Image */

        .image-container {
            background: #f4f7fb;
            border: 1px solid #e6edf4;
            border-radius: 12px;
            min-height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .item-image {
            width: 100%;
            max-height: 380px;
            object-fit: contain;
            padding: 12px;
        }

        .no-image {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #9aa6b2;
            padding: 40px;
        }

        .no-image i {
            font-size: 65px;
            margin-bottom: 12px;
        }

        .no-image span {
            font-size: 14px;
        }

        /* Information */

        .details-heading {
            font-size: 17px;
            font-weight: 700;
            color: #183b5b;
            margin-bottom: 22px;
        }

        .detail-box {
            margin-bottom: 20px;
        }

        .detail-label {
            color: #8794a3;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 6px;
            letter-spacing: 0.4px;
        }

        .detail-value {
            color: #34495e;
            font-size: 15px;
            font-weight: 500;
            word-break: break-word;
        }

        .description-box {
            background: #f8fafc;
            border: 1px solid #e8edf3;
            padding: 20px;
            border-radius: 10px;
            color: #46586a;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        /* Status */

        .status-badge {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: capitalize;
        }

        /* Buttons */

        .btn-back {
            background: #123b64;
            color: white;
            padding: 11px 22px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.3s;
            display: inline-block;
        }

        .btn-back:hover {
            background: #23669d;
            color: white;
            transform: translateY(-2px);
        }

        .section-divider {
            border: 0;
            border-top: 1px solid #e9eef3;
            margin: 28px 0;
        }

        @media (max-width: 768px) {

            .page-container {
                padding: 15px;
            }

            .page-header {
                padding: 22px;
            }

            .card-body-custom {
                padding: 20px;
            }

            .card-heading {
                padding: 20px;
            }

            .image-container {
                min-height: 230px;
            }

            .btn-back {
                display: block;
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
            <i class="bi bi-box-seam me-2"></i>
            Found Item Details
        </h2>

        <p>
            View complete information about this reported found item.
        </p>

    </div>


    <!-- DETAILS CARD -->

    <div class="details-card">

        <div class="card-heading">

            <h5>
                <i class="bi bi-info-circle me-2"></i>
                Item Information
            </h5>

        </div>

        <div class="card-body-custom">

            <div class="row g-4">

                <!-- ITEM IMAGE -->

                <div class="col-md-5">

                    <div class="image-container">

                        <?php if (!empty($item['image'])): ?>

                            <img
                                src="../uploads/found_items/<?= rawurlencode(basename($item['image'])) ?>"
                                class="item-image"
                                alt="Found item photograph"
                            >

                        <?php else: ?>

                            <div class="no-image">

                                <i class="bi bi-image"></i>

                                <span>No image available</span>

                            </div>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- ITEM INFORMATION -->

                <div class="col-md-7">

                    <h5 class="details-heading">
                        General Information
                    </h5>

                    <div class="detail-box">
                        <div class="detail-label">Item ID</div>
                        <div class="detail-value">
                            #<?= (int) $item['found_id'] ?>
                        </div>
                    </div>

                    <div class="detail-box">
                        <div class="detail-label">Item Name</div>
                        <div class="detail-value">
                            <?= clean($item['item_name']) ?>
                        </div>
                    </div>

                    <div class="detail-box">
                        <div class="detail-label">Category</div>
                        <div class="detail-value">
                            <?= clean($item['category_name'] ?? 'N/A') ?>
                        </div>
                    </div>

                    <div class="detail-box">
                        <div class="detail-label">Reported By</div>
                        <div class="detail-value">
                            <?= clean($item['full_name'] ?? 'Unknown') ?>
                        </div>
                    </div>

                    <div class="detail-box">
                        <div class="detail-label">Location Found</div>
                        <div class="detail-value">
                            <?= clean($item['location']) ?>
                        </div>
                    </div>

                    <div class="detail-box">
                        <div class="detail-label">Date Found</div>
                        <div class="detail-value">
                            <?= clean($item['date_found']) ?>
                        </div>
                    </div>

                    <div class="detail-box">
                        <div class="detail-label">Current Status</div>

                        <div class="detail-value">

                            <span class="status-badge bg-<?= clean($badge) ?>">

                                <?= clean($status) ?>

                            </span>

                        </div>
                    </div>

                </div>

            </div>


            <hr class="section-divider">


            <!-- DESCRIPTION -->

            <div class="detail-box">

                <div class="detail-label">
                    Item Description
                </div>

                <div class="description-box">
                    <?= nl2br(clean($item['description'])) ?>
                </div>

            </div>


            <!-- DATE REPORTED -->

            <div class="detail-box mt-4">

                <div class="detail-label">
                    Date Reported
                </div>

                <div class="detail-value">
                    <?= clean($item['date_reported']) ?>
                </div>

            </div>


            <!-- BACK BUTTON -->

            <div class="mt-4">

                <a href="index.php" class="btn-back">

                    <i class="bi bi-arrow-left me-2"></i>
                    Back to Found Items

                </a>

            </div>

        </div>

    </div>

</div>


<!-- FOOTER -->

<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>


<!-- Bootstrap JavaScript -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>