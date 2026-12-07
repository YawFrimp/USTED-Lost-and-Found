<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

// Validate claim ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid claim ID.");
}

$id = (int) $_GET['id'];

// Fetch claim details
if ($role === 'admin') {

    $stmt = $conn->prepare("
        SELECT
            c.*,
            f.item_name,
            f.description AS item_description,
            f.location,
            f.date_found,
            f.image,
            f.status AS item_status,
            cat.category_name,
            u.full_name
        FROM claims c
        LEFT JOIN found f ON c.found_id = f.found_id
        LEFT JOIN categories cat ON f.category_id = cat.category_id
        LEFT JOIN users u ON c.user_id = u.user_id
        WHERE c.claim_id = ?
    ");

    $stmt->bind_param("i", $id);

} else {

    $stmt = $conn->prepare("
        SELECT
            c.*,
            f.item_name,
            f.description AS item_description,
            f.location,
            f.date_found,
            f.image,
            f.status AS item_status,
            cat.category_name,
            u.full_name
        FROM claims c
        LEFT JOIN found f ON c.found_id = f.found_id
        LEFT JOIN categories cat ON f.category_id = cat.category_id
        LEFT JOIN users u ON c.user_id = u.user_id
        WHERE c.claim_id = ? AND c.user_id = ?
    ");

    $stmt->bind_param("ii", $id, $user_id);
}

$stmt->execute();

$result = $stmt->get_result();
$claim = $result->fetch_assoc();

$stmt->close();

// Check claim
if (!$claim) {
    die("Claim not found or you do not have permission to view it.");
}

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Claim status
$status = strtolower($claim['status'] ?? '');

$status_class = 'status-rejected';
$status_icon = 'x-circle-fill';

if ($status === 'pending') {
    $status_class = 'status-pending';
    $status_icon = 'hourglass-split';
} elseif ($status === 'approved') {
    $status_class = 'status-approved';
    $status_icon = 'check-circle-fill';
}

// Permissions
$is_pending = ($status === 'pending');

$is_owner = (
    (int)$claim['user_id'] === $user_id
);

$can_manage = (
    $role === 'admin' ||
    ($is_owner && $is_pending)
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Claim | USTED Lost and Found</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #f4f7fb;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #263445;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .page-container {
            padding: 30px;
            max-width: 1500px;
            width: 100%;
            margin: auto;
            flex: 1;
        }

        /* Page Header */

        .page-header {
            background: linear-gradient(135deg, #123b64, #23669d);
            padding: 30px;
            border-radius: 15px;
            color: white;
            margin-bottom: 30px;
            box-shadow: 0 5px 18px rgba(18,59,100,0.15);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .page-header h2 {
            font-weight: 700;
            margin-bottom: 8px;
        }

        .page-header p {
            margin: 0;
            color: #e0ecf7;
        }

        .claim-reference {
            color: #e0ecf7;
            font-size: 14px;
            margin-top: 10px;
        }

        .header-icon {
            width: 65px;
            height: 65px;
            border-radius: 12px;
            background: rgba(255,255,255,0.15);
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 32px;
        }

        /* Information Cards */

        .content-card {
            background: white;
            border-radius: 14px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #183b5b;
            padding-bottom: 15px;
            border-bottom: 1px solid #e5ebf2;
            margin-bottom: 22px;
        }

        .section-title i {
            color: #23669d;
            margin-right: 8px;
        }

        /* Detail Boxes */

        .detail-box {
            background: #f7f9fc;
            padding: 16px;
            border-radius: 9px;
            height: 100%;
            min-height: 85px;
        }

        .detail-label {
            color: #7b8794;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 9px;
        }

        .detail-value {
            color: #263445;
            font-size: 15px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .description-box {
            background: #f7f9fc;
            border-left: 4px solid #23669d;
            padding: 18px;
            border-radius: 8px;
            line-height: 1.7;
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

        .status-pending {
            background: #fff0d9;
            color: #b76b00;
        }

        .status-approved {
            background: #def4e6;
            color: #218447;
        }

        .status-rejected {
            background: #fce3e3;
            color: #b83232;
        }

        /* Item Photograph */

        .item-image-container {
            background: #f7f9fc;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }

        .item-image {
            width: 100%;
            max-width: 450px;
            height: 280px;
            object-fit: contain;
            border-radius: 10px;
            background: white;
        }

        .no-image {
            padding: 45px 15px;
            color: #8492a1;
        }

        .no-image i {
            font-size: 55px;
            color: #b8c8d8;
            display: block;
            margin-bottom: 12px;
        }

        /* Action Section */

        .action-card {
            background: white;
            border-radius: 14px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .action-buttons {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .action-buttons form {
            margin: 0;
        }

        .action-buttons .btn {
            font-size: 13px;
            padding: 8px 13px;
            border-radius: 6px;
            font-weight: 600;
            transition: 0.2s;
        }

        .action-buttons .btn i {
            margin-right: 5px;
        }

        /* Edit Button */

        .btn-edit {
            background: #fff1c9;
            color: #936700;
            border: none;
        }

        .btn-edit:hover {
            background: #e5b93e;
            color: #263445;
        }

        /* Delete Button */

        .btn-delete {
            background: #fde5e5;
            color: #c03939;
            border: none;
        }

        .btn-delete:hover {
            background: #c03939;
            color: white;
        }

        /* Approve Button */

        .btn-approve {
            background: #def4e6;
            color: #218447;
            border: none;
        }

        .btn-approve:hover {
            background: #269653;
            color: white;
        }

        /* Reject Button */

        .btn-reject {
            background: #fce3e3;
            color: #b83232;
            border: none;
        }

        .btn-reject:hover {
            background: #c03939;
            color: white;
        }

        /* Print Button */

        .btn-print {
            background: #e5effb;
            color: #23669d;
            border: none;
        }

        .btn-print:hover {
            background: #23669d;
            color: white;
        }

        /* Submit Button */

        .btn-submit {
            background: #23669d;
            color: white;
            border: none;
        }

        .btn-submit:hover {
            background: #123b64;
            color: white;
        }

        /* Back Button */

        .btn-back {
            background: #edf0f4;
            color: #536273;
            border: none;
        }

        .btn-back:hover {
            background: #536273;
            color: white;
        }

        /* Responsive */

        @media (max-width: 768px) {

            .page-container {
                padding: 15px;
            }

            .page-header {
                padding: 22px;
            }

            .header-content {
                align-items: flex-start;
            }

            .content-card,
            .action-card {
                padding: 18px;
            }

        }

        @media (max-width: 576px) {

            .header-icon {
                display: none;
            }

            .action-buttons {
                gap: 7px;
            }

            .action-buttons .btn {
                font-size: 12px;
                padding: 7px 10px;
            }

        }

        /* Printing */

        @media print {

            body {
                background: white;
            }

            .no-print,
            nav,
            footer {
                display: none !important;
            }

            .page-container {
                max-width: 100%;
                margin: 0;
                padding: 0;
            }

            .content-card {
                box-shadow: none;
                border: 1px solid #ddd;
                break-inside: avoid;
            }

            .page-header {
                background: #123b64 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

        }

    </style>

</head>

<body>

<?php include "../includes/navbar.php"; ?>


<div class="page-container">

    <!-- Page Header -->

    <div class="page-header">

        <div class="header-content">

            <div>

                <h2>
                    <i class="bi bi-clipboard-check me-2"></i>
                    Claim Details
                </h2>

                <p>
                    Review the information submitted for this found item.
                </p>

                <div class="claim-reference">
                    Claim Reference: #<?= (int)$claim['claim_id'] ?>
                </div>

            </div>

            <div class="header-icon">
                <i class="bi bi-file-earmark-check"></i>
            </div>

        </div>

    </div>


    <!-- Success Message -->

    <?php if (isset($_SESSION['success'])): ?>

        <div class="alert alert-success alert-dismissible fade show">

            <i class="bi bi-check-circle-fill me-2"></i>

            <?= e($_SESSION['success']) ?>

            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

        <?php unset($_SESSION['success']); ?>

    <?php endif; ?>


    <!-- Error Message -->

    <?php if (isset($_SESSION['error'])): ?>

        <div class="alert alert-danger alert-dismissible fade show">

            <i class="bi bi-exclamation-triangle-fill me-2"></i>

            <?= e($_SESSION['error']) ?>

            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

        <?php unset($_SESSION['error']); ?>

    <?php endif; ?>


    <!-- Claim Information -->

    <div class="content-card">

        <h4 class="section-title">
            <i class="bi bi-file-earmark-text"></i>
            Claim Information
        </h4>


        <div class="row g-4">

            <div class="col-md-6">

                <div class="detail-box">

                    <div class="detail-label">
                        Claim ID
                    </div>

                    <div class="detail-value">
                        #<?= (int)$claim['claim_id'] ?>
                    </div>

                </div>

            </div>


            <div class="col-md-6">

                <div class="detail-box">

                    <div class="detail-label">
                        Claim Date
                    </div>

                    <div class="detail-value">

                        <i class="bi bi-calendar-event me-1 text-primary"></i>

                        <?= e(date(
                            "d M Y, h:i A",
                            strtotime($claim['claim_date'])
                        )) ?>

                    </div>

                </div>

            </div>


            <div class="col-md-6">

                <div class="detail-box">

                    <div class="detail-label">
                        Submitted By
                    </div>

                    <div class="detail-value">

                        <i class="bi bi-person-circle me-1 text-primary"></i>

                        <?= e($claim['full_name'] ?? 'Unknown User') ?>

                    </div>

                </div>

            </div>


            <div class="col-md-6">

                <div class="detail-box">

                    <div class="detail-label">
                        Claim Status
                    </div>

                    <div class="detail-value">

                        <span class="status-badge <?= $status_class ?>">

                            <i class="bi bi-<?= e($status_icon) ?> me-1"></i>

                            <?= e($claim['status']) ?>

                        </span>

                    </div>

                </div>

            </div>

        </div>


        <div class="mt-4">

            <div class="detail-label">
                Claim Description
            </div>

            <div class="description-box">

                <?= nl2br(e($claim['claim_description'])) ?>

            </div>

        </div>

    </div>


    <!-- Found Item Information -->

    <div class="content-card">

        <h4 class="section-title">
            <i class="bi bi-box-seam"></i>
            Found Item Information
        </h4>


        <div class="row g-4">

            <div class="col-md-6">

                <div class="detail-box">

                    <div class="detail-label">
                        Item Name
                    </div>

                    <div class="detail-value">
                        <?= e($claim['item_name'] ?? 'Item unavailable') ?>
                    </div>

                </div>

            </div>


            <div class="col-md-6">

                <div class="detail-box">

                    <div class="detail-label">
                        Category
                    </div>

                    <div class="detail-value">
                        <?= e($claim['category_name'] ?? 'Not available') ?>
                    </div>

                </div>

            </div>


            <div class="col-md-6">

                <div class="detail-box">

                    <div class="detail-label">
                        Location Found
                    </div>

                    <div class="detail-value">

                        <i class="bi bi-geo-alt me-1 text-primary"></i>

                        <?= e($claim['location'] ?? 'Not available') ?>

                    </div>

                </div>

            </div>


            <div class="col-md-6">

                <div class="detail-box">

                    <div class="detail-label">
                        Date Found
                    </div>

                    <div class="detail-value">

                        <?php if (!empty($claim['date_found'])): ?>

                            <?= e(date(
                                "d M Y",
                                strtotime($claim['date_found'])
                            )) ?>

                        <?php else: ?>

                            Not available

                        <?php endif; ?>

                    </div>

                </div>

            </div>


            <div class="col-md-6">

                <div class="detail-box">

                    <div class="detail-label">
                        Item Status
                    </div>

                    <div class="detail-value">
                        <?= e($claim['item_status'] ?? 'Not available') ?>
                    </div>

                </div>

            </div>

        </div>


        <div class="mt-4">

            <div class="detail-label">
                Item Description
            </div>

            <div class="description-box">

                <?= nl2br(e($claim['item_description'] ?? 'Not available')) ?>

            </div>

        </div>


        <!-- Item Photograph -->

        <div class="mt-4">

            <div class="detail-label mb-3">
                Item Photograph
            </div>

            <div class="item-image-container">

                <?php if (!empty($claim['image'])): ?>

                    <img
                        src="../uploads/found_items/<?= rawurlencode(basename($claim['image'])) ?>"
                        class="item-image"
                        alt="Found item photograph"
                    >

                <?php else: ?>

                    <div class="no-image">

                        <i class="bi bi-image"></i>

                        <p class="mb-0">
                            No photograph available for this item.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>


    <!-- Claim Actions -->

    <div class="action-card no-print">

        <h4 class="section-title">
            <i class="bi bi-gear"></i>
            Claim Actions
        </h4>


        <div class="action-buttons">


            <?php if ($role === 'admin' && $is_pending): ?>


                <!-- Approve -->

                <form
                    method="POST"
                    action="update_status.php"
                    onsubmit="return confirm('Are you sure you want to approve this claim?');"
                >

                    <input
                        type="hidden"
                        name="claim_id"
                        value="<?= (int)$claim['claim_id'] ?>"
                    >

                    <input
                        type="hidden"
                        name="status"
                        value="approved"
                    >

                    <button
                        type="submit"
                        class="btn btn-approve"
                        title="Approve Claim"
                    >

                        <i class="bi bi-check-circle"></i>
                        Approve

                    </button>

                </form>


                <!-- Reject -->

                <form
                    method="POST"
                    action="update_status.php"
                    onsubmit="return confirm('Are you sure you want to reject this claim?');"
                >

                    <input
                        type="hidden"
                        name="claim_id"
                        value="<?= (int)$claim['claim_id'] ?>"
                    >

                    <input
                        type="hidden"
                        name="status"
                        value="rejected"
                    >

                    <button
                        type="submit"
                        class="btn btn-reject"
                        title="Reject Claim"
                    >

                        <i class="bi bi-x-circle"></i>
                        Reject

                    </button>

                </form>


            <?php endif; ?>


            <?php if ($can_manage): ?>


                <!-- Edit -->

                <a
                    href="edit.php?id=<?= (int)$claim['claim_id'] ?>"
                    class="btn btn-edit"
                    title="Edit Claim"
                >

                    <i class="bi bi-pencil-square"></i>
                    Edit

                </a>


                <!-- Delete -->

                <a
                    href="delete.php?id=<?= (int)$claim['claim_id'] ?>"
                    class="btn btn-delete"
                    title="Delete Claim"
                    onclick="return confirm('Are you sure you want to delete this claim?');"
                >

                    <i class="bi bi-trash"></i>
                    Delete

                </a>


            <?php endif; ?>


            <!-- Print -->

            <button
                type="button"
                class="btn btn-print"
                onclick="window.print()"
            >

                <i class="bi bi-printer"></i>
                Print

            </button>


            <!-- Submit a Claim -->

            <a href="add.php" class="btn btn-submit">

                <i class="bi bi-plus-circle"></i>
                Submit a Claim

            </a>


            <!-- Back to Claims -->

            <a href="index.php" class="btn btn-back">

                <i class="bi bi-arrow-left"></i>
                Back to Claims

            </a>


        </div>

    </div>

</div>


<!-- Footer -->

<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>