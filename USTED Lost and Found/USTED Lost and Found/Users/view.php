<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// Check administrator permission
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Only administrators can view user details.");
}

// Validate user ID
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die("Invalid user ID.");
}

$id = (int) $_GET['id'];

// Escape output
function clean($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Retrieve user information
$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, phone, role, date_registered
     FROM users
     WHERE user_id = ?"
);

if (!$stmt) {
    die("Database query error: " . $conn->error);
}

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("No user was found with ID: " . clean($id));
}

$user = $result->fetch_assoc();

$stmt->close();

// Role badge
$role_class = 'role-student';

if (strtolower($user['role']) === 'admin') {
    $role_class = 'role-admin';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View User | USTED</title>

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

        /* User Information Card */

        .content-card {
            background: white;
            border-radius: 14px;
            padding: 30px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #183b5b;
            margin-bottom: 20px;
        }

        /* User Profile */

        .profile-section {
            text-align: center;
            padding: 25px 15px;
            border-bottom: 1px solid #edf0f4;
            margin-bottom: 15px;
        }

        .profile-icon {
            width: 85px;
            height: 85px;
            border-radius: 50%;
            background: #e4effb;
            color: #23669d;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin: 0 auto 15px;
        }

        .profile-section h4 {
            color: #183b5b;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .role-badge {
            padding: 7px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            text-transform: capitalize;
        }

        .role-admin {
            background: #eee8ff;
            color: #7652c8;
        }

        .role-student {
            background: #e4effb;
            color: #23669d;
        }

        /* Details */

        .detail-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 17px 10px;
            border-bottom: 1px solid #edf0f4;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: #35536e;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .detail-label i {
            color: #23669d;
            font-size: 18px;
        }

        .detail-value {
            color: #536273;
            text-align: right;
            overflow-wrap: anywhere;
        }

        /* Buttons */

        .button-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .btn-edit {
            background: #fff1c9;
            color: #936700;
            border: none;
            padding: 10px 18px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.2s;
        }

        .btn-edit:hover {
            background: #e5b93e;
            color: #263445;
        }

        .btn-back {
            background: #edf0f4;
            color: #536273;
            border: none;
            padding: 10px 18px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.2s;
        }

        .btn-back:hover {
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

            .content-card {
                padding: 18px;
            }

            .detail-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 7px;
            }

            .detail-value {
                text-align: left;
                padding-left: 28px;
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
            <i class="bi bi-person-vcard me-2"></i>
            User Details
        </h2>

        <p>
            View complete information about this registered user.
        </p>

    </div>


    <!-- User Information -->

    <div class="content-card">

        <!-- Profile -->

        <div class="profile-section">

            <div class="profile-icon">
                <i class="bi bi-person-fill"></i>
            </div>

            <h4><?= clean($user['full_name']) ?></h4>

            <span class="role-badge <?= $role_class ?>">
                <?= clean(ucfirst($user['role'])) ?>
            </span>

        </div>


        <!-- Details -->

        <h5 class="section-title">

            <i class="bi bi-info-circle me-2"></i>
            Personal Information

        </h5>


        <div class="detail-row">

            <div class="detail-label">
                <i class="bi bi-hash"></i>
                User ID
            </div>

            <div class="detail-value">
                #<?= (int)$user['user_id'] ?>
            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                <i class="bi bi-person"></i>
                Full Name
            </div>

            <div class="detail-value">
                <?= clean($user['full_name']) ?>
            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                <i class="bi bi-envelope"></i>
                Email Address
            </div>

            <div class="detail-value">
                <?= clean($user['email']) ?>
            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                <i class="bi bi-telephone"></i>
                Phone Number
            </div>

            <div class="detail-value">
                <?= clean($user['phone']) ?>
            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                <i class="bi bi-shield-check"></i>
                Account Type
            </div>

            <div class="detail-value">

                <span class="role-badge <?= $role_class ?>">
                    <?= clean(ucfirst($user['role'])) ?>
                </span>

            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                <i class="bi bi-calendar-check"></i>
                Date Registered
            </div>

            <div class="detail-value">
                <?= clean($user['date_registered']) ?>
            </div>

        </div>


        <!-- Buttons -->

        <div class="button-group">

            <a href="edit.php?id=<?= (int)$user['user_id'] ?>"
               class="btn-edit">

                <i class="bi bi-pencil-square me-2"></i>
                Edit User

            </a>


            <a href="index.php" class="btn-back">

                <i class="bi bi-arrow-left me-2"></i>
                Back to Users

            </a>

        </div>

    </div>

</div>


<!-- Footer -->

<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>