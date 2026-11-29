<?php

require_once "../config/database.php";

$message = "";
$message_type = "";

// Process registration form
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Collect form data
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? '';

    // Validate empty fields
    if (
        empty($full_name) ||
        empty($email) ||
        empty($password) ||
        empty($confirm_password) ||
        empty($role)
    ) {

        $message = "Please fill in all required fields.";
        $message_type = "danger";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "danger";

    } elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";
        $message_type = "danger";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";
        $message_type = "danger";

    } elseif (!in_array($role, ['student', 'staff'], true)) {

        $message = "Invalid account type.";
        $message_type = "danger";

    } else {

        // Check whether email already exists
        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "This email address is already registered.";
            $message_type = "danger";

        } else {

            // Encrypt password
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert user into database
            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, email, password, phone, role)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssss",
                $full_name,
                $email,
                $hashed_password,
                $phone,
                $role
            );

            if ($stmt->execute()) {

                $message = "Registration successful! You can now login.";
                $message_type = "success";

            } else {

                $message = "Registration failed. Please try again.";
                $message_type = "danger";

            }

            $stmt->close();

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

    <title>Register | USTED Lost and Found</title>

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body class="auth-page">

<div class="auth-container">

    <div class="auth-card">

        <div class="auth-header">

            <h2>USTED Lost and Found</h2>

            <p>Create Your Account</p>

        </div>

        <div class="auth-body">

            <?php if (!empty($message)): ?>

                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="register.php">

                <div class="form-group">

                    <label>Full Name</label>

                    <input
                        type="text"
                        name="full_name"
                        class="form-control"
                        placeholder="Enter your full name"
                        required
                        value="<?php echo htmlspecialchars($full_name ?? ''); ?>"
                    >

                </div>

                <div class="form-group">

                    <label>Email Address</label>

                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        placeholder="Enter your email"
                        required
                        value="<?php echo htmlspecialchars($email ?? ''); ?>"
                    >

                </div>

                <div class="form-group">

                    <label>Phone Number</label>

                    <input
                        type="text"
                        name="phone"
                        class="form-control"
                        placeholder="Enter your phone number"
                    >

                </div>

                <div class="form-group">

                    <label>Account Type</label>

                    <select name="role" class="form-control" required>

                        <option value="">Select Account Type</option>

                        <option value="student">Student</option>

                        <option value="staff">Staff</option>

                    </select>

                </div>

                <div class="form-group">

                    <label>Password</label>

                    <input
                        type="password"
                        name="password"
                        class="form-control"
                        placeholder="Create a password"
                        minlength="8"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Confirm Password</label>

                    <input
                        type="password"
                        name="confirm_password"
                        class="form-control"
                        placeholder="Confirm your password"
                        required
                    >

                </div>

                <button type="submit" class="btn-primary">

                    Register

                </button>

            </form>

            <p class="auth-link">

                Already have an account?

                <a href="login.php">Login Here</a>

            </p>

        </div>

    </div>

</div>

</body>
</html>
```