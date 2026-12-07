<?php

require_once "../config/session.php";
require_once "../config/database.php";
require_once "../notifications/functions.php";
require_once "../notifications/email_functions.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

$error = "";
$success = "";

$stmt = $conn->prepare("
    SELECT
        f.found_id,
        f.item_name,
        f.description,
        f.location,
        f.date_found,
        f.image,
        c.category_name
    FROM found f
    LEFT JOIN categories c
        ON f.category_id = c.category_id
    WHERE f.status = 'available'
      AND f.user_id != ?
    ORDER BY f.date_reported DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$items_result = $stmt->get_result();

$items = [];

while ($row = $items_result->fetch_assoc()) {
    $items[] = $row;
}

$stmt->close();

$own_available = 0;

if (count($items) === 0) {

    $own_stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM found
        WHERE status = 'available'
          AND user_id = ?
    ");

    $own_stmt->bind_param("i", $user_id);
    $own_stmt->execute();

    $own_available = (int) (
        $own_stmt->get_result()->fetch_assoc()['total'] ?? 0
    );

    $own_stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $found_id = (int) ($_POST['found_id'] ?? 0);

    $claim_description = trim(
        $_POST['claim_description'] ?? ''
    );

    if ($found_id <= 0 || $claim_description === '') {

        $error = "Please select an item and explain why you are claiming it.";

    } else {

    $check = $conn->prepare("
            SELECT
                f.found_id,
                f.user_id,
                f.item_name,
                u.full_name,
                u.email
            FROM found f
            LEFT JOIN users u
                ON f.user_id = u.user_id
            WHERE f.found_id = ?
              AND f.status = 'available'
              AND f.user_id != ?
        ");

        $check->bind_param("ii", $found_id, $user_id);
        $check->execute();

        $item_data = $check->get_result()->fetch_assoc();

        $check->close();

        if (!$item_data) {

            $error = "The selected item is no longer available for claiming.";

        } else {

            // ==========================================
            // PREVENT DUPLICATE CLAIMS
            // ==========================================

            $duplicate = $conn->prepare("
                SELECT claim_id
                FROM claims
                WHERE found_id = ?
                  AND user_id = ?
                  AND status IN ('pending', 'approved')
                LIMIT 1
            ");

            $duplicate->bind_param("ii", $found_id, $user_id);
            $duplicate->execute();

            $duplicate_result = $duplicate->get_result();

            $already_claimed = $duplicate_result->num_rows > 0;

            $duplicate->close();

            if ($already_claimed) {

                $error = "You have already submitted a pending or approved claim for this item.";

            } else {

                // ==========================================
                // INSERT CLAIM
                // ==========================================

                $insert = $conn->prepare("
                    INSERT INTO claims
                    (found_id, user_id, claim_description)
                    VALUES (?, ?, ?)
                ");

                if (!$insert) {

                    $error = "Unable to prepare your claim. Please try again.";

                } else {

                    $insert->bind_param(
                        "iis",
                        $found_id,
                        $user_id,
                        $claim_description
                    );

                    if ($insert->execute()) {

                        $insert->close();

                        // ==========================================
                        // GET ITEM OWNER DETAILS
                        // ==========================================

                        $item_owner_id = (int) $item_data['user_id'];

                        $item_name = $item_data['item_name'];

                        $owner_name = $item_data['full_name'] ?? 'Item Reporter';

                        $owner_email = $item_data['email'] ?? '';

                        // ==========================================
                        // CREATE IN-APP NOTIFICATION
                        // ==========================================

                        $message = "Someone has submitted a claim for your reported found item: "
                            . $item_name
                            . ". Please check your claims for further details.";

                        try {

                            createNotification(
                                $conn,
                                $item_owner_id,
                                $message
                            );

                        } catch (Throwable $e) {

                            error_log(
                                "Claim notification error: " .
                                $e->getMessage()
                            );

                        }

                        // ==========================================
                        // PREPARE EMAIL
                        // ==========================================

                        $email_subject = "New Claim Submitted - USTED Lost and Found";

                        $safe_owner_name = htmlspecialchars(
                            $owner_name,
                            ENT_QUOTES,
                            'UTF-8'
                        );

                        $safe_item_name = htmlspecialchars(
                            $item_name,
                            ENT_QUOTES,
                            'UTF-8'
                        );

                        $html_content = "
                            <div style='font-family: Arial, sans-serif; padding: 20px; color: #333;'>

                                <h2 style='color: #173b68;'>
                                    USTED Lost and Found
                                </h2>

                                <p>Hello {$safe_owner_name},</p>

                                <p>
                                    Someone has submitted a claim for
                                    the found item you reported.
                                </p>

                                <div style='background: #f3f6fb; padding: 15px; border-radius: 8px;'>

                                    <h3 style='color: #173b68;'>
                                        Claim Details
                                    </h3>

                                    <p>
                                        <strong>Item:</strong>
                                        {$safe_item_name}
                                    </p>

                                    <p>
                                        <strong>Claim Status:</strong>
                                        Pending
                                    </p>

                                </div>

                                <p>
                                    Please log in to your USTED Lost and Found
                                    account to review the claim.
                                </p>

                                <p>Thank you.</p>

                                <strong>
                                    USTED Lost and Found Team
                                </strong>

                            </div>
                        ";

                        $text_content = "
Hello {$owner_name},

Someone has submitted a claim for your reported found item.

Item: {$item_name}

Claim Status: Pending

Please log in to your USTED Lost and Found account to review the claim.

Thank you.
USTED Lost and Found Team.
                        ";

                        // ==========================================
                        // SEND EMAIL THROUGH BREVO
                        // ==========================================

                        $email_result = [
                            "success" => false,
                            "message" => "The item owner's email address is unavailable."
                        ];

                        try {

                            if (!empty($owner_email)) {

                                $email_result = sendEmail(
                                    $owner_email,
                                    $owner_name,
                                    $email_subject,
                                    $html_content,
                                    $text_content
                                );

                            }

                        } catch (Throwable $e) {

                            error_log(
                                "Claim email error: " .
                                $e->getMessage()
                            );

                            $email_result['message'] =
                                "Email notification could not be sent.";

                        }

                        // ==========================================
                        // SUCCESS MESSAGE
                        // ==========================================

                        $success = "Your claim has been submitted successfully. The item owner has received an in-app notification.";

                        if (!empty($email_result['success'])) {

                            $success .= " Email notification accepted by Brevo.";

                        } else {

                            $success .= " Email notification failed: "
                                . $email_result['message'];

                        }

                    } else {

                        $error = "Unable to submit your claim. Please try again.";

                        $insert->close();

                    }
                }
            }
        }
    }
}

$selected_id = (int) (
    $_POST['found_id'] ?? $_GET['found_id'] ?? 0
);

$no_items = (count($items) === 0);

function e($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Submit Claim | USTED Lost and Found</title>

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
            box-shadow: 0 5px 18px rgba(18,59,100,.15);
        }

        .page-header h2 {
            font-weight: 700;
            margin-bottom: 8px;
        }

        .page-header p {
            color: #e1edf8;
            margin-bottom: 0;
        }

        .header-icon {
            font-size: 42px;
            background: rgba(255,255,255,.15);
            padding: 15px;
            border-radius: 12px;
        }

        /* Form Card */

        .form-card {
            background: white;
            border-radius: 14px;
            padding: 30px;
            box-shadow: 0 3px 14px rgba(0,0,0,.05);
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

        /* Form Controls */

        .form-label {
            color: #26384d;
            font-weight: 600;
            margin-bottom: 9px;
        }

        .form-control,
        .form-select {
            border: 1px solid #dce4ed;
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 14px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #23669d;
            box-shadow: 0 0 0 .2rem rgba(35,102,157,.12);
        }

        textarea.form-control {
            min-height: 150px;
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
            padding: 16px;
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
            transition: .2s;
        }

        .btn-submit {
            background: #23669d;
            color: white;
            border: none;
        }

        .btn-submit:hover {
            background: #123b64;
            color: white;
        }

        .btn-reset {
            background: #edf0f4;
            color: #536273;
            border: none;
        }

        .btn-reset:hover {
            background: #dce2e9;
            color: #263445;
        }

        .btn-browse {
            background: #e5effb;
            color: #23669d;
            border: none;
        }

        .btn-browse:hover {
            background: #23669d;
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

        .action-buttons .btn:disabled {
            opacity: .6;
            cursor: not-allowed;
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
                <i class="bi bi-clipboard-check"></i>
                Submit a Claim
            </h2>

            <p>
                Provide details to prove ownership of a found item.
            </p>

        </div>

        <div class="header-icon">
            <i class="bi bi-file-earmark-check"></i>
        </div>

    </div>


    <!-- Form Card -->

    <div class="form-card">

        <h5 class="section-heading">

            <i class="bi bi-file-earmark-text"></i>

            Claim Information

        </h5>


        <!-- Error Message -->

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger alert-dismissible fade show">

                <i class="bi bi-exclamation-circle"></i>

                <?= e($error) ?>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                </button>

            </div>

        <?php endif; ?>


        <!-- Success Message -->

        <?php if ($success !== ''): ?>

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle"></i>

                <?= e($success) ?>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                </button>

            </div>

        <?php endif; ?>


        <!-- No Available Items -->

        <?php if ($no_items): ?>

            <div class="alert alert-warning">

                <i class="bi bi-info-circle"></i>

                <?php if ($own_available > 0): ?>

                    There are no available items reported by other users for you to claim.

                <?php else: ?>

                    There are currently no available found items to claim.

                <?php endif; ?>

            </div>

        <?php endif; ?>


        <!-- Claim Form -->

        <form method="POST" action="">

            <!-- Select Found Item -->

            <div class="mb-4">

                <label class="form-label" for="found_id">

                    Select Found Item

                    <span class="text-danger">*</span>

                </label>

                <select
                    name="found_id"
                    id="found_id"
                    class="form-select"
                    required
                    <?= $no_items ? 'disabled' : '' ?>
                >

                    <option value="">

                        <?= $no_items
                            ? '-- No items available to claim --'
                            : '-- Select an item --' ?>

                    </option>

                    <?php foreach ($items as $item): ?>

                        <option
                            value="<?= e($item['found_id']) ?>"
                            <?= ($selected_id === (int) $item['found_id']) ? 'selected' : '' ?>
                        >

                            <?= e(
                                $item['item_name'] .
                                " - " .
                                $item['location'] .
                                " (ID: " .
                                $item['found_id'] .
                                ")"
                            ) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <small class="help-text">

                    Select the item you believe belongs to you.

                </small>

            </div>


            <!-- Claim Description -->

            <div class="mb-4">

                <label class="form-label" for="claim_description">

                    Why are you claiming this item?

                    <span class="text-danger">*</span>

                </label>

                <textarea
                    name="claim_description"
                    id="claim_description"
                    class="form-control"
                    placeholder="Describe the item and provide details that can help verify ownership."
                    required
                    <?= $no_items ? 'disabled' : '' ?>
                ><?= e($_POST['claim_description'] ?? '') ?></textarea>

                <small class="help-text">

                    Provide identifying details such as colour, brand,
                    size, unique marks or other distinguishing features.

                </small>

            </div>


            <!-- Information Box -->

            <div class="information-box">

                <i class="bi bi-info-circle"></i>

                Your claim will initially be marked as
                <strong>Pending</strong> until an administrator reviews it.

                The item owner will receive an in-app notification
                and an email notification through Brevo when available.

            </div>


            <!-- Action Buttons -->

            <div class="action-buttons">

                <button
                    type="submit"
                    class="btn btn-submit"
                    <?= $no_items ? 'disabled' : '' ?>
                >

                    <i class="bi bi-send"></i>

                    Submit Claim

                </button>


                <button
                    type="reset"
                    class="btn btn-reset"
                    <?= $no_items ? 'disabled' : '' ?>
                >

                    <i class="bi bi-arrow-counterclockwise"></i>

                    Reset

                </button>


                <a
                    href="../found_items/index.php"
                    class="btn btn-browse"
                >

                    <i class="bi bi-search"></i>

                    Browse Found Items

                </a>


                <a
                    href="index.php"
                    class="btn btn-cancel"
                >

                    <i class="bi bi-arrow-left"></i>

                    Cancel

                </a>

            </div>

        </form>

    </div>

</div>


<!-- Footer -->

<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>


<!-- Bootstrap JavaScript -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>