<?php
require_once "../config/session.php";
require_once "../config/database.php";
require_once "../includes/back_to_dashboard.php";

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

    $stmt->bind_param(
        "ssss",
        $keyword,
        $keyword,
        $keyword,
        $keyword
    );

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

    $stmt->bind_param(
        "ssss",
        $keyword,
        $keyword,
        $keyword,
        $keyword
    );

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $found_items[] = $row;
    }

    $stmt->close();
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$total_results = count($lost_items) + count($found_items);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Search Items | USTED Lost and Found</title>

    <link rel="stylesheet"
          href="../assets/css/bootstrap.min.css">

    <link rel="stylesheet"
          href="../assets/css/bootstrap-icons.css">

    <style>

        body {
    background: #f3f6fb;
    font-family: Arial, sans-serif;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

.page-footer {
    margin-top: 120px !important;
    width: 100%;
    flex-shrink: 0;
}

        .container {
    max-width: 1200px;
    margin-top: 40px;
    margin-bottom: 50px;
    flex: 1 0 auto;
}

        .search-header {
            background: #173b68;
            color: white;
            padding: 35px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .search-header h2 {
            font-weight: 700;
        }

        .search-header p {
            color: #dce8f5;
        }

        .search-form {
            max-width: 750px;
        }

        .search-form .form-control {
            padding: 13px;
            border-radius: 8px 0 0 8px;
        }

        .search-form button {
            border-radius: 0 8px 8px 0;
            padding: 12px 25px;
        }

        .section-title {
            color: #173b68;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .item-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
            height: 100%;
            transition: 0.2s;
        }

        .item-card:hover {
            transform: translateY(-3px);
        }

        .item-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #e9eef5;
        }

        .no-image {
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e9eef5;
            color: #68778a;
            font-size: 45px;
        }

        .item-body {
            padding: 20px;
        }

        .item-body h5 {
            color: #173b68;
            font-weight: 700;
        }

        .item-details {
            color: #68778a;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .badge {
            padding: 8px 12px;
            text-transform: capitalize;
        }

        .empty-result {
            background: white;
            padding: 35px;
            border-radius: 12px;
            text-align: center;
            color: #68778a;
        }

.automatic-match-btn {
    background: transparent !important;
    color: #ffffff !important;
    border: none !important;
    font-weight: bold;
    padding: 10px 18px;
    text-decoration: none;
}

.automatic-match-btn:hover {
    color: #dce8f5 !important;
    text-decoration: underline;
}
}

    </style>

</head>

<body>

<div class="container">

    <!-- Search Header -->
    <div class="search-header">

        <h2>
            <i class="bi bi-search"></i>
            Search Lost and Found Items
        </h2>

        <p>
            Search for missing belongings or items that have been found
            on campus.
        </p>

        <form method="GET" class="search-form">

            <div class="input-group">

                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Enter item name, category or location..."
                    value="<?php echo e($search); ?>"
                    required
                >

                <button type="submit" class="btn btn-light fw-bold">

                    <i class="bi bi-search"></i>
                    Search

                </button>

</div>

</form>

<div class="mb-4 text-end">

    <a href="matches.php" class="automatic-match-btn">

        <i class="bi bi-arrow-left-right"></i>
        View Automatic Matches

    </a>

</div>


    <?php if ($search !== ''): ?>

        <div class="mb-4">

            <h5 class="section-title">
                Search Results
            </h5>

            <p>
                Found
                <strong><?php echo $total_results; ?></strong>
                result(s) for
                <strong>"<?php echo e($search); ?>"</strong>.
            </p>

        </div>


        <!-- Lost Items -->
        <h5 class="section-title">

            <i class="bi bi-exclamation-circle"></i>
            Lost Items

            <span class="badge bg-primary">
                <?php echo count($lost_items); ?>
            </span>

        </h5>

        <?php if (count($lost_items) > 0): ?>

            <div class="row g-4 mb-5">

                <?php foreach ($lost_items as $item): ?>

                    <div class="col-md-4">

                        <div class="item-card">

                            <?php if (!empty($item['image'])): ?>

                                <img
                                    src="../uploads/lost_items/<?php echo rawurlencode(basename($item['image'])); ?>"
                                    class="item-image"
                                    alt="Lost item"
                                >

                            <?php else: ?>

                                <div class="no-image">
                                    <i class="bi bi-image"></i>
                                </div>

                            <?php endif; ?>

                            <div class="item-body">

                                <h5>
                                    <?php echo e($item['item_name']); ?>
                                </h5>

                                <p class="item-details">

                                    <i class="bi bi-tag"></i>

                                    <?php echo e($item['category_name'] ?? 'Uncategorized'); ?>

                                </p>

                                <p class="item-details">

                                    <i class="bi bi-geo-alt"></i>

                                    <?php echo e($item['location']); ?>

                                </p>

                                <p class="item-details">

                                    <i class="bi bi-calendar"></i>

                                    <?php echo e($item['date_lost']); ?>

                                </p>

                                <span class="badge bg-warning text-dark">
                                    <?php echo e($item['status']); ?>
                                </span>

                                <a
                                    href="../Lost_items/view.php?id=<?php echo $item['lost_id']; ?>"
                                    class="btn btn-primary btn-sm w-100 mt-3"
                                >

                                    <i class="bi bi-eye"></i>
                                    View Details

                                </a>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-result mb-5">
                No matching lost items found.
            </div>

        <?php endif; ?>


        <!-- Found Items -->
        <h5 class="section-title">

            <i class="bi bi-check-circle"></i>
            Found Items

            <span class="badge bg-success">
                <?php echo count($found_items); ?>
            </span>

        </h5>

        <?php if (count($found_items) > 0): ?>

            <div class="row g-4">

                <?php foreach ($found_items as $item): ?>

                    <div class="col-md-4">

                        <div class="item-card">

                            <?php if (!empty($item['image'])): ?>

                                <img
                                    src="../uploads/found_items/<?php echo rawurlencode(basename($item['image'])); ?>"
                                    class="item-image"
                                    alt="Found item"
                                >

                            <?php else: ?>

                                <div class="no-image">
                                    <i class="bi bi-image"></i>
                                </div>

                            <?php endif; ?>

                            <div class="item-body">

                                <h5>
                                    <?php echo e($item['item_name']); ?>
                                </h5>

                                <p class="item-details">

                                    <i class="bi bi-tag"></i>

                                    <?php echo e($item['category_name'] ?? 'Uncategorized'); ?>

                                </p>

                                <p class="item-details">

                                    <i class="bi bi-geo-alt"></i>

                                    <?php echo e($item['location']); ?>

                                </p>

                                <p class="item-details">

                                    <i class="bi bi-calendar"></i>

                                    <?php echo e($item['date_found']); ?>

                                </p>

                                <span class="badge bg-success">
                                    <?php echo e($item['status']); ?>
                                </span>

                                <a
                                    href="../found_items/view.php?id=<?php echo $item['found_id']; ?>"
                                    class="btn btn-success btn-sm w-100 mt-3"
                                >

                                    <i class="bi bi-eye"></i>
                                    View Details

                                </a>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-result">
                No matching found items found.
            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>

<div class="page-footer">
    <?php include $_SERVER['DOCUMENT_ROOT'] .
        "/USTED Lost and Found/includes/footer.php"; ?>
</div>
</body>
</html>