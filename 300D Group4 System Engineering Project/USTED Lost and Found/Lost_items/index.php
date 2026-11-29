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

// Fetch lost items
$sql = "SELECT
            l.*,
            c.category_name,
            u.full_name
        FROM lost_items l
        LEFT JOIN categories c
            ON l.category_id = c.category_id
        LEFT JOIN users u
            ON l.user_id = u.user_id
        ORDER BY l.date_reported DESC";

$lostItems = $conn->query($sql);

// Statistics
$total_items = $conn->query(
    "SELECT COUNT(*) AS total FROM lost_items"
)->fetch_assoc()['total'];

$total_open = $conn->query(
    "SELECT COUNT(*) AS total FROM lost_items WHERE status='open'"
)->fetch_assoc()['total'];

$total_matched = $conn->query(
    "SELECT COUNT(*) AS total FROM lost_items WHERE status='matched'"
)->fetch_assoc()['total'];

$total_recovered = $conn->query(
    "SELECT COUNT(*) AS total FROM lost_items WHERE status='recovered'"
)->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Lost Items Management</title>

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
}

.page-header p {
    color: #dce8f5;
    margin-bottom: 0;
}

.report-btn {
    background: white;
    color: #174b7a;
    font-weight: 600;
    border-radius: 8px;
    padding: 11px 18px;
}

/* HEADER LAYOUT FIX: text and button sit side by side and never overlap */

.page-header .header-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}

.page-header .header-text {
    flex: 1 1 320px;
    min-width: 0;
}

.page-header .header-action {
    flex: 0 0 auto;
}

.page-header .report-btn {
    position: static !important;
    float: none !important;
    margin: 0 !important;
    white-space: nowrap;
    display: inline-block;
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

</style>
</head>

<body>

<div class="container-fluid px-4 py-4">

    <!-- PAGE HEADER -->

    <div class="page-header">

        <div class="header-content">

            <div class="header-text">

                <h2>
                    <i class="bi bi-search me-2"></i>
                    Lost Items Management
                </h2>

                <p>
                    Manage, monitor and update reported lost items.
                </p>

            </div>

            <div class="header-action">

                <a href="add.php" class="btn report-btn">
                    <i class="bi bi-plus-circle me-2"></i>
                    Report Lost Item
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

        <div class="col-xl-3 col-md-6">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between">

                    <div>
                        <div class="stat-label">TOTAL LOST ITEMS</div>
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


        <div class="col-xl-3 col-md-6">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between">

                    <div>
                        <div class="stat-label">OPEN REPORTS</div>
                        <div class="stat-number">
                            <?php echo $total_open; ?>
                        </div>
                    </div>

                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-folder2-open"></i>
                    </div>

                </div>
            </div>
        </div>


        <div class="col-xl-3 col-md-6">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between">

                    <div>
                        <div class="stat-label">MATCHED ITEMS</div>
                        <div class="stat-number">
                            <?php echo $total_matched; ?>
                        </div>
                    </div>

                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-link-45deg"></i>
                    </div>

                </div>
            </div>
        </div>


        <div class="col-xl-3 col-md-6">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between">

                    <div>
                        <div class="stat-label">RECOVERED ITEMS</div>
                        <div class="stat-number">
                            <?php echo $total_recovered; ?>
                        </div>
                    </div>

                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-check-circle"></i>
                    </div>

                </div>
            </div>
        </div>

    </div>


    <!-- LOST ITEMS TABLE -->

    <div class="card table-card">

        <div class="table-card-header">

            <div class="row align-items-center">

                <div class="col-md-6">

                    <h5 class="fw-bold mb-1">
                        <i class="bi bi-list-ul me-2 text-primary"></i>
                        Reported Lost Items
                    </h5>

                    <small class="text-muted">
                        View and manage reported items.
                    </small>

                </div>

                <div class="col-md-6 mt-3 mt-md-0">

                    <input
                        type="text"
                        id="searchInput"
                        class="form-control"
                        placeholder="Search lost items..."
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
                            <th>Date Lost</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody id="itemsTable">

                    <?php if ($lostItems && $lostItems->num_rows > 0): ?>

                        <?php while ($row = $lostItems->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    #<?php echo $row['lost_id']; ?>
                                </td>

                                <td>

                                    <?php if (!empty($row['image'])): ?>

                                        <img
                                            src="../uploads/lost_items/<?php echo htmlspecialchars($row['image']); ?>"
                                            class="item-image"
                                            alt="Lost item"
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
                                    <?php echo htmlspecialchars($row['date_lost']); ?>
                                </td>

                                <td>

                                    <?php
                                    $status = strtolower($row['status']);

                                    $badge = 'secondary';

                                    if ($status == 'open') {
                                        $badge = 'warning';
                                    } elseif ($status == 'matched') {
                                        $badge = 'info';
                                    } elseif ($status == 'recovered') {
                                        $badge = 'success';
                                    } elseif ($status == 'closed') {
                                        $badge = 'danger';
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

                                        <a href="view.php?id=<?php echo $row['lost_id']; ?>"
                                           class="btn btn-info btn-sm action-btn text-white"
                                           title="View Item">

                                            <i class="bi bi-eye"></i>
                                            View

                                        </a>


                                        <!-- EDIT BUTTON - ALWAYS VISIBLE -->

                                        <a href="edit.php?id=<?php echo $row['lost_id']; ?>"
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

                                            <a href="delete.php?id=<?php echo $row['lost_id']; ?>"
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
                                    No lost items found.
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