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

// Retrieve user information
$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, phone, role
     FROM users
     WHERE user_id = ?"
);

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

                // If editing your own account, update session details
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

    <title>Edit User | USTED Lost and Found</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
            margin: 0;
        }

        .topbar {
            background: #123b64;
            color: white;
            padding: 18px 30px;
        }

        .container {
            max-width: 650px;
            margin: 40px auto;
            padding: 20px;
        }

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        h2 {
            color: #123b64;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }

        .btn {
            padding: 11px 20px;
            background: #123b64;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            text-decoration: none;
            color: #123b64;
        }

        .alert {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .success {
            background: #d4edda;
            color: #155724;
        }

        .danger {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>

<body>

<div class="topbar">
    <h2>USTED Lost and Found</h2>
</div>

<div class="container">

    <a href="index.php" class="back-link">
        &larr; Back to Users
    </a>

    <div class="form-card">

        <h2>Edit User Information</h2>

        <?php if (!empty($message)): ?>
            <div class="alert <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Full Name</label>

                <input
                    type="text"
                    name="full_name"
                    value="<?php echo htmlspecialchars($user['full_name']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    value="<?php echo htmlspecialchars($user['email']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Phone Number</label>

                <input
                    type="text"
                    name="phone"
                    value="<?php echo htmlspecialchars($user['phone']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Account Type</label>

                <select name="role" required>

                    <option value="student"
                        <?php if ($user['role'] === 'student') echo 'selected'; ?>>
                        Student
                    </option>

                    <option value="staff"
                        <?php if ($user['role'] === 'staff') echo 'selected'; ?>>
                        Staff
                    </option>

                    <option value="admin"
                        <?php if ($user['role'] === 'admin') echo 'selected'; ?>>
                        Administrator
                    </option>

                </select>
            </div>

            <button type="submit" class="btn">
                Update User
            </button>

        </form>

    </div>

</div>

</body>
</html>