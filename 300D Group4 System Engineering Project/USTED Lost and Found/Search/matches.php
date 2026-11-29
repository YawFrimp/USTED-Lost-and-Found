<?php
require_once "../config/session.php";
require_once "../config/database.php";

// Check whether user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Convert text into searchable words
function getWords($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\s]/', ' ', $text);

    $words = preg_split('/\s+/', $text);

    $stop_words = [
        'the', 'and', 'for', 'with', 'from',
        'this', 'that', 'was', 'are', 'has',
        'have', 'my', 'its', 'item', 'found',
        'lost', 'of', 'in', 'on', 'a', 'an'
    ];

    return array_values(array_unique(array_filter(
        $words,
        function($word) use ($stop_words) {
            return strlen($word) > 2 &&
                   !in_array($word, $stop_words);
        }
    )));
}

// Calculate matching percentage
function calculateMatch($lost, $found) {

    $score = 0;

    // Compare categories
    if (
        !empty($lost['category_name']) &&
        !empty($found['category_name']) &&
        strtolower($lost['category_name']) ===
        strtolower($found['category_name'])
    ) {
        $score += 35;
    }

    // Compare item names
    $lost_name = strtolower($lost['item_name']);
    $found_name = strtolower($found['item_name']);

    if ($lost_name === $found_name) {
        $score += 40;
    } else {
        $lost_words = getWords($lost_name);
        $found_words = getWords($found_name);

        $common = count(array_intersect($lost_words, $found_words));
        $total = count(array_unique(array_merge($lost_words, $found_words)));

        if ($total > 0) {
            $score += ($common / $total) * 40;
        }
    }

    // Compare descriptions
    $lost_description = getWords($lost['description']);
    $found_description = getWords($found['description']);

    $common_description = count(array_intersect(
        $lost_description,
        $found_description
    ));

    $total_description = count(array_unique(array_merge(
        $lost_description,
        $found_description
    )));

    if ($total_description > 0) {
        $score += ($common_description / $total_description) * 15;
    }

    // Compare locations
    $lost_location = strtolower(trim($lost['location']));
    $found_location = strtolower(trim($found['location']));

    if ($lost_location === $found_location) {
        $score += 10;
    } else {
        $lost_location_words = getWords($lost_location);
        $found_location_words = getWords($found_location);

        if (count(array_intersect(
            $lost_location_words,
            $found_location_words
        )) > 0) {
            $score += 5;
        }
    }

    return min(100, round($score));
}

// Fetch open lost items
$lost_query = $conn->query("
    SELECT
        l.lost_id,
        l.item_name,
        l.description,
        l.location,
        l.date_lost,
        l.image,
        c.category_name
    FROM lost_items l
    LEFT JOIN categories c
        ON l.category_id = c.category_id
    WHERE l.status = 'open'
");

// Fetch available found items
$found_query = $conn->query("
    SELECT
        f.found_id,
        f.item_name,
        f.description,
        f.location,
        f.date_found,
        f.image,
        c.category_name
    FROM found f
    LEFT JOIN categories c
        ON f.category_id = c.category_id
    WHERE f.status = 'available'
");

$lost_items = [];
$found_items = [];

while ($row = $lost_query->fetch_assoc()) {
    $lost_items[] = $row;
}

while ($row = $found_query->fetch_assoc()) {
    $found_items[] = $row;
}

// Compare lost and found items
$matches = [];

foreach ($lost_items as $lost) {

    foreach ($found_items as $found) {

        $percentage = calculateMatch($lost, $found);

        // Only display matches with at least 25%
        if ($percentage >= 25) {

            $matches[] = [
                'lost' => $lost,
                'found' => $found,
                'percentage' => $percentage
            ];
        }
    }
}

// Sort matches from highest to lowest percentage
usort($matches, function($a, $b) {
    return $b['percentage'] <=> $a['percentage'];
});

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Automatic Matches | USTED Lost and Found</title>

    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #f3f6fb;
            font-family: Arial, sans-serif;
        }

        .page-container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 0 15px;
        }

        .page-header {
            background: #173b68;
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .match-card {
            background: white;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 20px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
        }

        .item-box {
            background: #f8faff;
            border: 1px solid #e0e7f0;
            border-radius: 8px;
            padding: 15px;
            height: 100%;
        }

        .item-box h5 {
            color: #173b68;
            font-weight: bold;
        }

        .match-score {
            font-size: 22px;
            font-weight: bold;
            color: #198754;
        }

        .item-image {
            width: 100%;
            height: 150px;
            object-fit: contain;
            background: #f1f1f1;
            border-radius: 7px;
            margin-bottom: 12px;
        }

        .no-image {
            height: 150px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f1f1;
            border-radius: 7px;
            margin-bottom: 12px;
            color: #777;
        }

    </style>

</head>

<body>

    <?php require_once "../includes/navbar.php"; ?>

    <div class="page-container">

        <div class="page-header">

            <h2>
                <i class="bi bi-arrow-left-right"></i>
                Automatic Item Matching
            </h2>

            <p class="mb-0">
                Possible matches between reported lost and found items.
            </p>

        </div>

        <div class="alert alert-info">

            <i class="bi bi-info-circle"></i>

            The system compares item names, categories,
            descriptions and locations to identify possible matches.

            Matching percentages are suggestions, not proof of ownership.

        </div>

        <?php if (count($matches) > 0): ?>

            <h5 class="mb-3">
                <?= count($matches) ?> Possible Match(es) Found
            </h5>

            <?php foreach ($matches as $match): ?>

                <?php
                    $lost = $match['lost'];
                    $found = $match['found'];
                    $percentage = $match['percentage'];
                ?>

                <div class="match-card">

                    <div class="row g-3">

                        <!-- Lost item -->

                        <div class="col-md-5">

                            <div class="item-box">

                                <span class="badge bg-danger mb-2">
                                    Lost Item
                                </span>

                                <?php if (!empty($lost['image'])): ?>

                                    <img
                                        src="../uploads/lost_items/<?= e($lost['image']) ?>"
                                        class="item-image"
                                        alt="Lost item"
                                    >

                                <?php else: ?>

                                    <div class="no-image">
                                        <i class="bi bi-image fs-1"></i>
                                    </div>

                                <?php endif; ?>

                                <h5><?= e($lost['item_name']) ?></h5>

                                <p>
                                    <strong>Category:</strong>
                                    <?= e($lost['category_name'] ?? 'Uncategorized') ?>
                                </p>

                                <p>
                                    <strong>Location:</strong>
                                    <?= e($lost['location']) ?>
                                </p>

                                <p>
                                    <strong>Date Lost:</strong>
                                    <?= e($lost['date_lost']) ?>
                                </p>

                                <a
                                    href="../Lost_items/view.php?id=<?= (int)$lost['lost_id'] ?>"
                                    class="btn btn-outline-primary btn-sm"
                                >
                                    View Lost Item
                                </a>

                            </div>

                        </div>

                        <!-- Match percentage -->

                        <div class="col-md-2 d-flex flex-column justify-content-center align-items-center text-center">

                            <i class="bi bi-arrow-left-right fs-2 text-primary"></i>

                            <div class="match-score mt-2">
                                <?= $percentage ?>%
                            </div>

                            <small class="text-muted">
                                Match Score
                            </small>

                        </div>

                        <!-- Found item -->

                        <div class="col-md-5">

                            <div class="item-box">

                                <span class="badge bg-success mb-2">
                                    Found Item
                                </span>

                                <?php if (!empty($found['image'])): ?>

                                    <img
                                        src="../uploads/found_items/<?= e($found['image']) ?>"
                                        class="item-image"
                                        alt="Found item"
                                    >

                                <?php else: ?>

                                    <div class="no-image">
                                        <i class="bi bi-image fs-1"></i>
                                    </div>

                                <?php endif; ?>

                                <h5><?= e($found['item_name']) ?></h5>

                                <p>
                                    <strong>Category:</strong>
                                    <?= e($found['category_name'] ?? 'Uncategorized') ?>
                                </p>

                                <p>
                                    <strong>Location:</strong>
                                    <?= e($found['location']) ?>
                                </p>

                                <p>
                                    <strong>Date Found:</strong>
                                    <?= e($found['date_found']) ?>
                                </p>

                                <a
                                    href="../found_items/view.php?id=<?= (int)$found['found_id'] ?>"
                                    class="btn btn-outline-success btn-sm"
                                >
                                    View Found Item
                                </a>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="alert alert-warning text-center p-4">

                <i class="bi bi-search fs-1"></i>

                <h5 class="mt-3">
                    No Possible Matches Found
                </h5>

                <p class="mb-0">
                    The system has not identified any matching lost
                    and found items yet.
                </p>

            </div>

        <?php endif; ?>

        <div class="mt-4">

            <a href="index.php" class="btn btn-primary">
                <i class="bi bi-search"></i>
                Back to Search
            </a>

        </div>

    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>

</body>
</html>