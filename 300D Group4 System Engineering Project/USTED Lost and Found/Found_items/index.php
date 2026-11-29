<?php
require_once "../config/session.php";
require_once "../config/database.php";
require_once "../includes/back_to_dashboard.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Fetch found items
$sql = "SELECT
            f.*,
            c.category_name,
            u.full_name
        FROM found f
        LEFT JOIN categories c
            ON f.category_id = c.category_id
        LEFT JOIN users u
            ON f.user_id = u.user_id
        ORDER BY f.date_reported DESC";

$foundItems = $conn->query($sql);

// Statistics
$total_items = $conn->query(
    "SELECT COUNT(*) AS total FROM found"
)->fetch_assoc()['total'];

$total_available = $conn->query(
    "SELECT COUNT(*) AS total FROM found WHERE status='available'"
)->fetch_assoc()['total'];

$total_claimed = $conn->query(
    "SELECT COUNT(*) AS total FROM found WHERE status='claimed'"
)->fetch_assoc()['total'];

$total_returned = $conn->query(
    "SELECT COUNT(*) AS total FROM found WHERE status='returned'"
)->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Found Items Management</title>

<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/bootstrap-icons.css">
<link rel="stylesheet" href="../assets/css/style.css">

<style>

body {
    background: #f4f7fb;
    font-family: Arial, sans-serif;
}

.page-header {
    background: linear-gradient(135deg, #142d4e, #2364a0);
    color: white;
    padding: 30px;
    border-radius: 12px;
    margin-bottom: 30px;
}

.page-header h2 {
    font-weight: 700;
    margin-bottom: 10px;
}

.page-header p {
    color: #dce8f5;
    margin-bottom: 0;
}

.header-content {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: center;
    gap: 20px;
}

.report-btn {
    background: white;
    color: #174b7a;
    font-weight: 600;
    border-radius: 8px;
    padding: 11px 18px;
    white-space: nowrap;
}

.report-btn:hover {
    background: #e8f1fa;
    color: #142d4e;
}

.stat-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.stat-card .card-body {
    padding: 22px;
}

.stat-number {
    font-size: 28px;
    font-weight: 700;
}

.stat-label {
    color: #788696;
    font-size: 13px;
    font-weight: 600;
}

.stat-icon {
    width: 52px;
    height: 52px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.table-card {
    border: none;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 3px 15px rgba(0,0,0,0.05);
}

.table-card-header {
    background: white;
    padding: 22px;
    border-bottom: 1px solid #edf0f4;
}

.table thead th {
    background: #eef3f8;
    color: #34495e;
    font-size: 13px;
    text-transform: uppercase;
    padding: 15px;
    white-space: nowrap;
}

.delete-link {
            color: #dc3545;
}

.table tbody td {
    padding: 14px;
    vertical-align: middle;
}

.item-image {
    width: 55px;
    height: 55px;
    object-fit: cover;
    border-radius: 9px;
}

.badge {
    padding: 8px 11px;
    border-radius: 20px;
}

.action-buttons {
    display: flex;
    gap: 7px;
    white-space: nowrap;
}

.action-btn {
    min-width: 38px;
    padding: 7px 10px;
    border-radius: 6px;
}

@media (max-width: 768px) {

    .header-content {
        grid-template-columns: 1fr;
    }

    .header-action {
        justify-self: start;
    }

}

</style>

</head>

<body>

<div class="container-fluid px-4 py-4">

    <!-- PAGE HEADER -->

    <div class="page-header">

        <div class="header-content">

            <div class="header-text">

                <h2>
                    <i class="bi bi-box-seam me-2"></i>
                    Found Items Management
                </h2>

                <p>
                    Manage, monitor and update reported found items.
                </p>

            </div>

            <div class="header-action">

                <a href="add.php" class="btn report-btn">
                    <i class="bi bi-plus-circle me-2"></i>
                    Report Found Item
                </a>

            </div>

        </div>

    </div>


    <!-- SUCCESS MESSAGE -->

    <?php if (isset($_SESSION['success'])): ?>

        <div class="alert alert-success alert-dismissible fade show">

            <?php
                echo htmlspecialchars($_SESSION['success']);
                unset($_SESSION['success']);
            ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>

        </div>

    <?php endif; ?>


    <!-- STATISTICS -->

    <div class="row g-3 mb-4">

        <!-- TOTAL FOUND ITEMS -->

        <div class="col-xl-3 col-md-6">

            <div class="card stat-card">

                <div class="card-body d-flex justify-content-between">

                    <div>
                        <div class="stat-label">TOTAL FOUND ITEMS</div>

                        <div class="stat-number">
                            <?php echo $total_items; ?>
                        </div>
                    </div>

                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-box-seam"></i>
                    </div>

                </div>

            </div>

        </div>


        <!-- AVAILABLE ITEMS -->

        <div class="col-xl-3 col-md-6">

            <div class="card stat-card">

                <div class="card-body d-flex justify-content-between">

                    <div>
                        <div class="stat-label">AVAILABLE ITEMS</div>

                        <div class="stat-number">
                            <?php echo $total_available; ?>
                        </div>
                    </div>

                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-folder2-open"></i>
                    </div>

                </div>

            </div>

        </div>


        <!-- CLAIMED ITEMS -->

        <div class="col-xl-3 col-md-6">

            <div class="card stat-card">

                <div class="card-body d-flex justify-content-between">

                    <div>
                        <div class="stat-label">CLAIMED ITEMS</div>

                        <div class="stat-number">
                            <?php echo $total_claimed; ?>
                        </div>
                    </div>

                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-hand-index-thumb"></i>
                    </div>

                </div>

            </div>

        </div>


        <!-- RETURNED ITEMS -->

        <div class="col-xl-3 col-md-6">

            <div class="card stat-card">

                <div class="card-body d-flex justify-content-between">

                    <div>
                        <div class="stat-label">RETURNED ITEMS</div>

                        <div class="stat-number">
                            <?php echo $total_returned; ?>
                        </div>
                    </div>

                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-check-circle"></i>
                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- FOUND ITEMS TABLE -->

    <div class="card table-card">

        <div class="table-card-header">

            <div class="row align-items-center">

                <div class="col-md-6">

                    <h5 class="fw-bold mb-1">
                        <i class="bi bi-list-ul me-2 text-primary"></i>
                        Reported Found Items
                    </h5>

                    <small class="text-muted">
                        View and manage reported found items.
                    </small>

                </div>

                <div class="col-md-6 mt-3 mt-md-0">

                    <input
                        type="text"
                        id="searchInput"
                        class="form-control"
                        placeholder="Search found items..."
                        onkeyup="searchTable()"
                    >

                </div>

            </div>

        </div>


        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover mb-0">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Reported By</th>
                            <th>Location</th>
                            <th>Date Found</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody id="itemsTable">

                    <?php if ($foundItems && $foundItems->num_rows > 0): ?>

                        <?php while ($row = $foundItems->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    #<?php echo $row['found_id']; ?>
                                </td>

                                <td>

                                    <?php if (!empty($row['image'])): ?>

                                        <img
                                            src="../uploads/found_items/<?php echo htmlspecialchars($row['image']); ?>"
                                            class="item-image"
                                            alt="Found item"
                                        >

                                    <?php else: ?>

                                        <i class="bi bi-image fs-3 text-muted"></i>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['item_name']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['category_name'] ?? 'N/A'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['full_name'] ?? 'Unknown'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['location']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['date_found']); ?>
                                </td>

                                <td>

                                    <?php

                                    $status = strtolower($row['status']);

                                    $badge = 'secondary';

                                    if ($status == 'available') {
                                        $badge = 'warning';
                                    } elseif ($status == 'claimed') {
                                        $badge = 'info';
                                    } elseif ($status == 'returned') {
                                        $badge = 'success';
                                    }

                                    ?>

                                    <span class="badge bg-<?php echo $badge; ?>">
                                        <?php echo htmlspecialchars($status); ?>
                                    </span>

                                </td>


                                <!-- ACTIONS COLUMN -->

                                <td>

                                    <div class="action-buttons">

                                        <!-- VIEW BUTTON -->

                                        <a href="view.php?id=<?php echo $row['found_id']; ?>"
                                           class="btn btn-info btn-sm action-btn text-white"
                                           title="View Item">

                                            <i class="bi bi-eye"></i>
                                            View

                                        </a>


                                        <!-- EDIT BUTTON -->

                                        <a href="edit.php?id=<?php echo $row['found_id']; ?>"
                                           class="btn btn-warning btn-sm action-btn"
                                           title="Edit Item">

                                            <i class="bi bi-pencil-square"></i>
                                            Edit

                                        </a>


                                        <!-- DELETE BUTTON -->

                                        <?php if (
                                            $role === 'admin' ||
                                            $row['user_id'] == $user_id
                                        ): ?>

                                            <a href="delete.php?id=<?php echo $row['found_id']; ?>"
                                               class="btn btn-danger btn-sm action-btn delete-link"
                                               title="Delete Item"
                                               onclick="return confirm('Are you sure you want to delete this item?');">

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

                            <td colspan="9" class="text-center py-5">

                                <i class="bi bi-inbox display-4 text-muted"></i>

                                <p class="mt-3">
                                    No found items available.
                                </p>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>


<script src="../assets/js/bootstrap.bundle.min.js"></script>

<script>

function searchTable() {

    let input = document.getElementById("searchInput");
    let filter = input.value.toLowerCase();

    let table = document.getElementById("itemsTable");
    let rows = table.getElementsByTagName("tr");

    for (let i = 0; i < rows.length; i++) {

        let text = rows[i].textContent.toLowerCase();

        rows[i].style.display =
            text.includes(filter) ? "" : "none";

    }

}

</script>
<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>
</body>
</html>