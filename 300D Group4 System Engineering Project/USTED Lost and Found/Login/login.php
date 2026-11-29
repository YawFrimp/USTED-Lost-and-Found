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
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #0b2540, #123b64, #285781);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 950px;
            min-height: 550px;
            display: flex;
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 15px 45px rgba(0,0,0,0.25);
        }

        /* LEFT PANEL */

        .login-banner {
            width: 45%;
            background: #123b64;
            color: white;
            padding: 55px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-banner .logo {
            width: 75px;
            height: 75px;
            border: 2px solid rgba(255,255,255,0.7);
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 35px;
            margin-bottom: 25px;
        }

        .login-banner h1 {
            font-size: 29px;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .login-banner p {
            color: #dce8f5;
            line-height: 1.8;
            font-size: 15px;
        }

        .banner-divider {
            width: 65px;
            height: 4px;
            background: #ffffff;
            margin: 15px 0 20px;
            border-radius: 5px;
        }

        .banner-message {
            margin-top: 25px;
            font-size: 13px;
            color: #dce8f5;
        }

        /* RIGHT PANEL */

        .login-form-section {
            width: 55%;
            padding: 55px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-heading h2 {
            color: #123b64;
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .login-heading p {
            color: #777;
            margin-bottom: 30px;
        }

        .form-label {
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group-text {
            background: #f1f5f9;
            border: 1px solid #ced4da;
            color: #123b64;
        }

        .form-control {
            padding: 12px;
            border: 1px solid #ced4da;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #123b64;
            box-shadow: 0 0 0 0.2rem rgba(18,59,100,0.12);
        }

        .password-toggle {
            cursor: pointer;
            background: #f1f5f9;
            border: 1px solid #ced4da;
            color: #123b64;
        }

        .login-btn {
            background: #123b64;
            color: white;
            border: none;
            padding: 13px;
            width: 100%;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            margin-top: 10px;
            transition: 0.3s;
        }

        .login-btn:hover {
            background: #285781;
            color: white;
        }

        .register-link {
            text-align: center;
            margin-top: 25px;
            color: #666;
            font-size: 14px;
        }

        .register-link a {
            color: #123b64;
            font-weight: bold;
            text-decoration: none;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        .login-footer {
            text-align: center;
            color: #888;
            font-size: 12px;
            margin-top: 25px;
        }

        /* MOBILE RESPONSIVENESS */

        @media (max-width: 768px) {

            .login-wrapper {
                max-width: 480px;
                flex-direction: column;
            }

            .login-banner {
                width: 100%;
                padding: 35px 30px;
                text-align: center;
                align-items: center;
            }

            .login-banner h1 {
                font-size: 24px;
            }

            .login-form-section {
                width: 100%;
                padding: 35px 30px;
            }

        }

    </style>

</head>

<body>

    <div class="login-wrapper">

        <!-- LEFT SIDE -->

        <div class="login-banner">

            <div class="logo">
                <i class="bi bi-search"></i>
            </div>

            <h1>USTED Lost and Found</h1>

            <div class="banner-divider"></div>

            <p>
                Welcome to the USTED Campus Lost and Found
                Management System.
            </p>

            <p>
                Helping students and staff report, locate,
                and recover lost belongings on campus.
            </p>

            <div class="banner-message">
                <i class="bi bi-shield-check"></i>
                Secure and reliable campus item management.
            </div>

        </div>


        <!-- RIGHT SIDE -->

        <div class="login-form-section">

            <div class="login-heading">

                <h2>Welcome Back!</h2>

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

                        <span class="input-group-text password-toggle"
                              onclick="togglePassword()">

                            <i class="bi bi-eye" id="eyeIcon"></i>

                        </span>

                    </div>

                </div>


                <button type="submit" class="login-btn">

                    <i class="bi bi-box-arrow-in-right"></i>

                    Login to Your Account

                </button>

            </form>


            <div class="register-link">

                Don't have an account?

                <a href="register.php">Create an Account</a>

            </div>


            <div class="login-footer">

                &copy; <?php echo date("Y"); ?>
                USTED Lost and Found Management System.

                <br>

                All Rights Reserved.

            </div>

        </div>

    </div>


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