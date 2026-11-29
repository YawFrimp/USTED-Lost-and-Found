<?php

include "../config/database.php";
include "../config/session.php";

// Check whether the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Find user using email
    $stmt = $conn->prepare(
        "SELECT * FROM users WHERE email = ?"
    );

    $stmt->bind_param("s", $email);

    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $user = $result->fetch_assoc();

        // Verify password
        if (password_verify($password, $user['password'])) {

            // Regenerate session ID
            session_regenerate_id(true);

            // Store user information in session
            $_SESSION['user_id'] = $user['user_id'];

            $_SESSION['username'] = $user['full_name'];

            $_SESSION['email'] = $user['email'];

            $_SESSION['role'] = $user['role'];

            // Redirect to dashboard
            header("Location: ../dashboard/index.php");

            exit();

        } else {

            $_SESSION['login_error'] =
            "Incorrect email or password.";

        }

    } else {

        $_SESSION['login_error'] =
        "Incorrect email or password.";

    }

    $stmt->close();

    header("Location: login.php");

    exit();

} else {

    header("Location: login.php");

    exit();

}

?>