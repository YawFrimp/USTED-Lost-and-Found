```php
<?php

require_once "../config/session.php";
require_once "../config/database.php";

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
        LEFT JOIN categories c ON f.category_id = c.category_id
        LEFT JOIN users u ON f.user_id = u.user_id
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

function clean($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Found Items Management | USTED</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #f4f7fb;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #263445;
        }

        .page-container {
            padding: 30px;
            max-width: 1500px;
            margin: auto;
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

        /* Statistics Cards */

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

        .item-image {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e1e7ee;
        }

        .no-image {
            width: 55px;
            height: 55px;
            border-radius: 8px;
            background: #edf2f7;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8291a2;
            font-size: 22px;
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

        .status-available {
            background: #fff0d9;
            color: #b76b00;
        }

        .status-claimed {
            background: #e4efff;
            color: #2361a3;
        }

        .status-returned {
            background: #def4e6;
            color: #218447;
        }

        .status-other {
            background: #fce3e3;
            color: #b83232;
        }

        /* Action Buttons */

        .action-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .action-buttons .btn {
            font-size: 12px;
            padding: 6px 9px;
            border-radius: 6px;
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

    <!-- PAGE HEADER -->

    <div class="page-header">

        <div class="header-content">

            <div>
                <h2>
                    <i class="bi bi-box-seam me-2"></i>
                    Found Items Management
                </h2>

                <p>
                    Manage, monitor and update reported found items.
                </p>
            </div>

            <a href="add.php" class="btn-report">
                <i class="bi bi-plus-circle me-2"></i>
                Report Found Item
            </a>

        </div>

    </div>


    <!-- SUCCESS MESSAGE -->

    <?php if (isset($_SESSION['success'])): ?>

        <div class="alert alert-success alert-dismissible fade show">

            <?= clean($_SESSION['success']) ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>

        </div>

        <?php unset($_SESSION['success']); ?>

    <?php endif; ?>


    <!-- STATISTICS -->

    <div class="row g-4">

        <div class="col-lg-3 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-blue">
                    <i class="bi bi-collection"></i>
                </div>

                <div>
                    <h3><?= $total_items ?></h3>
                    <p>Total Found Items</p>
                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-orange">
                    <i class="bi bi-folder2-open"></i>
                </div>

                <div>
                    <h3><?= $total_available ?></h3>
                    <p>Available Items</p>
                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-purple">
                    <i class="bi bi-hand-index-thumb"></i>
                </div>

                <div>
                    <h3><?= $total_claimed ?></h3>
                    <p>Claimed Items</p>
                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6">

            <div class="stat-card">

                <div class="stat-icon icon-green">
                    <i class="bi bi-check-circle"></i>
                </div>

                <div>
                    <h3><?= $total_returned ?></h3>
                    <p>Returned Items</p>
                </div>

            </div>

        </div>

    </div>


    <!-- FOUND ITEMS TABLE -->

    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

            <div>
                <h4 class="section-title mb-1">
                    <i class="bi bi-list-ul me-2"></i>
                    Reported Found Items
                </h4>

                <small class="text-muted">
                    View and manage reported found items.
                </small>
            </div>

            <div class="search-box">

                <i class="bi bi-search"></i>

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Search found items..."
                    onkeyup="searchTable()"
                >

            </div>

        </div>


        <div class="table-responsive">

            <table class="table" id="foundItemsTable">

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

                <tbody>

                <?php if ($foundItems && $foundItems->num_rows > 0): ?>

                    <?php while ($row = $foundItems->fetch_assoc()): ?>

                        <?php

                        $status = strtolower($row['status'] ?? '');

                        $badge_class = 'status-other';

                        if ($status === 'available') {
                            $badge_class = 'status-available';
                        } elseif ($status === 'claimed') {
                            $badge_class = 'status-claimed';
                        } elseif ($status === 'returned') {
                            $badge_class = 'status-returned';
                        }

                        ?>

                        <tr>

                            <td>
                                #<?= (int)$row['found_id'] ?>
                            </td>


                            <td>

                                <?php if (!empty($row['image'])): ?>

                                    <img
                                        src="../uploads/found_items/<?= rawurlencode(basename($row['image'])) ?>"
                                        class="item-image"
                                        alt="Found item"
                                    >

                                <?php else: ?>

                                    <div class="no-image">
                                        <i class="bi bi-image"></i>
                                    </div>

                                <?php endif; ?>

                            </td>


                            <td>
                                <strong><?= clean($row['item_name']) ?></strong>
                            </td>


                            <td>
                                <?= clean($row['category_name'] ?? 'N/A') ?>
                            </td>


                            <td>
                                <?= clean($row['full_name'] ?? 'Unknown') ?>
                            </td>


                            <td>
                                <?= clean($row['location']) ?>
                            </td>


                            <td>
                                <?= clean($row['date_found']) ?>
                            </td>


                            <td>

                                <span class="status-badge <?= $badge_class ?>">
                                    <?= clean($status) ?>
                                </span>

                            </td>


                            <td>

                                <div class="action-buttons">

                                    <a
                                        href="view.php?id=<?= (int)$row['found_id'] ?>"
                                        class="btn btn-view"
                                        title="View Item"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </a>


                                    <?php if ($role === 'admin' || (int)$row['user_id'] === (int)$user_id): ?>

                                        <a
                                            href="edit.php?id=<?= (int)$row['found_id'] ?>"
                                            class="btn btn-edit"
                                            title="Edit Item"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <a
                                            href="delete.php?id=<?= (int)$row['found_id'] ?>"
                                            class="btn btn-delete"
                                            title="Delete Item"
                                            onclick="return confirm('Are you sure you want to delete this found item?');"
                                        >
                                            <i class="bi bi-trash"></i>
                                        </a>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9">

                            <div class="empty-state">

                                <i class="bi bi-inbox"></i>

                                <h5>No Found Items Available</h5>

                                <p>
                                    There are currently no found item reports.
                                </p>

                                <a href="add.php" class="btn btn-primary">
                                    <i class="bi bi-plus-circle me-2"></i>
                                    Report First Item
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


<!-- SEARCH FUNCTION -->

<script>

function searchTable() {

    let input = document.getElementById("searchInput");
    let filter = input.value.toLowerCase();

    let table = document.getElementById("foundItemsTable");
    let rows = table.getElementsByTagName("tr");

    for (let i = 1; i < rows.length; i++) {

        let rowText = rows[i].textContent.toLowerCase();

        rows[i].style.display =
            rowText.includes(filter) ? "" : "none";

    }

}

</script>


<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
```