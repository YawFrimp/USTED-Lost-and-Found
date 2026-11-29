<?php

require_once "../config/session.php";
require_once "email_functions.php";

// Only administrators can access this test page
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    die("Access denied. Only administrators can test email delivery.");
}

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $recipient_email = trim($_POST['recipient_email'] ?? '');
    $recipient_name = trim($_POST['recipient_name'] ?? '');

    if (empty($recipient_email) || empty($recipient_name)) {

        $message = "Please enter the recipient's name and email address.";
        $message_type = "danger";

    } else {

        $subject = "USTED Lost and Found - Email Test";

        $htmlContent = "
            <div style='font-family: Arial, sans-serif; padding: 20px;'>
                <h2 style='color: #123b64;'>USTED Lost and Found</h2>

                <p>Hello " . htmlspecialchars($recipient_name, ENT_QUOTES, 'UTF-8') . ",</p>

                <p>
                    This is a test email from the USTED Lost and Found
                    Management System.
                </p>

                <p>
                    The Brevo Email API integration is working.
                </p>

                <p>Thank you.</p>

                <strong>USTED Lost and Found Team</strong>
            </div>
        ";

        $textContent = "Hello " . $recipient_name . ",
        
This is a test email from the USTED Lost and Found Management System.

The Brevo Email API integration is working.

Thank you.
USTED Lost and Found Team.";

        $result = sendEmail(
            $recipient_email,
            $recipient_name,
            $subject,
            $htmlContent,
            $textContent
        );

        if ($result['success']) {
            $message = "Email request successfully accepted by Brevo. Check the recipient's inbox.";
            $message_type = "success";
        } else {
            $message = $result['message'];
            $message_type = "danger";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Test Email - USTED Lost and Found</title>

    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">

    <style>
        body {
            background: #f1f4f8;
            font-family: Arial, sans-serif;
        }

        .test-container {
            max-width: 550px;
            margin: 70px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .test-title {
            color: #123b64;
            font-weight: bold;
            text-align: center;
            margin-bottom: 25px;
        }

        .btn-primary {
            background: #123b64;
            border: none;
        }

        .btn-primary:hover {
            background: #0b2948;
        }
    </style>
</head>

<body>

    <div class="test-container">

        <h3 class="test-title">
            <i class="bi bi-envelope-check"></i>
            Test Email Integration
        </h3>

        <?php if (!empty($message)): ?>

            <div class="alert alert-<?php echo htmlspecialchars($message_type); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">Recipient's Name</label>

                <input
                    type="text"
                    name="recipient_name"
                    class="form-control"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label">Recipient's Email Address</label>

                <input
                    type="email"
                    name="recipient_email"
                    class="form-control"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-send"></i>
                Send Test Email
            </button>

        </form>

        <div class="text-center mt-3">
            <a href="../Dashboard/index.php" class="text-decoration-none">
                Back to Dashboard
            </a>
        </div>

    </div>

</body>
</html>