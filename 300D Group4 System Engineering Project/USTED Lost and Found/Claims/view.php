<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check whether user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

// Validate claim ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid claim ID.");
}

$id = (int) $_GET['id'];

// Administrators can view all claims.
// Other users can only view their own claims.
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

// Check whether claim exists
if (!$claim) {
    die("Claim not found or you do not have permission to view it.");
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Status badge
$status_class = 'warning';
if ($claim['status'] === 'approved') {
    $status_class = 'success';
} elseif ($claim['status'] === 'rejected') {
    $status_class = 'danger';
}

// Permissions for the action buttons.
// Admin can manage any claim; owners can only edit/delete their own pending claims.
$is_pending = ($claim['status'] === 'pending');
$is_owner   = ((int) $claim['user_id'] === (int) $user_id);
$can_manage = ($role === 'admin') || ($is_owner && $is_pending);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Claim | USTED Lost and Found</title>

    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">

    <style>

        body {
            background: #f3f6fb;
            font-family: Arial, sans-serif;
        }

        .view-container {
            max-width: 950px;
            margin: 45px auto;
            padding: 0 15px;
        }

        .view-card {
            background: white;
            border-radius: 14px;
            box-shadow: 0 5px 22px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .view-header {
            background: #173b68;
            color: white;
            padding: 25px 30px;
        }

        .view-header h3 {
            margin: 0;
            font-weight: 700;
        }

        .view-header p {
            margin: 8px 0 0;
            color: #dce8f5;
        }

        .view-body {
            padding: 30px;
        }

        .detail-section {
            margin-bottom: 25px;
        }

        .detail-section h5 {
            color: #173b68;
            font-weight: 700;
            border-bottom: 1px solid #e5eaf0;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }

        .detail-label {
            color: #68778a;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .detail-value {
            color: #26384d;
            font-size: 15px;
            margin-bottom: 18px;
            overflow-wrap: anywhere;
        }

        .item-image {
            width: 100%;
            max-width: 280px;
            height: 210px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #ddd;
        }

        .badge {
            padding: 9px 14px;
            border-radius: 20px;
            text-transform: capitalize;
        }

        .action-bar form {
            margin: 0;
        }

        @media (max-width: 576px) {
            .view-body {
                padding: 20px;
            }

            .view-header {
                padding: 22px 20px;
            }
        }

        /* Hide buttons when printing the claim */
        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: white;
            }

            .view-container {
                margin: 0 auto;
            }

            .view-card {
                box-shadow: none;
            }
        }

    </style>

</head>

<body>

<div class="view-container">

    <div class="view-card">

        <!-- Header -->
        <div class="view-header">

            <h3>
                <i class="bi bi-clipboard-check"></i>
                Claim Details
            </h3>

            <p>
                Complete information about the submitted claim.
            </p>

        </div>

        <div class="view-body">

            <!-- Success and Error Messages -->
            <?php if (isset($_SESSION['success'])): ?>

                <div class="alert alert-success alert-dismissible fade show no-print">
                    <?php
                        echo e($_SESSION['success']);
                        unset($_SESSION['success']);
                    ?>
                    <button type="button" class="btn-close"
                            data-bs-dismiss="alert"></button>
                </div>

            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>

                <div class="alert alert-danger alert-dismissible fade show no-print">
                    <?php
                        echo e($_SESSION['error']);
                        unset($_SESSION['error']);
                    ?>
                    <button type="button" class="btn-close"
                            data-bs-dismiss="alert"></button>
                </div>

            <?php endif; ?>

            <!-- Claim Information -->
            <div class="detail-section">

                <h5>
                    <i class="bi bi-file-earmark-text"></i>
                    Claim Information
                </h5>

                <div class="row">

                    <div class="col-md-6">

                        <div class="detail-label">Claim ID</div>

                        <div class="detail-value">
                            #<?php echo e($claim['claim_id']); ?>
                        </div>

                    </div>

                    <div class="col-md-6">

                        <div class="detail-label">Claim Date</div>

                        <div class="detail-value">
                            <?php
                            echo date(
                                "d M Y, h:i A",
                                strtotime($claim['claim_date'])
                            );
                            ?>
                        </div>

                    </div>

                    <div class="col-md-6">

                        <div class="detail-label">Submitted By</div>

                        <div class="detail-value">
                            <?php echo e($claim['full_name'] ?? 'Unknown User'); ?>
                        </div>

                    </div>

                    <div class="col-md-6">

                        <div class="detail-label">Claim Status</div>

                        <div class="detail-value">
                            <span class="badge bg-<?php echo $status_class; ?>">
                                <?php echo e($claim['status']); ?>
                            </span>
                        </div>

                    </div>

                    <div class="col-12">

                        <div class="detail-label">Claim Description</div>

                        <div class="detail-value">
                            <?php echo nl2br(e($claim['claim_description'])); ?>
                        </div>

                    </div>

                </div>

            </div>

            <!-- Found Item Information -->
            <div class="detail-section">

                <h5>
                    <i class="bi bi-box-seam"></i>
                    Found Item Information
                </h5>

                <div class="row">

                    <div class="col-md-6">

                        <div class="detail-label">Item Name</div>

                        <div class="detail-value">
                            <?php echo e($claim['item_name'] ?? 'Item unavailable'); ?>
                        </div>

                    </div>

                    <div class="col-md-6">

                        <div class="detail-label">Category</div>

                        <div class="detail-value">
                            <?php echo e($claim['category_name'] ?? 'Not available'); ?>
                        </div>

                    </div>

                    <div class="col-md-6">

                        <div class="detail-label">Location Found</div>

                        <div class="detail-value">
                            <?php echo e($claim['location'] ?? 'Not available'); ?>
                        </div>

                    </div>

                    <div class="col-md-6">

                        <div class="detail-label">Date Found</div>

                        <div class="detail-value">
                            <?php
                            if (!empty($claim['date_found'])) {
                                echo date(
                                    "d M Y",
                                    strtotime($claim['date_found'])
                                );
                            } else {
                                echo "Not available";
                            }
                            ?>
                        </div>

                    </div>

                    <div class="col-md-6">

                        <div class="detail-label">Item Status</div>

                        <div class="detail-value">
                            <?php echo e($claim['item_status'] ?? 'Not available'); ?>
                        </div>

                    </div>

                    <div class="col-12">

                        <div class="detail-label">Item Description</div>

                        <div class="detail-value">
                            <?php echo nl2br(e($claim['item_description'] ?? 'Not available')); ?>
                        </div>

                    </div>

                    <div class="col-12">

                        <div class="detail-label">Item Image</div>

                        <?php if (!empty($claim['image'])): ?>

                            <br>

                            <img
                                src="../uploads/found_items/<?php echo rawurlencode(basename($claim['image'])); ?>"
                                class="item-image"
                                alt="Found item image"
                            >

                        <?php else: ?>

                            <p class="text-muted">
                                No image available.
                            </p>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

            <!-- Action Buttons -->
            <div class="action-bar d-flex gap-2 flex-wrap no-print">

                <?php if ($role === 'admin' && $is_pending): ?>

                    <!-- Approve -->
                    <form method="POST" action="update_status.php"
                          onsubmit="return confirm('Are you sure you want to approve this claim?');">

                        <input type="hidden" name="claim_id"
                               value="<?php echo e($claim['claim_id']); ?>">

                        <input type="hidden" name="status" value="approved">

                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle"></i>
                            Approve Claim
                        </button>

                    </form>

                    <!-- Reject -->
                    <form method="POST" action="update_status.php"
                          onsubmit="return confirm('Are you sure you want to reject this claim?');">

                        <input type="hidden" name="claim_id"
                               value="<?php echo e($claim['claim_id']); ?>">

                        <input type="hidden" name="status" value="rejected">

                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-x-circle"></i>
                            Reject Claim
                        </button>

                    </form>

                <?php endif; ?>

                <?php if ($can_manage): ?>

                    <!-- Edit -->
                    <a href="edit.php?id=<?php echo (int) $claim['claim_id']; ?>"
                       class="btn btn-warning">
                        <i class="bi bi-pencil-square"></i>
                        Edit Claim
                    </a>

                    <!-- Delete -->
                    <a href="delete.php?id=<?php echo (int) $claim['claim_id']; ?>"
                       class="btn btn-outline-danger"
                       onclick="return confirm('Are you sure you want to delete this claim?');">
                        <i class="bi bi-trash"></i>
                        Delete Claim
                    </a>

                <?php endif; ?>

                <!-- Print -->
                <button type="button" class="btn btn-outline-primary"
                        onclick="window.print()">
                    <i class="bi bi-printer"></i>
                    Print
                </button>

                <!-- Submit another claim -->
                <a href="add.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i>
                    Submit a Claim
                </a>

                <!-- Back -->
                <a href="index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Back to Claims
                </a>

            </div>

        </div>

    </div>

</div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>

</body>
</html>