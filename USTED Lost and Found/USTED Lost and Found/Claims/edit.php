<?php

require_once "../config/session.php";
require_once "../config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid claim ID.");
}

$id = (int) $_GET['id'];

if ($role === 'admin') {

    $stmt = $conn->prepare("
        SELECT
            c.*,
            f.item_name,
            f.location
        FROM claims c
        LEFT JOIN found f
            ON c.found_id = f.found_id
        WHERE c.claim_id = ?
    ");

    $stmt->bind_param("i", $id);

} else {

    $stmt = $conn->prepare("
        SELECT
            c.*,
            f.item_name,
            f.location
        FROM claims c
        LEFT JOIN found f
            ON c.found_id = f.found_id
        WHERE c.claim_id = ?
          AND c.user_id = ?
          AND c.status = 'pending'
    ");

    $stmt->bind_param("ii", $id, $user_id);
}

$stmt->execute();

$claim = $stmt->get_result()->fetch_assoc();

$stmt->close();

// ==========================================
// CHECK PERMISSION
// ==========================================

if (!$claim) {
    die("Claim not found, or you do not have permission to edit it.");
}

$error = "";

// ==========================================
// PROCESS FORM SUBMISSION
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $claim_description = trim($_POST['claim_description'] ?? '');

    if ($claim_description === '') {

        $error = "Please explain why you are claiming this item.";

    } else {

        // ==========================================
        // UPDATE CLAIM
        // ==========================================

        if ($role === 'admin') {

            $update = $conn->prepare("
                UPDATE claims
                SET claim_description = ?
                WHERE claim_id = ?
            ");

            $update->bind_param("si", $claim_description, $id);

        } else {

            $update = $conn->prepare("
                UPDATE claims
                SET claim_description = ?
                WHERE claim_id = ?
                  AND user_id = ?
                  AND status = 'pending'
            ");

            $update->bind_param("sii", $claim_description, $id, $user_id);
        }

        if ($update->execute()) {

            $update->close();

            $_SESSION['success'] = "Claim updated successfully.";

            header("Location: view.php?id=" . $id);
            exit();

        } else {

            $error = "Unable to update the claim. Please try again.";

            $update->close();
        }
    }
}

$current_description = $_POST['claim_description'] ?? $claim['claim_description'];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Claim | USTED Lost and Found</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Main CSS -->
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
            max-width: 1100px;
            width: 100%;
            padding: 30px;
            margin: auto;
            flex: 1;
        }

        /* Page Header */

        .page-header {
            background: linear-gradient(135deg, #123b64, #23669d);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 5px 18px rgba(18, 59, 100, 0.15);
        }

        .page-header h2 {
            font-weight: 700;
            margin-bottom: 8px;
        }

        .page-header p {
            color: #e1edf8;
            margin-bottom: 8px;
        }

        .header-icon {
            font-size: 42px;
            background: rgba(255,255,255,0.15);
            padding: 15px;
            border-radius: 12px;
        }

        /* Form Card */

        .form-card {
            background: white;
            border-radius: 14px;
            padding: 30px;
            box-shadow: 0 3px 14px rgba(0,0,0,0.05);
        }

        .section-heading {
            color: #123b64;
            font-weight: 700;
            font-size: 19px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e5ebf2;
            margin-bottom: 25px;
        }

        .section-heading i {
            color: #23669d;
            margin-right: 8px;
        }

        /* Item Information */

        .item-information {
            background: #f3f7fc;
            border-left: 4px solid #23669d;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .item-information p {
            margin-bottom: 9px;
            font-size: 14px;
        }

        .item-information p:last-child {
            margin-bottom: 0;
        }

        .item-information strong {
            color: #123b64;
        }

        /* Form Controls */

        .form-label {
            color: #26384d;
            font-weight: 600;
            margin-bottom: 9px;
        }

        .form-control {
            border: 1px solid #dce4ed;
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #23669d;
            box-shadow: 0 0 0 0.2rem rgba(35,102,157,0.12);
        }

        textarea.form-control {
            min-height: 170px;
            resize: vertical;
        }

        .help-text {
            color: #718096;
            font-size: 13px;
            margin-top: 8px;
            display: block;
        }

        /* Information Box */

        .information-box {
            background: #eaf3fc;
            border-left: 4px solid #23669d;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            color: #35536e;
            font-size: 14px;
        }

        /* Action Buttons */

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
            padding-top: 10px;
        }

        .action-buttons .btn {
            font-size: 13px;
            font-weight: 600;
            padding: 8px 14px;
            border-radius: 6px;
            transition: 0.2s;
        }

        .btn-save {
            background: #23669d;
            color: white;
            border: none;
        }

        .btn-save:hover {
            background: #123b64;
            color: white;
        }

        .btn-cancel {
            background: #edf0f4;
            color: #536273;
            border: none;
        }

        .btn-cancel:hover {
            background: #dce2e9;
            color: #263445;
        }

        .btn-back {
            background: #e5effb;
            color: #23669d;
            border: none;
        }

        .btn-back:hover {
            background: #23669d;
            color: white;
        }

        /* Responsive */

        @media (max-width: 768px) {

            .page-container {
                padding: 20px 15px;
            }

            .page-header {
                padding: 22px;
            }

            .form-card {
                padding: 20px;
            }

        }

        @media (max-width: 576px) {

            .header-icon {
                display: none;
            }

            .action-buttons {
                flex-direction: column;
                align-items: stretch;
            }

            .action-buttons .btn {
                width: 100%;
            }

        }

    </style>

</head>

<body>

<!-- Navigation Bar -->
<?php include "../includes/navbar.php"; ?>


<div class="page-container">

    <!-- Page Header -->

    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">

        <div>

            <h2>
                <i class="bi bi-pencil-square"></i>
                Edit Claim
            </h2>

            <p>
                Update the information provided to support your claim.
            </p>

            <small>
                Claim Reference: #<?php echo (int) $claim['claim_id']; ?>
            </small>

        </div>

        <div class="header-icon">
            <i class="bi bi-clipboard-check"></i>
        </div>

    </div>


    <!-- Form Card -->

    <div class="form-card">

        <h5 class="section-heading">

            <i class="bi bi-file-earmark-text"></i>

            Claim Information

        </h5>


        <!-- Error Message -->

        <?php if ($error !== ""): ?>

            <div class="alert alert-danger alert-dismissible fade show">

                <i class="bi bi-exclamation-circle"></i>

                <?php echo e($error); ?>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                </button>

            </div>

        <?php endif; ?>


        <!-- Found Item Information -->

        <div class="item-information">

            <p>
                <strong>
                    <i class="bi bi-box-seam"></i>
                    Found Item:
                </strong>

                <?php echo e($claim['item_name'] ?? 'Unknown Item'); ?>
            </p>

            <p>
                <strong>
                    <i class="bi bi-geo-alt"></i>
                    Location:
                </strong>

                <?php echo e($claim['location'] ?? 'Not available'); ?>
            </p>

            <p>
                <strong>
                    <i class="bi bi-info-circle"></i>
                    Status:
                </strong>

                <?php echo e(ucfirst($claim['status'])); ?>
            </p>

        </div>


        <!-- Edit Form -->

        <form method="POST">

            <div class="mb-4">

                <label class="form-label">

                    Why are you claiming this item?

                    <span class="text-danger">*</span>

                </label>

                <textarea
                    name="claim_description"
                    class="form-control"
                    placeholder="Explain why this item belongs to you. Include details that can help verify ownership..."
                    required
                ><?php echo e($current_description); ?></textarea>

                <small class="help-text">

                    Provide identifying details such as colour, brand,
                    size, unique marks or other distinguishing features.

                </small>

            </div>


            <!-- Information Box -->

            <div class="information-box">

                <i class="bi bi-info-circle"></i>

                The found item cannot be changed here. If you want to
                claim another item, submit a new claim.

            </div>


            <!-- Action Buttons -->

            <div class="action-buttons">

                <button type="submit" class="btn btn-save">

                    <i class="bi bi-check-circle"></i>

                    Save Changes

                </button>


                <a
                    href="view.php?id=<?php echo (int) $claim['claim_id']; ?>"
                    class="btn btn-cancel"
                >

                    <i class="bi bi-x-circle"></i>

                    Cancel

                </a>


                <a href="index.php" class="btn btn-back">

                    <i class="bi bi-list-ul"></i>

                    Claims List

                </a>

            </div>

        </form>

    </div>

</div>


<!-- Footer -->

<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>