<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check whether the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Validate claim ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid claim ID.");
}

$id = (int) $_GET['id'];

// Fetch the claim.
// Admins can edit any claim.
// Other users can only edit their own claims while they are still pending.
if ($role === 'admin') {

    $stmt = $conn->prepare("
        SELECT
            c.*,
            f.item_name,
            f.location
        FROM claims c
        LEFT JOIN found f ON c.found_id = f.found_id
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
        LEFT JOIN found f ON c.found_id = f.found_id
        WHERE c.claim_id = ?
          AND c.user_id = ?
          AND c.status = 'pending'
    ");

    $stmt->bind_param("ii", $id, $user_id);
}

$stmt->execute();
$claim = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$claim) {
    die("Claim not found, or you do not have permission to edit it.");
}

$error = "";

// Process the update
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $claim_description = trim($_POST['claim_description'] ?? '');

    if ($claim_description === '') {

        $error = "Please explain why you are claiming this item.";

    } else {

        // Permission is enforced again in the UPDATE itself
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

// Value shown in the textarea (keeps what the user typed if validation failed)
$current_description = $_POST['claim_description'] ?? $claim['claim_description'];
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Claim | USTED Lost and Found</title>

    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">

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

        .claim-header h3 {
            margin: 0;
            font-weight: 700;
        }

        .claim-header p {
            margin: 8px 0 0;
            color: #dce8f5;
        }

        .claim-body {
            padding: 30px;
        }

        .form-label {
            font-weight: 600;
            color: #26384d;
        }

        .form-control {
            padding: 11px 13px;
            border-radius: 8px;
        }

        textarea.form-control {
            min-height: 140px;
        }

        .btn-submit {
            background: #173b68;
            color: white;
            border: none;
            padding: 11px 24px;
            border-radius: 8px;
            font-weight: 600;
        }

        .btn-submit:hover {
            background: #102b4d;
            color: white;
        }

        .btn-cancel {
            padding: 11px 24px;
            border-radius: 8px;
        }

        .help-text {
            color: #68778a;
            font-size: 13px;
        }

        @media (max-width: 576px) {
            .claim-body {
                padding: 20px;
            }

            .claim-header {
                padding: 22px 20px;
            }
        }

    </style>

</head>

<body>

<div class="claim-container">

    <div class="claim-card">

        <!-- Header -->
        <div class="claim-header">

            <h3>
                <i class="bi bi-pencil-square"></i>
                Edit Claim #<?php echo e($claim['claim_id']); ?>
            </h3>

            <p>
                Update the details that support your claim.
            </p>

        </div>

        <div class="claim-body">

            <?php if ($error !== ""): ?>

                <div class="alert alert-danger">
                    <?php echo e($error); ?>
                </div>

            <?php endif; ?>

            <form method="POST">

                <!-- The claimed item cannot be changed -->
                <div class="mb-4">

                    <label class="form-label">Found Item</label>

                    <input
                        type="text"
                        class="form-control"
                        value="<?php echo e(
                            ($claim['item_name'] ?? 'Unknown Item') .
                            (!empty($claim['location']) ? ' - ' . $claim['location'] : '')
                        ); ?>"
                        disabled
                    >

                    <small class="help-text">
                        The item cannot be changed. To claim a different
                        item, delete this claim and submit a new one.
                    </small>

                </div>

                <div class="mb-4">

                    <label class="form-label">
                        Why are you claiming this item?
                    </label>

                    <textarea
                        name="claim_description"
                        class="form-control"
                        placeholder="Describe the item and provide details that can help verify ownership..."
                        required
                    ><?php echo e($current_description); ?></textarea>

                    <small class="help-text">
                        Provide identifying details such as colour,
                        brand, size, unique marks or other distinguishing
                        features.
                    </small>

                </div>

                <div class="d-flex gap-2 flex-wrap">

                    <button type="submit" class="btn btn-submit">
                        <i class="bi bi-check-circle"></i>
                        Save Changes
                    </button>

                    <a href="view.php?id=<?php echo (int) $claim['claim_id']; ?>"
                       class="btn btn-secondary btn-cancel">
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