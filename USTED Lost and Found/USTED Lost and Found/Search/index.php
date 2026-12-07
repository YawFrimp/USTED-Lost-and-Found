<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$search = trim($_GET['search'] ?? '');

$lost_items = [];
$found_items = [];

if ($search !== '') {

    $keyword = "%" . $search . "%";

    // Search lost items
    $stmt = $conn->prepare("
        SELECT
            l.lost_id,
            l.item_name,
            l.description,
            l.location,
            l.date_lost,
            l.image,
            l.status,
            c.category_name,
            u.full_name
        FROM lost_items l
        LEFT JOIN categories c ON l.category_id = c.category_id
        LEFT JOIN users u ON l.user_id = u.user_id
        WHERE l.item_name LIKE ?
           OR l.description LIKE ?
           OR l.location LIKE ?
           OR c.category_name LIKE ?
        ORDER BY l.date_reported DESC
    ");

    $stmt->bind_param("ssss", $keyword, $keyword, $keyword, $keyword);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $lost_items[] = $row;
    }

    $stmt->close();


    // Search found items
    $stmt = $conn->prepare("
        SELECT
            f.found_id,
            f.item_name,
            f.description,
            f.location,
            f.date_found,
            f.image,
            f.status,
            c.category_name,
            u.full_name
        FROM found f
        LEFT JOIN categories c ON f.category_id = c.category_id
        LEFT JOIN users u ON f.user_id = u.user_id
        WHERE f.item_name LIKE ?
           OR f.description LIKE ?
           OR f.location LIKE ?
           OR c.category_name LIKE ?
        ORDER BY f.date_reported DESC
    ");

    $stmt->bind_param("ssss", $keyword, $keyword, $keyword, $keyword);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $found_items[] = $row;
    }

    $stmt->close();
}

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$total_results = count($lost_items) + count($found_items);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Search Items | USTED Lost and Found</title>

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

        /* Search Form */

        .search-form {
            max-width: 850px;
            margin-top: 25px;
        }

        .search-form .form-control {
            padding: 13px 16px;
            border-radius: 8px 0 0 8px;
            border: none;
        }

        .search-form .form-control:focus {
            box-shadow: 0 0 0 3px rgba(255,255,255,0.2);
        }

        .search-form button {
            padding: 12px 23px;
            border-radius: 0 8px 8px 0;
            font-weight: 600;
            border: none;
        }

        /* Automatic Matches */

        .automatic-match-btn {
            display: inline-block;
            color: white;
            background: transparent;
            border: none;
            padding: 10px 0;
            font-weight: 600;
            text-decoration: none;
        }

        .automatic-match-btn:hover {
            color: #dce8f5;
            text-decoration: underline;
        }

        /* Results Summary */

        .results-summary {
            background: white;
            border-radius: 14px;
            padding: 23px;
            margin-bottom: 30px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .results-summary h5 {
            color: #183b5b;
            font-weight: 700;
        }

        .results-summary p {
            margin: 0;
            color: #68778a;
        }

        /* Section Titles */

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #183b5b;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-count {
            font-size: 12px;
            padding: 7px 11px;
            border-radius: 20px;
        }

        /* Item Cards */

        .item-card {
            background: white;
            border-radius: 13px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            height: 100%;
            transition: 0.3s;
            border: 1px solid #edf0f4;
        }

        .item-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 7px 18px rgba(0,0,0,0.09);
        }

        .item-image {
            width: 100%;
            height: 210px;
            object-fit: cover;
            background: #edf2f7;
        }

        .no-image {
            height: 210px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #edf2f7;
            color: #9aa6b2;
        }

        .no-image i {
            font-size: 48px;
            margin-bottom: 8px;
        }

        .no-image span {
            font-size: 13px;
        }

        .item-body {
            padding: 22px;
        }

        .item-body h5 {
            color: #183b5b;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .item-details {
            color: #68778a;
            font-size: 13px;
            margin-bottom: 11px;
        }

        .item-details i {
            color: #23669d;
            margin-right: 6px;
        }

        /* Status Badges */

        .status-badge {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-open {
            background: #fff0d9;
            color: #b76b00;
        }

        .status-matched {
            background: #e4efff;
            color: #2361a3;
        }

        .status-recovered {
            background: #def4e6;
            color: #218447;
        }

        .status-available {
            background: #def4e6;
            color: #218447;
        }

        .status-claimed {
            background: #eee8ff;
            color: #7652c8;
        }

        .status-returned {
            background: #e4efff;
            color: #2361a3;
        }

        .status-closed {
            background: #fce3e3;
            color: #b83232;
        }

        /* View Buttons */

        .btn-view-lost {
            background: #123b64;
            color: white;
            border: none;
            border-radius: 7px;
            padding: 10px;
            font-weight: 600;
        }

        .btn-view-lost:hover {
            background: #23669d;
            color: white;
        }

        .btn-view-found {
            background: #23669d;
            color: white;
            border: none;
            border-radius: 7px;
            padding: 10px;
            font-weight: 600;
        }

        .btn-view-found:hover {
            background: #123b64;
            color: white;
        }

        /* Empty Results */

        .empty-state {
            background: white;
            padding: 45px 25px;
            border-radius: 14px;
            text-align: center;
            color: #8492a1;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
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

            .page-header h2 {
                font-size: 23px;
            }

            .item-body {
                padding: 18px;
            }

        }

        @media (max-width: 576px) {

            .search-form button {
                padding: 12px 15px;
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
            <i class="bi bi-search me-2"></i>
            Search Lost and Found Items
        </h2>

        <p>
            Search for missing belongings or items that have been found on campus.
        </p>


        <!-- Search Form -->

        <form method="GET" class="search-form">

            <div class="input-group">

                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Enter item name, category or location..."
                    value="<?= e($search) ?>"
                    required
                >

                <button type="submit" class="btn btn-light">

                    <i class="bi bi-search me-1"></i>
                    Search

                </button>

            </div>

        </form>


        <!-- Automatic Matches -->

        <div class="text-end mt-3">

            <a href="matches.php" class="automatic-match-btn">

                <i class="bi bi-arrow-left-right me-1"></i>
                View Automatic Matches

            </a>

        </div>

    </div>


    <?php if ($search !== ''): ?>

        <!-- Search Summary -->

        <div class="results-summary">

            <h5>
                <i class="bi bi-clipboard-data me-2"></i>
                Search Results
            </h5>

            <p>
                Found <strong><?= $total_results ?></strong>
                result(s) for <strong>"<?= e($search) ?>"</strong>.
            </p>

        </div>


        <!-- Lost Items -->

        <h5 class="section-title">

            <i class="bi bi-exclamation-circle"></i>

            Lost Items

            <span class="badge bg-primary section-count">
                <?= count($lost_items) ?>
            </span>

        </h5>


        <?php if (count($lost_items) > 0): ?>

            <div class="row g-4 mb-5">

                <?php foreach ($lost_items as $item): ?>

                    <?php
                    $status = strtolower($item['status'] ?? '');
                    $badge_class = 'status-closed';

                    if ($status === 'open') {
                        $badge_class = 'status-open';
                    } elseif ($status === 'matched') {
                        $badge_class = 'status-matched';
                    } elseif ($status === 'recovered') {
                        $badge_class = 'status-recovered';
                    }
                    ?>

                    <div class="col-md-6 col-lg-4">

                        <div class="item-card">

                            <?php if (!empty($item['image'])): ?>

                                <img
                                    src="../uploads/lost_items/<?= rawurlencode(basename($item['image'])) ?>"
                                    class="item-image"
                                    alt="Lost item"
                                >

                            <?php else: ?>

                                <div class="no-image">
                                    <i class="bi bi-image"></i>
                                    <span>No image available</span>
                                </div>

                            <?php endif; ?>


                            <div class="item-body">

                                <h5>
                                    <?= e($item['item_name']) ?>
                                </h5>

                                <p class="item-details">
                                    <i class="bi bi-tag"></i>
                                    <?= e($item['category_name'] ?? 'Uncategorized') ?>
                                </p>

                                <p class="item-details">
                                    <i class="bi bi-geo-alt"></i>
                                    <?= e($item['location']) ?>
                                </p>

                                <p class="item-details">
                                    <i class="bi bi-calendar"></i>
                                    <?= e($item['date_lost']) ?>
                                </p>

                                <span class="status-badge <?= $badge_class ?>">
                                    <?= e($status) ?>
                                </span>

                                <a
                                    href="../Lost_items/view.php?id=<?= (int)$item['lost_id'] ?>"
                                    class="btn btn-view-lost btn-sm w-100 mt-3"
                                >
                                    <i class="bi bi-eye me-1"></i>
                                    View Details
                                </a>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-state mb-5">

                <i class="bi bi-search"></i>

                <h5>No Matching Lost Items</h5>

                <p>No lost items matched your search.</p>

            </div>

        <?php endif; ?>


        <!-- Found Items -->

        <h5 class="section-title">

            <i class="bi bi-check-circle"></i>

            Found Items

            <span class="badge bg-success section-count">
                <?= count($found_items) ?>
            </span>

        </h5>


        <?php if (count($found_items) > 0): ?>

            <div class="row g-4">

                <?php foreach ($found_items as $item): ?>

                    <?php
                    $status = strtolower($item['status'] ?? '');
                    $badge_class = 'status-closed';

                    if ($status === 'available') {
                        $badge_class = 'status-available';
                    } elseif ($status === 'claimed') {
                        $badge_class = 'status-claimed';
                    } elseif ($status === 'returned') {
                        $badge_class = 'status-returned';
                    }
                    ?>

                    <div class="col-md-6 col-lg-4">

                        <div class="item-card">

                            <?php if (!empty($item['image'])): ?>

                                <img
                                    src="../uploads/found_items/<?= rawurlencode(basename($item['image'])) ?>"
                                    class="item-image"
                                    alt="Found item"
                                >

                            <?php else: ?>

                                <div class="no-image">
                                    <i class="bi bi-image"></i>
                                    <span>No image available</span>
                                </div>

                            <?php endif; ?>


                            <div class="item-body">

                                <h5>
                                    <?= e($item['item_name']) ?>
                                </h5>

                                <p class="item-details">
                                    <i class="bi bi-tag"></i>
                                    <?= e($item['category_name'] ?? 'Uncategorized') ?>
                                </p>

                                <p class="item-details">
                                    <i class="bi bi-geo-alt"></i>
                                    <?= e($item['location']) ?>
                                </p>

                                <p class="item-details">
                                    <i class="bi bi-calendar"></i>
                                    <?= e($item['date_found']) ?>
                                </p>

                                <span class="status-badge <?= $badge_class ?>">
                                    <?= e($status) ?>
                                </span>

                                <a
                                    href="../Found_items/view.php?id=<?= (int)$item['found_id'] ?>"
                                    class="btn btn-view-found btn-sm w-100 mt-3"
                                >
                                    <i class="bi bi-eye me-1"></i>
                                    View Details
                                </a>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-state">

                <i class="bi bi-search"></i>

                <h5>No Matching Found Items</h5>

                <p>No found items matched your search.</p>

            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>


<?php include $_SERVER['DOCUMENT_ROOT'] .
    "/USTED Lost and Found/includes/footer.php"; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>