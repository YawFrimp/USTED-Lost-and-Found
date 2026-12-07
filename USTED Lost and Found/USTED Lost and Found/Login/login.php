<?php

include "../config/session.php";

$error = "";

if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | USTED Lost and Found</title>

    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", Arial, sans-serif;
            background: linear-gradient(135deg, #0b2540, #123b64, #285781);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
        }

        /* MAIN LOGIN CARD */

        .login-wrapper {
            width: 100%;
            max-width: 480px;
            background: #ffffff;
            padding: 45px 40px;
            border-radius: 22px;
            box-shadow: 0 20px 55px rgba(0, 0, 0, 0.25);
        }

        /* LOGO */

        .login-logo {
            width: 75px;
            height: 75px;
            background: linear-gradient(135deg, #123b64, #23669d);
            color: white;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 34px;
            margin: 0 auto 20px;
            box-shadow: 0 6px 15px rgba(18, 59, 100, 0.2);
        }

        /* HEADING */

        .login-heading {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-heading h2 {
            color: #123b64;
            font-size: 27px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .login-heading h3 {
            color: #123b64;
            font-size: 17px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .login-heading p {
            color: #777;
            font-size: 14px;
            margin-bottom: 0;
        }

        /* FORM LABELS */

        .form-label {
            color: #263445;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 9px;
        }

        /* ROUNDED AND LONG INPUT FIELDS */

        .input-group {
            display: flex;
            width: 100%;
            height: 55px;
            margin-bottom: 22px;
            border: 1px solid #d5dce5;
            border-radius: 14px;
            overflow: hidden;
            background: #ffffff;
            transition: 0.3s ease;
        }

        .input-group:focus-within {
            border-color: #23669d;
            box-shadow: 0 0 0 4px rgba(35, 102, 157, 0.12);
        }

        .input-group-text {
            border: none;
            border-radius: 0;
            background: #f1f5f9;
            color: #123b64;
            padding: 0 17px;
            font-size: 17px;
        }

        .form-control {
            width: 100%;
            height: 55px;
            border: none;
            border-radius: 0;
            padding: 12px 15px;
            font-size: 14px;
            outline: none;
            box-shadow: none;
        }

        .form-control:focus {
            border: none;
            outline: none;
            box-shadow: none;
        }

        .form-control::placeholder {
            color: #a0a8b3;
        }

        /* PASSWORD VISIBILITY BUTTON */

        .password-toggle {
            cursor: pointer;
            border: none;
            background: #f1f5f9;
            color: #123b64;
            padding: 0 17px;
            font-size: 17px;
        }

        .password-toggle:hover {
            background: #e4edf6;
        }

        /* FORGOT PASSWORD */

        .forgot-password {
            text-align: right;
            margin-top: -5px;
            margin-bottom: 23px;
            font-size: 13px;
        }

        .forgot-password a {
            color: #23669d;
            font-weight: 600;
            text-decoration: none;
        }

        .forgot-password a:hover {
            text-decoration: underline;
        }

        /* LOGIN BUTTON */

        .login-btn {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 13px;
            background: linear-gradient(135deg, #123b64, #23669d);
            color: white;
            font-size: 15px;
            font-weight: 700;
            transition: 0.3s ease;
            margin-top: 5px;
        }

        .login-btn:hover {
            background: linear-gradient(135deg, #0b2540, #174c79);
            transform: translateY(-2px);
            box-shadow: 0 7px 18px rgba(18, 59, 100, 0.2);
        }

        /* REGISTER LINK */

        .register-link {
            text-align: center;
            margin-top: 25px;
            color: #777;
            font-size: 14px;
        }

        .register-link a {
            color: #23669d;
            font-weight: 700;
            text-decoration: none;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        /* FOOTER */

        .login-footer {
            text-align: center;
            color: #999;
            font-size: 12px;
            margin-top: 25px;
            line-height: 1.7;
        }

        /* ERROR MESSAGE */

        .alert {
            border-radius: 12px;
            font-size: 14px;
        }

        /* MOBILE RESPONSIVENESS */

        @media (max-width: 576px) {

            body {
                padding: 15px;
            }

            .login-wrapper {
                padding: 35px 23px;
                border-radius: 18px;
            }

            .login-heading h2 {
                font-size: 24px;
            }

        }

    </style>

</head>

<body>

    <div class="login-wrapper">

        <!-- LOGO -->

        <div class="login-logo">
            <i class="bi bi-search"></i>
        </div>

        <!-- HEADING -->

        <div class="login-heading">

            <h2>USTED Lost and Found</h2>

            <h3>Welcome Back!</h3>

            <p>Sign in to access your account.</p>

        </div>

        <!-- ERROR MESSAGE -->

        <?php if (!empty($error)): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-circle"></i>

                <?php echo htmlspecialchars($error); ?>

            </div>

        <?php endif; ?>

        <!-- LOGIN FORM -->

        <form action="authenticate.php" method="POST">

            <!-- EMAIL -->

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
                        placeholder="Enter your email address"
                        required
                    >

                </div>

            </div>

            <!-- PASSWORD -->

            <div class="mb-3">

                <label class="form-label">
                    Password
                </label>

                <div class="input-group">

                    <span class="input-group-text">
                        <i class="bi bi-lock"></i>
                    </span>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control"
                        placeholder="Enter your password"
                        required
                    >

                    <span
                        class="input-group-text password-toggle"
                        onclick="togglePassword()">

                        <i class="bi bi-eye" id="eyeIcon"></i>

                    </span>

                </div>

            </div>

            <!-- FORGOT PASSWORD -->

            <div class="forgot-password">

                <a href="forgot_password.php">

                    <i class="bi bi-key"></i>
                    Forgot Password?

                </a>

            </div>

            <!-- LOGIN BUTTON -->

            <button type="submit" class="login-btn">

                <i class="bi bi-box-arrow-in-right"></i>

                Login to Your Account

            </button>

        </form>

        <!-- REGISTER LINK -->

        <div class="register-link">

            Don't have an account?

            <a href="register.php">Create an Account</a>

        </div>

        <!-- FOOTER -->

        <div class="login-footer">

            &copy; <?php echo date("Y"); ?>

            USTED Lost and Found Management System.

            <br>

            All Rights Reserved.

        </div>

    </div>

    <!-- PASSWORD VISIBILITY SCRIPT -->

    <script>

        function togglePassword() {

            const password = document.getElementById("password");

            const eyeIcon = document.getElementById("eyeIcon");

            if (password.type === "password") {

                password.type = "text";

                eyeIcon.classList.remove("bi-eye");

                eyeIcon.classList.add("bi-eye-slash");

            } else {

                password.type = "password";

                eyeIcon.classList.remove("bi-eye-slash");

                eyeIcon.classList.add("bi-eye");

            }

        }

    </script>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>

</body>

</html>