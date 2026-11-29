<?php
require_once "../config/session.php";
require_once "../config/database.php";
require_once "../includes/back_to_dashboard.php";

// Check whether the user is logged in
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

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Claims Management | USTED Lost and Found</title>

    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">

    <style>

        body {
            background: #f3f6fb;
            font-family: Arial, sans-serif;
        }

        .container-fluid {
            padding: 30px;
        }

        .page-header {
            background: #173b68;
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .page-header h2 {
            font-weight: 700;
        }

        .page-header p {
            margin-bottom: 0;
            color: #dce8f5;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            height: 100%;
        }

        .stat-card h6 {
            color: #68778a;
            font-weight: 600;
        }

        .stat-card h3 {
            font-weight: 700;
            margin-bottom: 0;
            color: #173b68;
        }

        .table-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            margin-top: 25px;
        }

        .table th {
            background: #edf2f8;
            color: #173b68;
            white-space: nowrap;
        }

        .delete-link {
            color: #dc3545;
        }

        .table td {
            vertical-align: middle;
        }

        .badge {
            padding: 8px 12px;
            border-radius: 20px;
            text-transform: capitalize;
        }

        .search-box {
            max-width: 350px;
        }

        .action-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: nowrap;
            white-space: nowrap;
        }

        .action-buttons form {
            margin: 0;
        }

        @media (max-width: 768px) {
            .container-fluid {
                padding: 15px;
            }

            .page-header {
                padding: 22px;
            }

            .table-card {
                padding: 15px;
            }
        }

    </style>

</head>

<body>

<div class="container-fluid">

    <!-- Page Header -->
    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">

        <div>
            <h2>
                <i class="bi bi-clipboard-check"></i>
                Claims Management
            </h2>

            <p>
                Manage, monitor and review claims submitted for found items.
            </p>
        </div>

        <!-- Submit a Claim: available to every logged-in user -->
        <a href="add.php" class="btn btn-light fw-bold">
            <i class="bi bi-plus-circle"></i>
            Submit a Claim
        </a>

    </div>

    <!-- Success and Error Messages -->
    <?php if (isset($_SESSION['success'])): ?>

        <div class="alert alert-success alert-dismissible fade show">
            <?php
                echo e($_SESSION['success']);
                unset($_SESSION['success']);
            ?>
            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>

    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>

        <div class="alert alert-danger alert-dismissible fade show">
            <?php
                echo e($_SESSION['error']);
                unset($_SESSION['error']);
            ?>
            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>

    <?php endif; ?>

    <!-- Statistics -->
    <div class="row g-3">

        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <h6>Total Claims</h6>
                <h3><?php echo $total; ?></h3>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <h6>Pending Claims</h6>
                <h3><?php echo $pending; ?></h3>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <h6>Approved Claims</h6>
                <h3><?php echo $approved; ?></h3>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <h6>Rejected Claims</h6>
                <h3><?php echo $rejected; ?></h3>
            </div>
        </div>

    </div>

    <!-- Claims Table -->
    <div class="table-card">

        <div class="d-flex justify-content-between align-items-center
                    flex-wrap gap-3 mb-4">

            <h5 class="mb-0">
                <i class="bi bi-list-ul"></i>
                Submitted Claims
            </h5>

            <div class="d-flex gap-2 flex-wrap align-items-center">

                <input
                    type="text"
                    id="searchInput"
                    class="form-control search-box"
                    placeholder="Search claims..."
                    onkeyup="searchClaims()"
                >

                <button type="button"
                        class="btn btn-outline-secondary"
                        onclick="clearSearch()"
                        title="Clear search">
                    <i class="bi bi-x-circle"></i>
                    Clear
                </button>

            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-hover" id="claimsTable">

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
                            $is_pending = ($row['status'] === 'pending');
                            $is_owner   = ((int) $row['user_id'] === (int) $user_id);

                            // Admin can manage any claim.
                            // Owners can only edit/delete their own pending claims.
                            $can_manage = ($role === 'admin') || ($is_owner && $is_pending);
                            ?>

                            <tr>

                                <td>
                                    #<?php echo e($row['claim_id']); ?>
                                </td>

                                <td>
                                    <?php echo e($row['item_name'] ?? 'Unknown Item'); ?>
                                </td>

                                <td>
                                    <?php echo e($row['full_name'] ?? 'Unknown User'); ?>
                                </td>

                                <td>
                                    <?php
                                    $description = $row['claim_description'];

                                    echo e(
                                        strlen($description) > 45
                                        ? substr($description, 0, 45) . '...'
                                        : $description
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo date(
                                        "d M Y",
                                        strtotime($row['claim_date'])
                                    );
                                    ?>
                                </td>

                                <td>

                                    <?php if ($row['status'] === 'pending'): ?>

                                        <span class="badge bg-warning text-dark">
                                            Pending
                                        </span>

                                    <?php elseif ($row['status'] === 'approved'): ?>

                                        <span class="badge bg-success">
                                            Approved
                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-danger">
                                            Rejected
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <div class="action-buttons">

                                        <!-- View -->
                                        <a
                                            href="view.php?id=<?php echo (int) $row['claim_id']; ?>"
                                            class="btn btn-sm btn-info text-white"
                                            title="View Claim"
                                        >
                                            <i class="bi bi-eye"></i>
                                            View
                                        </a>

                                        <?php if ($role === 'admin' && $is_pending): ?>

                                            <!-- Approve (admin, pending only) -->
                                            <form method="POST" action="update_status.php"
                                                  onsubmit="return confirm('Are you sure you want to approve this claim?');">

                                                <input type="hidden" name="claim_id"
                                                       value="<?php echo e($row['claim_id']); ?>">
                                                <input type="hidden" name="status" value="approved">

                                                <button type="submit"
                                                        class="btn btn-sm btn-success"
                                                        title="Approve Claim">
                                                    <i class="bi bi-check-circle"></i>
                                                    Approve
                                                </button>

                                            </form>

                                            <!-- Reject (admin, pending only) -->
                                            <form method="POST" action="update_status.php"
                                                  onsubmit="return confirm('Are you sure you want to reject this claim?');">

                                                <input type="hidden" name="claim_id"
                                                       value="<?php echo e($row['claim_id']); ?>">
                                                <input type="hidden" name="status" value="rejected">

                                                <button type="submit"
                                                        class="btn btn-sm btn-secondary"
                                                        title="Reject Claim">
                                                    <i class="bi bi-x-circle"></i>
                                                    Reject
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                        <?php if ($can_manage): ?>

                                            <!-- Edit -->
                                            <a
                                                href="edit.php?id=<?php echo (int) $row['claim_id']; ?>"
                                                class="btn btn-sm btn-warning"
                                                title="Edit Claim"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                                Edit
                                            </a>

                                            <!-- Delete -->
                                            <a
                                                href="delete.php?id=<?php echo (int) $row['claim_id']; ?>"
                                                class="btn btn-sm btn-danger delete-link"
                                                title="Delete Claim"
                                                onclick="return confirm('Are you sure you want to delete this claim?');"
                                            >
                                                <i class="bi bi-trash"></i>
                                                Delete
                                            </a>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">

                                <p class="mb-3">No claims have been submitted yet.</p>

                                <a href="add.php" class="btn btn-primary">
                                    <i class="bi bi-plus-circle"></i>
                                    Submit a Claim
                                </a>

                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>

<script>

function searchClaims() {

    let input = document.getElementById("searchInput");
    let filter = input.value.toLowerCase();

    let table = document.getElementById("claimsTable");
    let rows = table.getElementsByTagName("tr");

    for (let i = 1; i < rows.length; i++) {

        let text = rows[i].textContent.toLowerCase();

        rows[i].style.display =
            text.includes(filter) ? "" : "none";

    }
}

function clearSearch() {

    document.getElementById("searchInput").value = "";
    searchClaims();

}

</script>
<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>
</body>
</html>