<?php

require_once "../config/session.php";
require_once "../config/database.php";
require_once "../notifications/functions.php";
require_once "../notifications/email_functions.php";

// Check whether the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

$error = "";
$success = "";

// Fetch available found items, excluding items reported by the current user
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
    LEFT JOIN categories c ON f.category_id = c.category_id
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

// Check whether available items belong only to the current user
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

// Process claim submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $found_id = (int) ($_POST['found_id'] ?? 0);

    $claim_description = trim(
        $_POST['claim_description'] ?? ''
    );

    if ($found_id <= 0 || $claim_description === '') {

        $error = "Please select an item and explain why you are claiming it.";

    } else {

        // Confirm that the selected item is available
        // and was not reported by the current user.
        // Also retrieve the item owner's name and email.
        $check = $conn->prepare("
            SELECT
                f.found_id,
                f.user_id,
                f.item_name,
                u.full_name,
                u.email
            FROM found f
            LEFT JOIN users u ON f.user_id = u.user_id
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

            // Prevent duplicate pending or approved claims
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

                // Insert the claim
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

                        // Retrieve item owner details
                        $item_owner_id = (int) $item_data['user_id'];

                        $item_name = $item_data['item_name'];

                        $owner_name = $item_data['full_name'] ?? 'Item Reporter';

                        $owner_email = $item_data['email'] ?? '';

                        // Create existing in-app notification
                        $message = "Someone has submitted a claim for your reported found item: "
                                 . $item_name
                                 . ". Please check your claims for further details.";

                        createNotification(
                            $conn,
                            $item_owner_id,
                            $message
                        );

                        // Prepare email notification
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

                                <p>
                                    Thank you.
                                </p>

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

                        // Send email through Brevo
                        $email_result = [
                            "success" => false,
                            "message" => "The item owner's email address is unavailable."
                        ];

                        if (!empty($owner_email)) {

                            $email_result = sendEmail(
                                $owner_email,
                                $owner_name,
                                $email_subject,
                                $html_content,
                                $text_content
                            );
                        }

                        // Display appropriate success message
                        $success = "Your claim has been submitted successfully. The item owner has received an in-app notification.";

                        if ($email_result['success']) {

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

// Item to pre-select
$selected_id = (int) (
    $_POST['found_id'] ?? $_GET['found_id'] ?? 0
);

$no_items = (count($items) === 0);

// Escape output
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

    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #f3f6fb;
            font-family: Arial, sans-serif;
        }

        .claim-container {
            max-width: 850px;
            margin: 45px auto;
            padding: 0 15px;
        }

        .claim-card {
            background: white;
            border-radius: 14px;
            box-shadow: 0 5px 22px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .claim-header {
            background: #173b68;
            color: white;
            padding: 25px 30px;
        }

        .claim-header h2 {
            margin: 0;
            font-weight: bold;
        }

        .claim-body {
            padding: 30px;
        }

        .form-label {
            font-weight: bold;
            color: #173b68;
        }

        .form-control {
            padding: 12px;
            border-radius: 7px;
        }

        textarea.form-control {
            min-height: 130px;
            resize: vertical;
        }

        .help-text {
            color: #777;
            font-size: 13px;
            display: block;
            margin-top: 7px;
        }

        .btn-submit {
            background: #173b68;
            color: white;
            border: none;
            padding: 11px 20px;
            border-radius: 6px;
        }

        .btn-submit:hover {
            background: #102b4d;
            color: white;
        }

        .btn-reset,
        .btn-cancel {
            padding: 11px 18px;
            border-radius: 6px;
        }

        @media(max-width: 600px) {

            .claim-body {
                padding: 20px;
            }

            .claim-header {
                padding: 20px;
            }

        }

    </style>

</head>

<body>

    <?php require_once "../includes/navbar.php"; ?>

    <div class="claim-container">

        <div class="claim-card">

            <div class="claim-header">

                <h2>
                    <i class="bi bi-clipboard-check"></i>
                    Submit a Claim
                </h2>

                <p class="mb-0 mt-2">
                    Provide details to prove ownership of a found item.
                </p>

            </div>

            <div class="claim-body">

                <?php if ($error !== ''): ?>

                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-circle"></i>
                        <?= e($error) ?>
                    </div>

                <?php endif; ?>

                <?php if ($success !== ''): ?>

                    <div class="alert alert-success">
                        <i class="bi bi-check-circle"></i>
                        <?= e($success) ?>
                    </div>

                <?php endif; ?>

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

                <form method="POST" action="">

                    <div class="mb-4">

                        <label class="form-label" for="found_id">
                            Select Found Item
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

                    <div class="mb-4">

                        <label class="form-label" for="claim_description">
                            Why are you claiming this item?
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
                            Provide identifying details such as colour,
                            brand, size, unique marks or other distinguishing
                            features.
                        </small>

                    </div>

                    <div class="alert alert-info">

                        <i class="bi bi-info-circle"></i>

                        Your claim will initially be marked as
                        <strong>Pending</strong> until an administrator
                        reviews it.

                    </div>

                    <div class="d-flex gap-2 flex-wrap">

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
                            class="btn btn-outline-secondary btn-reset"
                            <?= $no_items ? 'disabled' : '' ?>
                        >

                            <i class="bi bi-arrow-counterclockwise"></i>
                            Reset

                        </button>

                        <a
                            href="../found_items/index.php"
                            class="btn btn-outline-primary btn-reset"
                        >

                            <i class="bi bi-search"></i>
                            Browse Found Items

                        </a>

                        <a
                            href="index.php"
                            class="btn btn-secondary btn-cancel"
                        >

                            <i class="bi bi-arrow-left"></i>
                            Cancel

                        </a>

                    </div>

                </form>

            </div>

        </div>

    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>

</body>
</html>