<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// Allow administrators only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Only administrators can edit users.");
}

// Validate user ID
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die("Invalid user ID.");
}

$id = (int) $_GET['id'];

$message = "";
$message_type = "";

// Escape output
function clean($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Retrieve user information
$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, phone, role
     FROM users
     WHERE user_id = ?"
);

if (!$stmt) {
    die("Database query error: " . $conn->error);
}

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("User not found.");
}

$user = $result->fetch_assoc();
$stmt->close();

// Update user information
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? '';

    if (empty($full_name) || empty($email) || empty($phone) || empty($role)) {

        $message = "All fields are required.";
        $message_type = "danger";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "danger";

    } elseif (!in_array($role, ['student', 'staff', 'admin'], true)) {

        $message = "Invalid account type.";
        $message_type = "danger";

    } else {

        // Check whether another user already uses this email
        $check = $conn->prepare(
            "SELECT user_id FROM users
             WHERE email = ? AND user_id != ?"
        );

        $check->bind_param("si", $email, $id);
        $check->execute();

        $email_result = $check->get_result();

        if ($email_result->num_rows > 0) {

            $message = "This email address is already registered.";
            $message_type = "danger";

        } else {

            $update = $conn->prepare(
                "UPDATE users
                 SET full_name = ?, email = ?, phone = ?, role = ?
                 WHERE user_id = ?"
            );

            $update->bind_param(
                "ssssi",
                $full_name,
                $email,
                $phone,
                $role,
                $id
            );

            if ($update->execute()) {

                $message = "User information updated successfully!";
                $message_type = "success";

                // Update displayed information
                $user['full_name'] = $full_name;
                $user['email'] = $email;
                $user['phone'] = $phone;
                $user['role'] = $role;

                // Update session if editing your own account
                if ($id === (int)$_SESSION['user_id']) {
                    $_SESSION['username'] = $full_name;
                    $_SESSION['email'] = $email;
                    $_SESSION['role'] = $role;
                }

            } else {

                $message = "Unable to update user information.";
                $message_type = "danger";

            }

            $update->close();

        }

        $check->close();

    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit User | USTED</title>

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
            max-width: 1100px;
            margin: auto;
            width: 100%;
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

        .page-header h2 {
            font-weight: 700;
            margin-bottom: 8px;
        }

        .page-header p {
            margin: 0;
            color: #e0ecf7;
        }

        /* Form Card */

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #183b5b;
            margin-bottom: 8px;
        }

        .section-description {
            color: #7b8794;
            font-size: 14px;
            margin-bottom: 25px;
        }

        /* Form Fields */

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #35536e;
            font-weight: 600;
            font-size: 14px;
        }

        .form-control,
        .form-select {
            padding: 12px 14px;
            border: 1px solid #dce3eb;
            border-radius: 8px;
            font-size: 14px;
            color: #536273;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #23669d;
            box-shadow: 0 0 0 3px rgba(35,102,157,0.1);
        }

        /* Alerts */

        .alert {
            border-radius: 8px;
            padding: 13px 16px;
            font-size: 14px;
        }

        /* Buttons */

        .button-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .btn-save {
            background: #23669d;
            color: white;
            border: none;
            padding: 11px 20px;
            border-radius: 7px;
            font-weight: 600;
            transition: 0.2s;
        }

        .btn-save:hover {
            background: #123b64;
            color: white;
        }

        .btn-cancel {
            background: #edf0f4;
            color: #536273;
            border: none;
            padding: 11px 20px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.2s;
        }

        .btn-cancel:hover {
            background: #dce3eb;
            color: #263445;
        }

        /* Responsive */

        @media (max-width: 768px) {

            .page-container {
                padding: 15px;
            }

            .page-header {
                padding: 22px;
            }

            .form-card {
                padding: 20px;
            }

        }

    </style>

</head>

<body>

<?php include "../includes/navbar.php"; ?>


<div class="page-container">

    <!-- Page Header -->

    <div class="page-header">

        <h2>
            <i class="bi bi-person-gear me-2"></i>
            Edit User
        </h2>

        <p>
            Update the information and account type of a registered user.
        </p>

    </div>


    <!-- Form Card -->

    <div class="form-card">

        <h4 class="section-title">

            <i class="bi bi-pencil-square me-2"></i>
            Edit User Information

        </h4>

        <p class="section-description">
            Modify the user's details using the form below.
        </p>


        <!-- Success or Error Message -->

        <?php if (!empty($message)): ?>

            <div class="alert alert-<?= $message_type ?> alert-dismissible fade show">

                <?php if ($message_type === 'success'): ?>

                    <i class="bi bi-check-circle-fill me-2"></i>

                <?php else: ?>

                    <i class="bi bi-exclamation-triangle-fill me-2"></i>

                <?php endif; ?>

                <?= clean($message) ?>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                </button>

            </div>

        <?php endif; ?>


        <!-- Edit Form -->

        <form method="POST">

            <div class="form-group">

                <label>
                    <i class="bi bi-person me-1"></i>
                    Full Name
                </label>

                <input
                    type="text"
                    name="full_name"
                    class="form-control"
                    value="<?= clean($user['full_name']) ?>"
                    placeholder="Enter full name"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    <i class="bi bi-envelope me-1"></i>
                    Email Address
                </label>

                <input
                    type="email"
                    name="email"
                    class="form-control"
                    value="<?= clean($user['email']) ?>"
                    placeholder="Enter email address"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    <i class="bi bi-telephone me-1"></i>
                    Phone Number
                </label>

                <input
                    type="text"
                    name="phone"
                    class="form-control"
                    value="<?= clean($user['phone']) ?>"
                    placeholder="Enter phone number"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    <i class="bi bi-shield-check me-1"></i>
                    Account Type
                </label>

                <select name="role" class="form-select" required>

                    <option value="student"
                        <?= $user['role'] === 'student' ? 'selected' : '' ?>>
                        Student
                    </option>

                    <option value="staff"
                        <?= $user['role'] === 'staff' ? 'selected' : '' ?>>
                        Staff
                    </option>

                    <option value="admin"
                        <?= $user['role'] === 'admin' ? 'selected' : '' ?>>
                        Administrator
                    </option>

                </select>

            </div>


            <!-- Buttons -->

            <div class="button-group">

                <button type="submit" class="btn-save">

                    <i class="bi bi-check-circle me-2"></i>
                    Update User

                </button>


                <a href="index.php" class="btn-cancel">

                    <i class="bi bi-arrow-left me-2"></i>
                    Back to Users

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