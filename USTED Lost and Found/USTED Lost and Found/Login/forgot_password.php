```php
<?php

require_once "../config/session.php";
require_once "../config/database.php";
require_once "../notifications/email_functions.php";

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "danger";

    } else {

        $stmt = $conn->prepare("
            SELECT user_id, full_name, email
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();

        $message = "If an account exists with that email address, a password-reset link will be sent.";
        $message_type = "success";

        if ($user) {

            try {

                $token = bin2hex(random_bytes(32));
                $token_hash = hash("sha256", $token);

                $expires_at = date(
                    "Y-m-d H:i:s",
                    time() + (30 * 60)
                );

                $delete = $conn->prepare("
                    DELETE FROM password_resets
                    WHERE user_id = ?
                ");

                $delete->bind_param("i", $user['user_id']);
                $delete->execute();
                $delete->close();

                $insert = $conn->prepare("
                    INSERT INTO password_resets
                    (user_id, token_hash, expires_at)
                    VALUES (?, ?, ?)
                ");

                $insert->bind_param(
                    "iss",
                    $user['user_id'],
                    $token_hash,
                    $expires_at
                );

                $insert->execute();
                $insert->close();

                $protocol = (
                    !empty($_SERVER['HTTPS']) &&
                    $_SERVER['HTTPS'] !== 'off'
                ) ? "https://" : "http://";

                $base_path = rtrim(
                    dirname(dirname($_SERVER['SCRIPT_NAME'])),
                    "/\\"
                );

                $reset_link = $protocol .
                    $_SERVER['HTTP_HOST'] .
                    $base_path .
                    "/login/reset_password.php?token=" .
                    urlencode($token);

                $name = htmlspecialchars(
                    $user['full_name'],
                    ENT_QUOTES,
                    'UTF-8'
                );

                $safe_link = htmlspecialchars(
                    $reset_link,
                    ENT_QUOTES,
                    'UTF-8'
                );

                $subject = "USTED Lost and Found - Password Reset";

                $htmlContent = "
                    <div style='font-family:Arial,sans-serif;
                                max-width:600px;
                                margin:auto;
                                padding:25px;
                                border:1px solid #ddd;
                                border-radius:10px;'>

                        <h2 style='color:#123b64;'>
                            Password Reset Request
                        </h2>

                        <p>Hello {$name},</p>

                        <p>
                            We received a request to reset your
                            USTED Lost and Found account password.
                        </p>

                        <p>
                            Click the button below to create
                            a new password.
                        </p>

                        <p style='text-align:center;margin:30px 0;'>

                            <a href='{$safe_link}'
                               style='background:#123b64;
                                      color:white;
                                      padding:13px 25px;
                                      text-decoration:none;
                                      border-radius:6px;
                                      display:inline-block;'>

                                Reset My Password

                            </a>

                        </p>

                        <p>
                            This link expires in 30 minutes
                            and can only be used once.
                        </p>

                        <p>
                            If you did not request a password
                            reset, you can ignore this email.
                        </p>

                        <hr>

                        <p style='color:#777;font-size:12px;'>
                            USTED Lost and Found Management System.
                        </p>

                    </div>
                ";

                $textContent = "
                    Hello {$user['full_name']},

                    You requested a password reset.

                    Open this link to reset your password:

                    {$reset_link}

                    This link expires in 30 minutes.

                    If you did not request this, ignore this email.
                ";

                $emailResult = sendEmail(
                    $user['email'],
                    $user['full_name'],
                    $subject,
                    $htmlContent,
                    $textContent
                );

                if (
                    !isset($emailResult['success']) ||
                    !$emailResult['success']
                ) {

                    $delete = $conn->prepare("
                        DELETE FROM password_resets
                        WHERE user_id = ?
                    ");

                    $delete->bind_param("i", $user['user_id']);
                    $delete->execute();
                    $delete->close();

                    error_log(
                        "Password reset email failed: " .
                        ($emailResult['message'] ?? 'Unknown error')
                    );
                }

            } catch (Throwable $e) {

                error_log(
                    "Password reset error: " . $e->getMessage()
                );

            }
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

    <title>Forgot Password | USTED Lost and Found</title>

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
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px 15px;
            background:
                radial-gradient(circle at top left, rgba(255,255,255,0.12), transparent 35%),
                radial-gradient(circle at bottom right, rgba(255,255,255,0.10), transparent 35%),
                linear-gradient(135deg, #123b64, #23669d);
            font-family: "Segoe UI", Arial, sans-serif;
        }

        .page-container {
            width: 100%;
            max-width: 470px;
        }

        /* MAIN CARD */

        .forgot-card {
            width: 100%;
            background: #ffffff;
            padding: 45px 40px;
            border-radius: 20px;
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.22);
        }

        /* ICON */

        .icon-container {
            width: 85px;
            height: 85px;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 22px;
            border-radius: 50%;
            background: #eaf2fb;
            color: #123b64;
            font-size: 38px;
            box-shadow: 0 5px 15px rgba(18, 59, 100, 0.08);
        }

        /* HEADING */

        .page-title {
            text-align: center;
            color: #123b64;
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .description {
            text-align: center;
            color: #718096;
            font-size: 14px;
            line-height: 1.8;
            margin-bottom: 32px;
        }

        /* FORM */

        .form-label {
            font-size: 14px;
            font-weight: 600;
            color: #263445;
            margin-bottom: 9px;
        }

        .input-group {
            display: flex;
            width: 100%;
            flex-wrap: nowrap;
            border: 1px solid #dce3ec;
            border-radius: 12px;
            overflow: hidden;
            background: #ffffff;
            transition: 0.3s;
        }

        .input-group:focus-within {
            border-color: #23669d;
            box-shadow: 0 0 0 4px rgba(35, 102, 157, 0.12);
        }

        .input-group-text {
            flex: 0 0 55px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f4f7fb;
            color: #23669d;
            border: none;
            border-radius: 0;
            font-size: 18px;
        }

        .input-group .form-control {
            flex: 1 1 auto;
            min-width: 0;
            width: 1%;
            height: 54px;
            padding: 12px 16px;
            border: none;
            border-radius: 0;
            outline: none;
            box-shadow: none;
            font-size: 14px;
            color: #263445;
            background: #ffffff;
        }

        .input-group .form-control::placeholder {
            color: #a0aec0;
            opacity: 1;
        }

        .input-group .form-control:focus {
            border: none;
            box-shadow: none;
        }

        /* SUBMIT BUTTON */

        .submit-btn {
            width: 100%;
            height: 52px;
            border: none;
            border-radius: 11px;
            background: linear-gradient(135deg, #123b64, #23669d);
            color: #ffffff;
            font-weight: 600;
            font-size: 15px;
            margin-top: 22px;
            transition: all 0.3s ease;
            box-shadow: 0 5px 14px rgba(18, 59, 100, 0.18);
        }

        .submit-btn:hover {
            background: linear-gradient(135deg, #0d2e4d, #174e7c);
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(18, 59, 100, 0.25);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        /* ALERT */

        .alert {
            border-radius: 10px;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 22px;
        }

        /* BACK TO LOGIN */

        .back-link {
            text-align: center;
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1px solid #edf0f5;
        }

        .back-link a {
            color: #23669d;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.3s;
        }

        .back-link a:hover {
            color: #123b64;
            text-decoration: underline;
        }

        /* FOOTER */

        .footer-text {
            text-align: center;
            color: rgba(255,255,255,0.85);
            font-size: 12px;
            margin-top: 25px;
            line-height: 1.6;
        }

        /* MOBILE */

        @media (max-width: 480px) {

            .forgot-card {
                padding: 35px 22px;
                border-radius: 16px;
            }

            .page-title {
                font-size: 23px;
            }

            .icon-container {
                width: 75px;
                height: 75px;
                font-size: 32px;
            }

            .description {
                font-size: 13px;
            }

        }

    </style>

</head>

<body>

    <div class="page-container">

        <div class="forgot-card">

            <div class="icon-container">
                <i class="bi bi-shield-lock"></i>
            </div>

            <h2 class="page-title">
                Forgot Password?
            </h2>

            <p class="description">
                Don't worry! Enter your registered email address
                and we'll send you a secure link to reset your password.
            </p>

            <?php if (!empty($message)): ?>

                <div class="alert alert-<?php echo htmlspecialchars($message_type); ?>">

                    <i class="bi bi-info-circle me-2"></i>

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">

                    <label class="form-label">
                        Email Address
                    </label>

                    <div class="input-group">

                        <span class="input-group-text">
                            <i class="bi bi-envelope"></i>
                        </span>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            placeholder="Enter your registered email"
                            autocomplete="email"
                            required
                        >

                    </div>

                </div>

                <button type="submit" class="submit-btn">

                    <i class="bi bi-send me-2"></i>
                    Send Reset Link

                </button>

            </form>

            <div class="back-link">

                <a href="login.php">
                    <i class="bi bi-arrow-left me-1"></i>
                    Back to Login
                </a>

            </div>

        </div>

        <div class="footer-text">
            © 2026 USTED Lost and Found Management System.
            All Rights Reserved.
        </div>

    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>

</body>

</html>
```