<?php

require_once "../config/session.php";
require_once "../config/database.php";

$message = "";
$message_type = "";
$valid_token = false;
$success = false;

$token = trim($_GET['token'] ?? $_POST['token'] ?? "");

// Check token format
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {

    $message = "Invalid or missing password reset link.";
    $message_type = "danger";

} else {

    $token_hash = hash("sha256", $token);

    // Check whether the token exists and has not expired
    $stmt = $conn->prepare("
        SELECT user_id
        FROM password_resets
        WHERE token_hash = ?
        AND expires_at > NOW()
        LIMIT 1
    ");

    $stmt->bind_param("s", $token_hash);
    $stmt->execute();

    $result = $stmt->get_result();
    $reset = $result->fetch_assoc();

    $stmt->close();

    if ($reset) {

        $valid_token = true;

    } else {

        $message = "This password reset link is invalid or has expired. Please request a new one.";
        $message_type = "danger";

    }
}


// Process new password
if ($_SERVER["REQUEST_METHOD"] === "POST" && $valid_token) {

    $password = $_POST['password'] ?? "";
    $confirm_password = $_POST['confirm_password'] ?? "";

    if (strlen($password) < 8) {

        $message = "Your password must contain at least 8 characters.";
        $message_type = "danger";

    } elseif ($password !== $confirm_password) {

        $message = "The passwords do not match.";
        $message_type = "danger";

    } else {

        $hashed_password = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // Update password and consume token atomically
        try {

            $conn->begin_transaction();

            // Lock and verify the token again
            $stmt = $conn->prepare("
                SELECT user_id
                FROM password_resets
                WHERE token_hash = ?
                AND expires_at > NOW()
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->bind_param("s", $token_hash);
            $stmt->execute();

            $result = $stmt->get_result();
            $reset = $result->fetch_assoc();

            $stmt->close();

            if (!$reset) {

                $conn->rollback();

                $valid_token = false;

                $message = "This reset link has expired or has already been used. Please request a new one.";
                $message_type = "danger";

            } else {

                $user_id = (int) $reset['user_id'];

                // Update the user's password
                $update = $conn->prepare("
                    UPDATE users
                    SET password = ?
                    WHERE user_id = ?
                ");

                $update->bind_param(
                    "si",
                    $hashed_password,
                    $user_id
                );

                $update->execute();

                $update->close();

                // Delete the used reset token
                $delete = $conn->prepare("
                    DELETE FROM password_resets
                    WHERE user_id = ?
                ");

                $delete->bind_param("i", $user_id);
                $delete->execute();
                $delete->close();

                $conn->commit();

                $success = true;
                $valid_token = false;

                $message = "Your password has been changed successfully. You can now log in using your new password.";
                $message_type = "success";

            }

        } catch (Throwable $e) {

            $conn->rollback();

            error_log(
                "Password update error: " . $e->getMessage()
            );

            $message = "Something went wrong. Please try again.";
            $message_type = "danger";

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Reset Password | USTED Lost and Found</title>

    <link rel="stylesheet"
          href="../assets/css/bootstrap.min.css">

    <link rel="stylesheet"
          href="../assets/css/bootstrap-icons.css">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(
                135deg,
                #0b2540,
                #123b64,
                #285781
            );
            font-family: "Segoe UI", Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
        }

        /* MAIN CONTAINER */

        .reset-container {
            width: 100%;
            max-width: 480px;
            background: #ffffff;
            padding: 45px 40px;
            border-radius: 22px;
            box-shadow: 0 20px 55px rgba(0,0,0,0.25);
        }

        /* ICON */

        .reset-icon {
            width: 75px;
            height: 75px;
            background: linear-gradient(135deg, #e8f0f8, #d8e7f5);
            color: #123b64;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 34px;
            margin: 0 auto 22px;
        }

        /* HEADING */

        h2 {
            text-align: center;
            color: #123b64;
            font-weight: 700;
            font-size: 27px;
            margin-bottom: 10px;
        }

        .description {
            text-align: center;
            color: #777;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 30px;
        }

        /* LABELS */

        .form-label {
            font-weight: 600;
            font-size: 14px;
            color: #263445;
            margin-bottom: 9px;
        }

        /* LONG ROUNDED TEXTBOXES */

        .form-control {
            width: 100%;
            height: 55px;
            padding: 12px 16px;
            border: 1px solid #d5dce5;
            border-radius: 14px;
            font-size: 14px;
            background: #ffffff;
            transition: 0.3s ease;
        }

        .form-control:focus {
            border-color: #23669d;
            box-shadow: 0 0 0 4px rgba(35,102,157,0.12);
        }

        .form-control::placeholder {
            color: #a0a8b3;
        }

        /* SPACING */

        .mb-3 {
            margin-bottom: 22px !important;
        }

        /* UPDATE PASSWORD BUTTON */

        .submit-btn {
            width: 100%;
            height: 55px;
            padding: 12px;
            background: linear-gradient(135deg, #123b64, #23669d);
            color: white;
            border: none;
            border-radius: 13px;
            font-weight: 700;
            font-size: 15px;
            margin-top: 10px;
            transition: 0.3s ease;
        }

        .submit-btn:hover {
            background: linear-gradient(135deg, #0b2540, #174c79);
            transform: translateY(-2px);
            box-shadow: 0 7px 18px rgba(18,59,100,0.2);
        }

        /* ALERT */

        .alert {
            border-radius: 12px;
            font-size: 14px;
            line-height: 1.6;
        }

        /* BACK TO LOGIN */

        .back-link {
            text-align: center;
            margin-top: 28px;
        }

        .back-link a {
            color: #23669d;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
        }

        .back-link a:hover {
            text-decoration: underline;
        }

        /* MOBILE RESPONSIVENESS */

        @media (max-width: 576px) {

            body {
                padding: 15px;
            }

            .reset-container {
                padding: 35px 23px;
                border-radius: 18px;
            }

            h2 {
                font-size: 24px;
            }

        }

    </style>

</head>

<body>

    <div class="reset-container">

        <!-- ICON -->

        <div class="reset-icon">

            <i class="bi bi-shield-lock"></i>

        </div>

        <!-- HEADING -->

        <h2>Reset Password</h2>

        <p class="description">
            Create a new password for your USTED Lost and Found account.
        </p>

        <!-- MESSAGE -->

        <?php if (!empty($message)): ?>

            <div class="alert alert-<?php echo $message_type; ?>">

                <i class="bi bi-info-circle"></i>

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php endif; ?>

        <?php if ($valid_token && !$success): ?>

            <!-- RESET PASSWORD FORM -->

            <form method="POST">

                <input
                    type="hidden"
                    name="token"
                    value="<?php echo htmlspecialchars($token); ?>"
                >

                <!-- NEW PASSWORD -->

                <div class="mb-3">

                    <label class="form-label">
                        New Password
                    </label>

                    <input
                        type="password"
                        name="password"
                        class="form-control"
                        placeholder="Enter your new password"
                        minlength="8"
                        required
                    >

                </div>

                <!-- CONFIRM PASSWORD -->

                <div class="mb-3">

                    <label class="form-label">
                        Confirm New Password
                    </label>

                    <input
                        type="password"
                        name="confirm_password"
                        class="form-control"
                        placeholder="Confirm your new password"
                        minlength="8"
                        required
                    >

                </div>

                <!-- BUTTON -->

                <button type="submit" class="submit-btn">

                    <i class="bi bi-check-circle"></i>

                    Update Password

                </button>

            </form>

        <?php endif; ?>

        <!-- BACK TO LOGIN -->

        <div class="back-link">

            <a href="login.php">

                <i class="bi bi-arrow-left"></i>

                Back to Login

            </a>

        </div>

    </div>

</body>

</html>