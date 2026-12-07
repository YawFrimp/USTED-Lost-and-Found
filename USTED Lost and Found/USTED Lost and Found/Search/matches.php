<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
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

        $total = count(array_unique(array_merge(
            $lost_words,
            $found_words
        )));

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

        if ($percentage >= 25) {

            $matches[] = [
                'lost' => $lost,
                'found' => $found,
                'percentage' => $percentage
            ];
        }
    }
}

// Sort matches from highest to lowest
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

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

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

        .page-header {
            background: linear-gradient(135deg, #123b64, #23669d);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 5px 18px rgba(18,59,100,.15);
        }

        .page-header h2 {
            font-weight: bold;
            margin-bottom: 10px;
        }

        .page-header p {
            color: #e0ecf7;
            margin-bottom: 0;
        }

        .information-box {
            background: #eaf3ff;
            border-left: 5px solid #23669d;
            color: #23476b;
            padding: 18px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .results-heading {
            color: #123b64;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .match-card {
            background: white;
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 22px;
            box-shadow: 0 3px 14px rgba(0,0,0,.06);
            border: 1px solid #e5eaf1;
        }

        .item-box {
            background: #f8faff;
            border: 1px solid #e0e7f0;
            border-radius: 12px;
            padding: 18px;
            height: 100%;
        }

        .item-box h5 {
            color: #123b64;
            font-weight: bold;
            margin-top: 15px;
            margin-bottom: 15px;
        }

        .item-box p {
            margin-bottom: 10px;
            font-size: 14px;
        }

        .item-box strong {
            color: #334155;
        }

        .item-image {
            width: 100%;
            height: 190px;
            object-fit: contain;
            background: #eef2f7;
            border-radius: 10px;
            margin-top: 15px;
            padding: 5px;
        }

        .no-image {
            height: 190px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            background: #eef2f7;
            border-radius: 10px;
            margin-top: 15px;
            color: #94a3b8;
        }

        .no-image i {
            font-size: 45px;
        }

        .lost-badge {
            background: #dc3545;
            color: white;
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }

        .found-badge {
            background: #198754;
            color: white;
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }

        .match-middle {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .match-icon {
            color: #23669d;
            font-size: 32px;
        }

        .match-score {
            font-size: 32px;
            font-weight: bold;
            color: #198754;
            margin-top: 8px;
        }

        .match-label {
            color: #64748b;
            font-size: 13px;
        }

        .match-progress {
            width: 85%;
            height: 9px;
            background: #e2e8f0;
            border-radius: 20px;
            margin-top: 12px;
            overflow: hidden;
        }

        .match-progress-bar {
            height: 100%;
            background: #198754;
            border-radius: 20px;
        }

        .btn-view-lost {
            background: #123b64;
            color: white;
            border: none;
            padding: 9px 15px;
            border-radius: 7px;
        }

        .btn-view-lost:hover {
            background: #23669d;
            color: white;
        }

        .btn-view-found {
            background: #198754;
            color: white;
            border: none;
            padding: 9px 15px;
            border-radius: 7px;
        }

        .btn-view-found:hover {
            background: #146c43;
            color: white;
        }

        .empty-state {
            background: white;
            border-radius: 14px;
            padding: 55px 20px;
            text-align: center;
            box-shadow: 0 3px 14px rgba(0,0,0,.05);
        }

        .empty-state i {
            font-size: 58px;
            color: #23669d;
        }

        .empty-state h5 {
            color: #123b64;
            font-weight: bold;
            margin-top: 18px;
        }

        .back-button {
            background: #123b64;
            color: white;
            border: none;
            padding: 11px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
        }

        .back-button:hover {
            background: #23669d;
            color: white;
        }

        @media (max-width: 767px) {

            .page-container {
                padding: 15px;
            }

            .page-header {
                padding: 22px;
            }

            .page-header h2 {
                font-size: 23px;
            }

            .match-card {
                padding: 15px;
            }

            .match-middle {
                padding: 20px 0;
            }

            .item-box {
                padding: 15px;
            }

            .match-progress {
                width: 65%;
            }

        }

    </style>

</head>

<body>

    <?php include "../includes/navbar.php"; ?>

    <div class="page-container">

        <div class="page-header">

            <h2>
                <i class="bi bi-arrow-left-right"></i>
                Automatic Item Matching
            </h2>

            <p>
                Discover possible matches between reported lost and found items.
            </p>

        </div>

        <div class="information-box">

            <i class="bi bi-info-circle-fill me-2"></i>

            <strong>How automatic matching works:</strong>

            The system compares item names, categories, descriptions
            and locations to identify possible matches.

            Matching percentages are suggestions, not proof of ownership.

        </div>

        <?php if (count($matches) > 0): ?>

            <h5 class="results-heading">

                <i class="bi bi-check-circle-fill text-success me-2"></i>

                <?= count($matches) ?> Possible Match(es) Found

            </h5>

            <?php foreach ($matches as $match): ?>

                <?php
                    $lost = $match['lost'];
                    $found = $match['found'];
                    $percentage = $match['percentage'];
                ?>

                <div class="match-card">

                    <div class="row g-3 align-items-stretch">

                        <!-- Lost Item -->

                        <div class="col-md-5">

                            <div class="item-box">

                                <span class="lost-badge">
                                    <i class="bi bi-exclamation-circle me-1"></i>
                                    Lost Item
                                </span>

                                <?php if (!empty($lost['image'])): ?>

                                    <img
                                        src="../uploads/lost_items/<?= rawurlencode(basename($lost['image'])) ?>"
                                        class="item-image"
                                        alt="Lost item"
                                    >

                                <?php else: ?>

                                    <div class="no-image">
                                        <i class="bi bi-image"></i>
                                        <small>No image available</small>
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
                                    class="btn btn-view-lost btn-sm mt-2"
                                >
                                    <i class="bi bi-eye me-1"></i>
                                    View Lost Item
                                </a>

                            </div>

                        </div>

                        <!-- Match Percentage -->

                        <div class="col-md-2 match-middle">

                            <i class="bi bi-arrow-left-right match-icon"></i>

                            <div class="match-score">
                                <?= $percentage ?>%
                            </div>

                            <small class="match-label">
                                Match Score
                            </small>

                            <div class="match-progress">

                                <div
                                    class="match-progress-bar"
                                    style="width: <?= $percentage ?>%;"
                                ></div>

                            </div>

                        </div>

                        <!-- Found Item -->

                        <div class="col-md-5">

                            <div class="item-box">

                                <span class="found-badge">
                                    <i class="bi bi-check-circle me-1"></i>
                                    Found Item
                                </span>

                                <?php if (!empty($found['image'])): ?>

                                    <img
                                        src="../uploads/found_items/<?= rawurlencode(basename($found['image'])) ?>"
                                        class="item-image"
                                        alt="Found item"
                                    >

                                <?php else: ?>

                                    <div class="no-image">
                                        <i class="bi bi-image"></i>
                                        <small>No image available</small>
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
                                    href="../Found_items/view.php?id=<?= (int)$found['found_id'] ?>"
                                    class="btn btn-view-found btn-sm mt-2"
                                >
                                    <i class="bi bi-eye me-1"></i>
                                    View Found Item
                                </a>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty-state">

                <i class="bi bi-search"></i>

                <h5>No Possible Matches Found</h5>

                <p class="text-muted mb-0">
                    The system has not identified any matching lost
                    and found items yet. New reports may produce matches.
                </p>

            </div>

        <?php endif; ?>

        <div class="mt-4 mb-4">

            <a href="index.php" class="back-button">
                <i class="bi bi-arrow-left me-1"></i>
                Back to Search
            </a>

        </div>

    </div>

    <?php include $_SERVER['DOCUMENT_ROOT'] .
        "/USTED Lost and Found/includes/footer.php"; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>