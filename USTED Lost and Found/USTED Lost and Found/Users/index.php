<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// Allow administrators only
if (($_SESSION['role'] ?? '') !== 'admin') {
    die("Access denied. Only administrators can manage users.");
}

// Escape output
function clean($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Search functionality
$search = "";

if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

if (!empty($search)) {

    $stmt = $conn->prepare(
        "SELECT user_id, full_name, email, phone, role, date_registered
         FROM users
         WHERE full_name LIKE ?
         OR email LIKE ?
         ORDER BY user_id DESC"
    );

    $search_term = "%" . $search . "%";

    $stmt->bind_param("ss", $search_term, $search_term);
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $result = $conn->query(
        "SELECT user_id, full_name, email, phone, role, date_registered
         FROM users
         ORDER BY user_id DESC"
    );

}

// Get user statistics
$stats_sql = "
    SELECT
        COUNT(*) AS total_users,
        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) AS admins,
        SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) AS students
    FROM users
";

$stats_result = $conn->query($stats_sql);

$total_users = 0;
$total_admins = 0;
$total_students = 0;

if ($stats_result) {

    $stats = $stats_result->fetch_assoc();

    $total_users = $stats['total_users'] ?? 0;
    $total_admins = $stats['admins'] ?? 0;
    $total_students = $stats['students'] ?? 0;

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Management | USTED</title>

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
            max-width: 1500px;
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
            box-shadow: 0 5px 18px rgba(18, 59, 100, 0.15);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .page-header h2 {
            font-weight: 700;
            margin-bottom: 8px;
        }

        .page-header p {
            margin: 0;
            color: #e0ecf7;
        }

        /* Statistics */

        .stat-card {
            background: white;
            border-radius: 13px;
            padding: 23px;
            display: flex;
            align-items: center;
            gap: 18px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            transition: 0.3s;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 7px 18px rgba(0,0,0,0.09);
        }

        .stat-icon {
            width: 55px;
            height: 55px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
        }

        .icon-blue {
            background: #e4effb;
            color: #23669d;
        }

        .icon-orange {
            background: #fff0dc;
            color: #e58a19;
        }

        .icon-purple {
            background: #eee8ff;
            color: #7652c8;
        }

        .stat-card h3 {
            font-size: 25px;
            font-weight: 700;
            margin: 0;
            color: #183b5b;
        }

        .stat-card p {
            color: #7b8794;
            margin: 4px 0 0;
            font-size: 14px;
        }

        /* Content Card */

        .content-card {
            background: white;
            border-radius: 14px;
            padding: 25px;
            margin-top: 30px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #183b5b;
        }

        /* Search Box */

        .search-box {
            position: relative;
            width: 320px;
            max-width: 100%;
        }

        .search-box input {
            padding: 11px 15px 11px 40px;
            border-radius: 8px;
            border: 1px solid #dce3eb;
            width: 100%;
            outline: none;
        }

        .search-box input:focus {
            border-color: #23669d;
            box-shadow: 0 0 0 3px rgba(35,102,157,0.1);
        }

        .search-box i {
            position: absolute;
            left: 13px;
            top: 13px;
            color: #8794a3;
        }

        .btn-search {
            background: #23669d;
            color: white;
            border: none;
            padding: 10px 17px;
            border-radius: 8px;
            font-weight: 600;
        }

        .btn-search:hover {
            background: #123b64;
            color: white;
        }

        .btn-reset {
            background: #edf0f4;
            color: #536273;
            border: none;
            padding: 10px 17px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }

        .btn-reset:hover {
            background: #dce3eb;
            color: #263445;
        }

        /* Table */

        .table {
            vertical-align: middle;
            margin-top: 20px;
        }

        .table thead th {
            background: #f0f5fa;
            color: #35536e;
            font-size: 13px;
            text-transform: uppercase;
            font-weight: 700;
            padding: 15px;
            border: none;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 14px 15px;
            color: #536273;
            font-size: 14px;
        }

        .table tbody tr:hover {
            background: #f8fbff;
        }

        /* Role Badges */

        .role-badge {
            padding: 7px 12px;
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

        .role-other {
            background: #edf0f4;
            color: #536273;
        }

        /* Action Buttons */

        .action-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            align-items: center;
        }

        .action-buttons .btn {
            font-size: 12px;
            padding: 6px 9px;
            border-radius: 6px;
            transition: 0.2s;
        }

        .btn-view {
            background: #e5effb;
            color: #23669d;
            border: none;
        }

        .btn-view:hover {
            background: #23669d;
            color: white;
        }

        .btn-edit {
            background: #fff1c9;
            color: #936700;
            border: none;
        }

        .btn-edit:hover {
            background: #e5b93e;
            color: #263445;
        }

        .btn-delete {
            background: #fde5e5;
            color: #c03939;
            border: none;
        }

        .btn-delete:hover {
            background: #c03939;
            color: white;
        }

        /* Empty State */

        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #8492a1;
        }

        .empty-state i {
            font-size: 55px;
            margin-bottom: 15px;
            color: #b8c8d8;
        }

        .empty-state h5 {
            color: #35536e;
            font-weight: 700;
        }

        /* Responsive */

        @media (max-width: 768px) {

            .page-container {
                padding: 15px;
            }

            .page-header {
                padding: 22px;
            }

            .header-content {
                align-items: flex-start;
            }

            .content-card {
                padding: 15px;
            }

            .search-box {
                width: 100%;
            }

            .search-form {
                width: 100%;
            }

            .search-actions {
                display: flex;
                gap: 8px;
                flex-wrap: wrap;
            }

        }

    </style>

</head>

<body>

<?php include "../includes/navbar.php"; ?>


<div class="page-container">

    <!-- Page Header -->

    <div class="page-header">

        <div class="header-content">

            <div>

                <h2>
                    <i class="bi bi-people-fill me-2"></i>
                    User Management
                </h2>

                <p>
                    View, manage and monitor registered users.
                </p>

            </div>

        </div>

    </div>


    <!-- Success Message -->

    <?php if (isset($_GET['message']) && $_GET['message'] === 'deleted'): ?>

        <div class="alert alert-success alert-dismissible fade show">

            <i class="bi bi-check-circle-fill me-2"></i>

            User deleted successfully!

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>

        </div>

    <?php endif; ?>


    <!-- Statistics -->

    <div class="row g-4">

        <div class="col-lg-4 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-blue">
                    <i class="bi bi-people"></i>
                </div>

                <div>
                    <h3><?= (int)$total_users ?></h3>
                    <p>Total Users</p>
                </div>

            </div>

        </div>


        <div class="col-lg-4 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-purple">
                    <i class="bi bi-shield-lock"></i>
                </div>

                <div>
                    <h3><?= (int)$total_admins ?></h3>
                    <p>Administrators</p>
                </div>

            </div>

        </div>


        <div class="col-lg-4 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-orange">
                    <i class="bi bi-person"></i>
                </div>

                <div>
                    <h3><?= (int)$total_students ?></h3>
                    <p>Students</p>
                </div>

            </div>

        </div>

    </div>


    <!-- Users Table -->

    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

            <div>

                <h4 class="section-title mb-1">

                    <i class="bi bi-list-ul me-2"></i>
                    Registered Users

                </h4>

                <small class="text-muted">
                    Manage all registered users in the system.
                </small>

            </div>


            <!-- Search Form -->

            <form method="GET"
                  action="index.php"
                  class="search-form">

                <div class="d-flex gap-2 flex-wrap">

                    <div class="search-box">

                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            name="search"
                            placeholder="Search by name or email..."
                            value="<?= clean($search) ?>"
                        >

                    </div>

                    <div class="search-actions">

                        <button type="submit" class="btn btn-search">

                            <i class="bi bi-search me-1"></i>
                            Search

                        </button>

                        <a href="index.php" class="btn-reset">

                            <i class="bi bi-arrow-counterclockwise me-1"></i>
                            Reset

                        </a>

                    </div>

                </div>

            </form>

        </div>


        <!-- Users Table -->

        <div class="table-responsive">

            <table class="table">

                <thead>

                    <tr>

                        <th>User ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Date Registered</th>
                        <th>Actions</th>

                    </tr>

                </thead>


                <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($user = $result->fetch_assoc()): ?>

                        <?php

                        $role_class = 'role-other';

                        if (strtolower($user['role']) === 'admin') {
                            $role_class = 'role-admin';
                        } elseif (strtolower($user['role']) === 'student') {
                            $role_class = 'role-student';
                        }

                        ?>

                        <tr>

                            <td>
                                #<?= (int)$user['user_id'] ?>
                            </td>


                            <td>

                                <strong>
                                    <?= clean($user['full_name']) ?>
                                </strong>

                            </td>


                            <td>
                                <?= clean($user['email']) ?>
                            </td>


                            <td>
                                <?= clean($user['phone']) ?>
                            </td>


                            <td>

                                <span class="role-badge <?= $role_class ?>">

                                    <?= clean(ucfirst($user['role'])) ?>

                                </span>

                            </td>


                            <td>
                                <?= clean($user['date_registered']) ?>
                            </td>


                            <!-- Actions -->

                            <td>

                                <div class="action-buttons">

                                    <!-- View -->

                                    <a
                                        href="view.php?id=<?= (int)$user['user_id'] ?>"
                                        class="btn btn-view"
                                        title="View"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </a>


                                    <!-- Edit -->

                                    <a
                                        href="edit.php?id=<?= (int)$user['user_id'] ?>"
                                        class="btn btn-edit"
                                        title="Edit"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                    </a>


                                    <!-- Delete -->

                                    <a
                                        href="delete.php?id=<?= (int)$user['user_id'] ?>"
                                        class="btn btn-delete"
                                        title="Delete"
                                        onclick="return confirm('Are you sure you want to delete this user?');"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7">

                            <div class="empty-state">

                                <i class="bi bi-people"></i>

                                <h5>No Users Found</h5>

                                <p>
                                    No registered users match your search.
                                </p>

                                <?php if (!empty($search)): ?>

                                    <a href="index.php" class="btn btn-primary">

                                        <i class="bi bi-arrow-counterclockwise me-2"></i>
                                        View All Users

                                    </a>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- Footer -->

<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>