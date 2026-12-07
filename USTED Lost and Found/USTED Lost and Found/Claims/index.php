<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

// Fetch claims
if ($role === 'admin') {

    $sql = "
        SELECT
            c.*,
            f.item_name,
            u.full_name
        FROM claims c
        LEFT JOIN found f ON c.found_id = f.found_id
        LEFT JOIN users u ON c.user_id = u.user_id
        ORDER BY c.claim_date DESC
    ";

    $result = $conn->query($sql);

} else {

    $stmt = $conn->prepare("
        SELECT
            c.*,
            f.item_name,
            u.full_name
        FROM claims c
        LEFT JOIN found f ON c.found_id = f.found_id
        LEFT JOIN users u ON c.user_id = u.user_id
        WHERE c.user_id = ?
        ORDER BY c.claim_date DESC
    ");

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();
}

// Calculate statistics
$stats_query = "
    SELECT
        COUNT(*) AS total,
        SUM(status = 'pending') AS pending,
        SUM(status = 'approved') AS approved,
        SUM(status = 'rejected') AS rejected
    FROM claims
";

if ($role === 'admin') {

    $stats_result = $conn->query($stats_query);

} else {

    $stats_stmt = $conn->prepare("
        SELECT
            COUNT(*) AS total,
            SUM(status = 'pending') AS pending,
            SUM(status = 'approved') AS approved,
            SUM(status = 'rejected') AS rejected
        FROM claims
        WHERE user_id = ?
    ");

    $stats_stmt->bind_param("i", $user_id);
    $stats_stmt->execute();

    $stats_result = $stats_stmt->get_result();
}

$stats = $stats_result->fetch_assoc();

$total = $stats['total'] ?? 0;
$pending = $stats['pending'] ?? 0;
$approved = $stats['approved'] ?? 0;
$rejected = $stats['rejected'] ?? 0;

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Claims Management | USTED</title>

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
            width: 100%;
            margin: auto;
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

        .btn-report {
            background: white;
            color: #123b64;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-report:hover {
            background: #e7f0f8;
            color: #123b64;
            transform: translateY(-2px);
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
            flex-shrink: 0;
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

        .icon-green {
            background: #e1f5e9;
            color: #269653;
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

        /* Table Section */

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

        .search-box {
            position: relative;
            width: 280px;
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

        /* Status Badges */

        .status-badge {
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            text-transform: capitalize;
        }

        .status-pending {
            background: #fff0d9;
            color: #b76b00;
        }

        .status-approved {
            background: #def4e6;
            color: #218447;
        }

        .status-rejected {
            background: #fce3e3;
            color: #b83232;
        }

        /* Action Buttons */

        .action-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            align-items: center;
            min-width: 160px;
        }

        .action-buttons form {
            margin: 0;
            padding: 0;
        }

        .action-buttons .btn {
            font-size: 12px;
            padding: 6px 9px;
            border-radius: 6px;
            min-width: 32px;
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

        .btn-approve {
            background: #def4e6;
            color: #218447;
            border: none;
        }

        .btn-approve:hover {
            background: #269653;
            color: white;
        }

        .btn-reject {
            background: #fce3e3;
            color: #b83232;
            border: none;
        }

        .btn-reject:hover {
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

            .search-box {
                width: 100%;
            }

            .content-card {
                padding: 15px;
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
                    <i class="bi bi-clipboard-check me-2"></i>
                    Claims Management
                </h2>

                <p>
                    Manage, monitor and review claims submitted for found items.
                </p>

            </div>

            <a href="add.php" class="btn-report">
                <i class="bi bi-plus-circle me-2"></i>
                Submit a Claim
            </a>

        </div>

    </div>


    <!-- Success Message -->

    <?php if (isset($_SESSION['success'])): ?>

        <div class="alert alert-success alert-dismissible fade show">

            <i class="bi bi-check-circle-fill me-2"></i>

            <?= e($_SESSION['success']) ?>

            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

        <?php unset($_SESSION['success']); ?>

    <?php endif; ?>


    <!-- Error Message -->

    <?php if (isset($_SESSION['error'])): ?>

        <div class="alert alert-danger alert-dismissible fade show">

            <i class="bi bi-exclamation-triangle-fill me-2"></i>

            <?= e($_SESSION['error']) ?>

            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

        <?php unset($_SESSION['error']); ?>

    <?php endif; ?>


    <!-- Statistics Cards -->

    <div class="row g-4">

        <div class="col-lg-3 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-blue">
                    <i class="bi bi-collection"></i>
                </div>

                <div>
                    <h3><?= (int)$total ?></h3>
                    <p>Total Claims</p>
                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-orange">
                    <i class="bi bi-hourglass-split"></i>
                </div>

                <div>
                    <h3><?= (int)$pending ?></h3>
                    <p>Pending Claims</p>
                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-purple">
                    <i class="bi bi-check-circle"></i>
                </div>

                <div>
                    <h3><?= (int)$approved ?></h3>
                    <p>Approved Claims</p>
                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-green">
                    <i class="bi bi-x-circle"></i>
                </div>

                <div>
                    <h3><?= (int)$rejected ?></h3>
                    <p>Rejected Claims</p>
                </div>

            </div>

        </div>

    </div>


    <!-- Claims Table -->

    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

            <div>

                <h4 class="section-title mb-1">
                    <i class="bi bi-list-ul me-2"></i>
                    Submitted Claims
                </h4>

                <small class="text-muted">
                    Manage and review all submitted claims.
                </small>

            </div>

            <div class="search-box">

                <i class="bi bi-search"></i>

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Search claims..."
                    onkeyup="searchClaims()"
                >

            </div>

        </div>


        <div class="table-responsive">

            <table class="table" id="claimsTable">

                <thead>

                    <tr>
                        <th>Claim ID</th>
                        <th>Found Item</th>
                        <th>Claimed By</th>
                        <th>Description</th>
                        <th>Claim Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($row = $result->fetch_assoc()): ?>

                        <?php

                        $status = strtolower($row['status'] ?? '');

                        $is_pending = ($status === 'pending');

                        $is_owner = (
                            (int)$row['user_id'] === (int)$user_id
                        );

                        $can_manage = (
                            $role === 'admin' ||
                            ($is_owner && $is_pending)
                        );

                        $badge_class = 'status-rejected';

                        if ($status === 'pending') {
                            $badge_class = 'status-pending';
                        } elseif ($status === 'approved') {
                            $badge_class = 'status-approved';
                        }

                        ?>

                        <tr>

                            <td>
                                <strong>
                                    #<?= (int)$row['claim_id'] ?>
                                </strong>
                            </td>


                            <td>
                                <strong>
                                    <?= e($row['item_name'] ?? 'Unknown Item') ?>
                                </strong>
                            </td>


                            <td>
                                <?= e($row['full_name'] ?? 'Unknown User') ?>
                            </td>


                            <td>
                                <?= e(
                                    strlen($row['claim_description']) > 45
                                    ? substr($row['claim_description'], 0, 45) . '...'
                                    : $row['claim_description']
                                ) ?>
                            </td>


                            <td>
                                <?= e(date(
                                    "d M Y",
                                    strtotime($row['claim_date'])
                                )) ?>
                            </td>


                            <td>

                                <span class="status-badge <?= $badge_class ?>">
                                    <?= e($status) ?>
                                </span>

                            </td>


                            <!-- ACTION BUTTONS -->

                            <td>

                                <div class="action-buttons">

                                    <!-- View -->

                                    <a
                                        href="view.php?id=<?= (int)$row['claim_id'] ?>"
                                        class="btn btn-view"
                                        title="View Claim"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </a>


                                    <?php if ($can_manage): ?>

                                        <!-- Edit -->

                                        <a
                                            href="edit.php?id=<?= (int)$row['claim_id'] ?>"
                                            class="btn btn-edit"
                                            title="Edit Claim"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                        </a>


                                        <!-- Delete -->

                                        <a
                                            href="delete.php?id=<?= (int)$row['claim_id'] ?>"
                                            class="btn btn-delete"
                                            title="Delete Claim"
                                            onclick="return confirm('Are you sure you want to delete this claim?');"
                                        >
                                            <i class="bi bi-trash"></i>
                                        </a>

                                    <?php endif; ?>


                                    <?php if ($role === 'admin' && $is_pending): ?>

                                        <!-- Approve -->

                                        <form
                                            method="POST"
                                            action="update_status.php"
                                            onsubmit="return confirm('Are you sure you want to approve this claim?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="claim_id"
                                                value="<?= (int)$row['claim_id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="status"
                                                value="approved"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-approve"
                                                title="Approve Claim"
                                            >
                                                <i class="bi bi-check-circle"></i>
                                            </button>

                                        </form>


                                        <!-- Reject -->

                                        <form
                                            method="POST"
                                            action="update_status.php"
                                            onsubmit="return confirm('Are you sure you want to reject this claim?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="claim_id"
                                                value="<?= (int)$row['claim_id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="status"
                                                value="rejected"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-reject"
                                                title="Reject Claim"
                                            >
                                                <i class="bi bi-x-circle"></i>
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7">

                            <div class="empty-state">

                                <i class="bi bi-inbox"></i>

                                <h5>No Claims Found</h5>

                                <p>
                                    There are currently no submitted claims.
                                </p>

                                <a href="add.php" class="btn btn-primary">
                                    <i class="bi bi-plus-circle me-2"></i>
                                    Submit First Claim
                                </a>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- Search Function -->

<script>

function searchClaims() {

    let input = document.getElementById("searchInput");
    let filter = input.value.toLowerCase();

    let table = document.getElementById("claimsTable");
    let rows = table.getElementsByTagName("tr");

    for (let i = 1; i < rows.length; i++) {

        let rowText = rows[i].textContent.toLowerCase();

        rows[i].style.display =
            rowText.includes(filter) ? "" : "none";

    }

}

</script>


<!-- Footer -->

<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>