<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Get lost item ID
$lost_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$lost_id || $lost_id <= 0) {
    $_SESSION['error'] = "Invalid lost item ID.";
    header("Location: index.php");
    exit();
}

// Fetch lost item details
$stmt = $conn->prepare("
    SELECT
        l.*,
        c.category_name,
        u.full_name,
        u.email,
        u.phone
    FROM lost_items l
    LEFT JOIN categories c
        ON l.category_id = c.category_id
    LEFT JOIN users u
        ON l.user_id = u.user_id
    WHERE l.lost_id = ?
");

$stmt->bind_param("i", $lost_id);
$stmt->execute();

$result = $stmt->get_result();

$item = $result->fetch_assoc();

$stmt->close();

// Check whether item exists
if (!$item) {
    $_SESSION['error'] = "Lost item not found.";
    header("Location: index.php");
    exit();
}

// Status badge
$status = strtolower($item['status'] ?? '');

$badge_class = 'status-closed';

if ($status === 'open') {
    $badge_class = 'status-open';
} elseif ($status === 'matched') {
    $badge_class = 'status-matched';
} elseif ($status === 'recovered') {
    $badge_class = 'status-recovered';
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

    <title>View Lost Item | USTED</title>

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

        /* Buttons */

        .btn-back {
            background: white;
            color: #123b64;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-back:hover {
            background: #e7f0f8;
            color: #123b64;
            transform: translateY(-2px);
        }

        .btn-edit {
            background: #fff1c9;
            color: #936700;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-edit:hover {
            background: #e5b93e;
            color: #263445;
            transform: translateY(-2px);
        }

        /* Details Card */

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

        /* Item Image */

        .item-image {
            width: 100%;
            height: 350px;
            object-fit: contain;
            border-radius: 12px;
            background: #f4f7fb;
            border: 1px solid #e1e7ee;
            padding: 12px;
        }

        .no-image {
            width: 100%;
            height: 350px;
            border-radius: 12px;
            background: #edf2f7;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8291a2;
            font-size: 65px;
        }

        /* Item Information */

        .item-name {
            color: #183b5b;
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 25px;
            overflow-wrap: anywhere;
        }

        .detail-box {
            background: #f8fafc;
            border: 1px solid #edf1f5;
            border-radius: 10px;
            padding: 15px;
            height: 100%;
            min-height: 90px;
        }

        .detail-label {
            color: #8492a1;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .detail-value {
            color: #35536e;
            font-size: 15px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        /* Status Badges */

        .status-badge {
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            text-transform: capitalize;
        }

        .status-open {
            background: #fff0d9;
            color: #b76b00;
        }

        .status-matched {
            background: #e4efff;
            color: #2361a3;
        }

        .status-recovered {
            background: #def4e6;
            color: #218447;
        }

        .status-closed {
            background: #fce3e3;
            color: #b83232;
        }

        /* Description */

        .description-section {
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #edf0f4;
        }

        .description-box {
            background: #f4f7fb;
            padding: 20px;
            border-radius: 10px;
            color: #536273;
            line-height: 1.8;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            font-size: 15px;
        }

        /* Reporter Information */

        .reporter-section {
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #edf0f4;
        }

        .reporter-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            background: #e4effb;
            color: #23669d;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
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

            .item-image,
            .no-image {
                height: 260px;
            }

            .item-name {
                font-size: 22px;
            }

        }

    </style>

</head>

<body>

<?php include "../includes/navbar.php"; ?>


<div class="page-container">

    <!-- PAGE HEADER -->

    <div class="page-header">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

            <div>

                <h2>

                    <i class="bi bi-eye me-2"></i>

                    Lost Item Details

                </h2>

                <p>
                    View the complete information about this reported lost item.
                </p>

            </div>

            <a href="index.php" class="btn-back">

                <i class="bi bi-arrow-left me-2"></i>

                Back to Lost Items

            </a>

        </div>

    </div>


    <!-- ITEM DETAILS -->

    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

            <div>

                <h4 class="section-title mb-1">

                    <i class="bi bi-info-circle me-2"></i>

                    Item Information

                </h4>

                <small class="section-subtitle">

                    Lost Item #<?= (int)$item['lost_id'] ?>

                </small>

            </div>

            <span class="status-badge <?= $badge_class ?>">

                <?= clean($status) ?>

            </span>

        </div>


        <div class="row g-4">

            <!-- ITEM IMAGE -->

            <div class="col-lg-5">

                <?php if (!empty($item['image'])): ?>

                    <img
                        src="../uploads/lost_items/<?= rawurlencode(basename($item['image'])) ?>"
                        class="item-image"
                        alt="Lost item image"
                    >

                <?php else: ?>

                    <div class="no-image">

                        <i class="bi bi-image"></i>

                    </div>

                <?php endif; ?>

            </div>


            <!-- ITEM DETAILS -->

            <div class="col-lg-7">

                <h3 class="item-name">

                    <?= clean($item['item_name']) ?>

                </h3>


                <div class="row g-3">

                    <!-- ITEM ID -->

                    <div class="col-md-6">

                        <div class="detail-box">

                            <div class="detail-label">

                                <i class="bi bi-hash me-1"></i>

                                Item ID

                            </div>

                            <div class="detail-value">

                                #<?= (int)$item['lost_id'] ?>

                            </div>

                        </div>

                    </div>


                    <!-- CATEGORY -->

                    <div class="col-md-6">

                        <div class="detail-box">

                            <div class="detail-label">

                                <i class="bi bi-grid me-1"></i>

                                Category

                            </div>

                            <div class="detail-value">

                                <?= clean($item['category_name'] ?? 'Uncategorized') ?>

                            </div>

                        </div>

                    </div>


                    <!-- LOCATION -->

                    <div class="col-md-6">

                        <div class="detail-box">

                            <div class="detail-label">

                                <i class="bi bi-geo-alt me-1"></i>

                                Location Lost

                            </div>

                            <div class="detail-value">

                                <?= clean($item['location']) ?>

                            </div>

                        </div>

                    </div>


                    <!-- DATE LOST -->

                    <div class="col-md-6">

                        <div class="detail-box">

                            <div class="detail-label">

                                <i class="bi bi-calendar-event me-1"></i>

                                Date Lost

                            </div>

                            <div class="detail-value">

                                <?= clean($item['date_lost']) ?>

                            </div>

                        </div>

                    </div>


                    <!-- DATE REPORTED -->

                    <div class="col-md-6">

                        <div class="detail-box">

                            <div class="detail-label">

                                <i class="bi bi-calendar-check me-1"></i>

                                Date Reported

                            </div>

                            <div class="detail-value">

                                <?= clean($item['date_reported']) ?>

                            </div>

                        </div>

                    </div>


                    <!-- STATUS -->

                    <div class="col-md-6">

                        <div class="detail-box">

                            <div class="detail-label">

                                <i class="bi bi-clipboard-check me-1"></i>

                                Current Status

                            </div>

                            <div class="detail-value">

                                <span class="status-badge <?= $badge_class ?>">

                                    <?= clean($status) ?>

                                </span>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- DESCRIPTION -->

            <div class="col-12">

                <div class="description-section">

                    <h5 class="section-title mb-3">

                        <i class="bi bi-card-text me-2"></i>

                        Item Description

                    </h5>

                    <div class="description-box">

                        <?= clean($item['description']) ?>

                    </div>

                </div>

            </div>


            <!-- REPORTER INFORMATION -->

            <div class="col-12">

                <div class="reporter-section">

                    <div class="d-flex align-items-center gap-3 mb-4">

                        <div class="reporter-icon">

                            <i class="bi bi-person"></i>

                        </div>

                        <div>

                            <h5 class="section-title mb-1">

                                Reporter Information

                            </h5>

                            <small class="section-subtitle">

                                Contact details of the person who reported this item.

                            </small>

                        </div>

                    </div>


                    <div class="row g-3">

                        <div class="col-md-4">

                            <div class="detail-box">

                                <div class="detail-label">

                                    <i class="bi bi-person me-1"></i>

                                    Reported By

                                </div>

                                <div class="detail-value">

                                    <?= clean($item['full_name'] ?? 'Unknown') ?>

                                </div>

                            </div>

                        </div>


                        <div class="col-md-4">

                            <div class="detail-box">

                                <div class="detail-label">

                                    <i class="bi bi-envelope me-1"></i>

                                    Email Address

                                </div>

                                <div class="detail-value">

                                    <?= clean($item['email'] ?? 'Not available') ?>

                                </div>

                            </div>

                        </div>


                        <div class="col-md-4">

                            <div class="detail-box">

                                <div class="detail-label">

                                    <i class="bi bi-telephone me-1"></i>

                                    Phone Number

                                </div>

                                <div class="detail-value">

                                    <?= clean($item['phone'] ?? 'Not available') ?>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- ACTION BUTTONS -->

            <div class="col-12">

                <hr class="my-3">

                <div class="d-flex flex-wrap gap-2">

                    <a href="index.php" class="btn btn-outline-secondary px-4 py-2">

                        <i class="bi bi-arrow-left me-2"></i>

                        Back to Lost Items

                    </a>


                    <?php if (
                        $role === 'admin' ||
                        (int)$item['user_id'] === (int)$user_id
                    ): ?>

                        <a
                            href="edit.php?id=<?= (int)$item['lost_id'] ?>"
                            class="btn-edit"
                        >

                            <i class="bi bi-pencil-square me-2"></i>

                            Edit Item

                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>


<!-- FOOTER -->

<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>