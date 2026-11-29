<?php

require_once "../config/session.php";
require_once "../config/database.php";
require_once "../notifications/functions.php";
require_once "../notifications/email_functions.php";

// Only logged-in administrators can update claims
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    die("Access denied. Only administrators can review claims.");
}

// Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

$claim_id = (int) ($_POST['claim_id'] ?? 0);
$new_status = $_POST['status'] ?? '';

$allowed_statuses = ['approved', 'rejected'];

if ($claim_id <= 0 || !in_array($new_status, $allowed_statuses, true)) {
    $_SESSION['error'] = "Invalid claim information.";
    header("Location: index.php");
    exit();
}

// Variables
$claimant_id = 0;
$claimant_name = "";
$claimant_email = "";
$item_name = "";
$other_claimants = [];
$transaction_committed = false;

try {

    $conn->begin_transaction();

    // Fetch claim, claimant and item details
    $stmt = $conn->prepare("
        SELECT
            c.found_id,
            c.user_id,
            c.status,
            f.item_name,
            u.full_name,
            u.email
        FROM claims c
        INNER JOIN found f ON c.found_id = f.found_id
        INNER JOIN users u ON c.user_id = u.user_id
        WHERE c.claim_id = ?
        FOR UPDATE
    ");

    $stmt->bind_param("i", $claim_id);
    $stmt->execute();

    $claim = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$claim) {
        throw new Exception("Claim not found.");
    }

    if ($claim['status'] !== 'pending') {
        throw new Exception("This claim has already been reviewed.");
    }

    $found_id = (int) $claim['found_id'];

    $claimant_id = (int) $claim['user_id'];

    $claimant_name = $claim['full_name'];

    $claimant_email = $claim['email'];

    $item_name = $claim['item_name'];

    // Lock corresponding found item
    $stmt = $conn->prepare("
        SELECT status
        FROM found
        WHERE found_id = ?
        FOR UPDATE
    ");

    $stmt->bind_param("i", $found_id);
    $stmt->execute();

    $found_item = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$found_item) {
        throw new Exception("The corresponding found item could not be found.");
    }

    // ==========================================
    // APPROVE CLAIM
    // ==========================================

    if ($new_status === 'approved') {

        if ($found_item['status'] !== 'available') {
            throw new Exception("This item is no longer available for claiming.");
        }

        // Retrieve other pending claimants and their email addresses
        $stmt = $conn->prepare("
            SELECT DISTINCT
                c.user_id,
                u.full_name,
                u.email
            FROM claims c
            INNER JOIN users u ON c.user_id = u.user_id
            WHERE c.found_id = ?
              AND c.claim_id != ?
              AND c.status = 'pending'
        ");

        $stmt->bind_param("ii", $found_id, $claim_id);

        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {

            $other_claimants[] = [
                'user_id' => (int) $row['user_id'],
                'full_name' => $row['full_name'],
                'email' => $row['email']
            ];

        }

        $stmt->close();

        // Approve selected claim
        $stmt = $conn->prepare("
            UPDATE claims
            SET status = 'approved'
            WHERE claim_id = ?
              AND status = 'pending'
        ");

        $stmt->bind_param("i", $claim_id);

        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            throw new Exception("Unable to approve this claim.");
        }

        $stmt->close();

        // Mark found item as claimed
        $stmt = $conn->prepare("
            UPDATE found
            SET status = 'claimed'
            WHERE found_id = ?
        ");

        $stmt->bind_param("i", $found_id);

        $stmt->execute();

        $stmt->close();

        // Reject other pending claims
        $stmt = $conn->prepare("
            UPDATE claims
            SET status = 'rejected'
            WHERE found_id = ?
              AND claim_id != ?
              AND status = 'pending'
        ");

        $stmt->bind_param("ii", $found_id, $claim_id);

        $stmt->execute();

        $stmt->close();

        $_SESSION['success'] =
            "Claim approved successfully. Other pending claims for this item were rejected.";

    }

    // ==========================================
    // REJECT CLAIM
    // ==========================================

    else {

        $stmt = $conn->prepare("
            UPDATE claims
            SET status = 'rejected'
            WHERE claim_id = ?
              AND status = 'pending'
        ");

        $stmt->bind_param("i", $claim_id);

        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            throw new Exception("Unable to reject this claim.");
        }

        $stmt->close();

        $_SESSION['success'] = "Claim rejected successfully.";

    }

    // Save database changes
    $conn->commit();

    $transaction_committed = true;


    // ==========================================
    // SEND NOTIFICATIONS AFTER COMMIT
    // ==========================================

    $email_warnings = [];

    // ==========================================
    // APPROVED CLAIM NOTIFICATIONS
    // ==========================================

    if ($new_status === 'approved') {

        // Notify successful claimant
        $message = "Your claim for " . $item_name .
                   " has been approved. Please contact the administrator for further information.";

        try {

            createNotification(
                $conn,
                $claimant_id,
                $message
            );

        } catch (Throwable $e) {

            error_log("Approval notification error: " . $e->getMessage());

        }

        // Prepare approval email
        $email_subject = "Your Claim Has Been Approved - USTED Lost and Found";

        $safe_name = htmlspecialchars(
            $claimant_name,
            ENT_QUOTES,
            'UTF-8'
        );

        $safe_item = htmlspecialchars(
            $item_name,
            ENT_QUOTES,
            'UTF-8'
        );

        $html_content = "
            <div style='font-family: Arial, sans-serif; padding: 20px; color: #333;'>

                <h2 style='color: #173b68;'>
                    USTED Lost and Found
                </h2>

                <p>Hello {$safe_name},</p>

                <p>
                    Good news! Your claim has been
                    <strong style='color: green;'>approved</strong>.
                </p>

                <div style='background: #f3f6fb; padding: 15px; border-radius: 8px;'>

                    <h3 style='color: #173b68;'>
                        Claim Details
                    </h3>

                    <p>
                        <strong>Item:</strong> {$safe_item}
                    </p>

                    <p>
                        <strong>Claim Status:</strong>
                        <span style='color: green;'>Approved</span>
                    </p>

                </div>

                <p>
                    Your claim has been approved by the administrator.
                    Please contact the administrator for further
                    information about collecting your item.
                </p>

                <p>Thank you.</p>

                <strong>USTED Lost and Found Team</strong>

            </div>
        ";

        $text_content = "
Hello {$claimant_name},

Good news! Your claim has been approved.

Item: {$item_name}

Claim Status: Approved

Please contact the administrator for further information about collecting your item.

Thank you.
USTED Lost and Found Team.
        ";

        // Send approval email
        try {

            if (!empty($claimant_email)) {

                $result = sendEmail(
                    $claimant_email,
                    $claimant_name,
                    $email_subject,
                    $html_content,
                    $text_content
                );

                if (!$result['success']) {
                    $email_warnings[] = "Approval email failed for the successful claimant.";
                }

            } else {

                $email_warnings[] = "The successful claimant has no registered email address.";

            }

        } catch (Throwable $e) {

            error_log("Approval email error: " . $e->getMessage());

            $email_warnings[] = "Approval email could not be sent.";

        }


        // ==========================================
        // NOTIFY OTHER REJECTED CLAIMANTS
        // ==========================================

        foreach ($other_claimants as $other) {

            $other_user_id = $other['user_id'];

            $other_name = $other['full_name'];

            $other_email = $other['email'];

            // In-app notification
            $message = "Your claim for " . $item_name .
                       " has been rejected because another claim for this item was approved.";

            try {

                createNotification(
                    $conn,
                    $other_user_id,
                    $message
                );

            } catch (Throwable $e) {

                error_log("Rejection notification error: " . $e->getMessage());

            }

            // Prepare rejection email
            $email_subject = "Claim Update - USTED Lost and Found";

            $safe_other_name = htmlspecialchars(
                $other_name,
                ENT_QUOTES,
                'UTF-8'
            );

            $html_content = "
                <div style='font-family: Arial, sans-serif; padding: 20px; color: #333;'>

                    <h2 style='color: #173b68;'>
                        USTED Lost and Found
                    </h2>

                    <p>Hello {$safe_other_name},</p>

                    <p>
                        We regret to inform you that your claim
                        for the found item below has been
                        <strong style='color: red;'>rejected</strong>.
                    </p>

                    <div style='background: #f3f6fb; padding: 15px; border-radius: 8px;'>

                        <h3 style='color: #173b68;'>
                            Claim Details
                        </h3>

                        <p>
                            <strong>Item:</strong> {$safe_item}
                        </p>

                        <p>
                            <strong>Claim Status:</strong>
                            <span style='color: red;'>Rejected</span>
                        </p>

                    </div>

                    <p>
                        Another claim for this item has been approved
                        by the administrator.
                    </p>

                    <p>
                        Please log in to your account for further details.
                    </p>

                    <p>Thank you.</p>

                    <strong>USTED Lost and Found Team</strong>

                </div>
            ";

            $text_content = "
Hello {$other_name},

We regret to inform you that your claim has been rejected.

Item: {$item_name}

Claim Status: Rejected

Another claim for this item has been approved by the administrator.

Please log in to your account for further details.

Thank you.
USTED Lost and Found Team.
            ";

            // Send rejection email
            try {

                if (!empty($other_email)) {

                    $result = sendEmail(
                        $other_email,
                        $other_name,
                        $email_subject,
                        $html_content,
                        $text_content
                    );

                    if (!$result['success']) {
                        $email_warnings[] = "A rejection email could not be sent to one of the other claimants.";
                    }

                } else {

                    $email_warnings[] = "One of the other claimants has no registered email address.";

                }

            } catch (Throwable $e) {

                error_log("Automatic rejection email error: " . $e->getMessage());

                $email_warnings[] = "An automatic rejection email could not be sent.";

            }

        }

    }

    // ==========================================
    // INDIVIDUAL REJECTION NOTIFICATIONS
    // ==========================================

    else {

        // Notify rejected claimant
        $message = "Your claim for " . $item_name .
                   " has been rejected. Please contact the administrator if you need clarification.";

        try {

            createNotification(
                $conn,
                $claimant_id,
                $message
            );

        } catch (Throwable $e) {

            error_log("Rejection notification error: " . $e->getMessage());

        }

        // Prepare rejection email
        $email_subject = "Claim Rejected - USTED Lost and Found";

        $safe_name = htmlspecialchars(
            $claimant_name,
            ENT_QUOTES,
            'UTF-8'
        );

        $safe_item = htmlspecialchars(
            $item_name,
            ENT_QUOTES,
            'UTF-8'
        );

        $html_content = "
            <div style='font-family: Arial, sans-serif; padding: 20px; color: #333;'>

                <h2 style='color: #173b68;'>
                    USTED Lost and Found
                </h2>

                <p>Hello {$safe_name},</p>

                <p>
                    We regret to inform you that your claim
                    has been
                    <strong style='color: red;'>rejected</strong>
                    by the administrator.
                </p>

                <div style='background: #f3f6fb; padding: 15px; border-radius: 8px;'>

                    <h3 style='color: #173b68;'>
                        Claim Details
                    </h3>

                    <p>
                        <strong>Item:</strong> {$safe_item}
                    </p>

                    <p>
                        <strong>Claim Status:</strong>
                        <span style='color: red;'>Rejected</span>
                    </p>

                </div>

                <p>
                    Please contact the administrator if you need
                    clarification regarding this decision.
                </p>

                <p>Thank you.</p>

                <strong>USTED Lost and Found Team</strong>

            </div>
        ";

        $text_content = "
Hello {$claimant_name},

We regret to inform you that your claim has been rejected.

Item: {$item_name}

Claim Status: Rejected

Please contact the administrator if you need clarification regarding this decision.

Thank you.
USTED Lost and Found Team.
        ";

        // Send rejection email
        try {

            if (!empty($claimant_email)) {

                $result = sendEmail(
                    $claimant_email,
                    $claimant_name,
                    $email_subject,
                    $html_content,
                    $text_content
                );

                if (!$result['success']) {
                    $email_warnings[] = "The rejection email could not be sent.";
                }

            } else {

                $email_warnings[] = "The claimant has no registered email address.";

            }

        } catch (Throwable $e) {

            error_log("Rejection email error: " . $e->getMessage());

            $email_warnings[] = "The rejection email could not be sent.";

        }

    }

    // Display email warning if necessary
    if (!empty($email_warnings)) {

        $_SESSION['success'] .=
            " However, some email notifications could not be sent. Please check the server error log.";

    }

} catch (Throwable $e) {

    // Roll back only if the transaction was not committed
    if (!$transaction_committed) {

        try {
            $conn->rollback();
        } catch (Throwable $rollback_error) {
            error_log("Database rollback error: " . $rollback_error->getMessage());
        }

    }

    error_log("Claim status update error: " . $e->getMessage());

    $_SESSION['error'] = $e->getMessage();

}

// Return to claim details
header("Location: view.php?id=" . $claim_id);
exit();

?>