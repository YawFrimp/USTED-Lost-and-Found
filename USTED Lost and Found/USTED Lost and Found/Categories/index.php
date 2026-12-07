<?php

require_once "../config/session.php";
require_once "../config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// Administrator access only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Only administrators can manage categories.");
}

// Search
$search = trim($_GET['search'] ?? '');

if (!empty($search)) {

    $stmt = $conn->prepare(
        "SELECT * FROM categories
         WHERE category_name LIKE ?
         ORDER BY category_id DESC"
    );

    $search_term = "%" . $search . "%";
    $stmt->bind_param("s", $search_term);
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $result = $conn->query(
        "SELECT * FROM categories ORDER BY category_id DESC"
    );

}

// Total categories
$total_categories = $conn->query(
    "SELECT COUNT(*) AS total FROM categories"
)->fetch_assoc()['total'];

// Search result count
$displayed_categories = $result ? $result->num_rows : 0;

// Secure output
function clean($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Categories Management | USTED</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>

        /* GENERAL */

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


        /* PAGE HEADER */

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

        .btn-add {
            background: white;
            color: #123b64;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-add:hover {
            background: #e7f0f8;
            color: #123b64;
            transform: translateY(-2px);
        }


        /* STATISTICS */

        .stat-card {
            background: white;
            border-radius: 13px;
            padding: 23px;
            display: flex;
            align-items: center;
            gap: 18px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.05);
            transition: 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 7px 18px rgba(0, 0, 0, 0.09);
        }

        .stat-icon {
            width: 55px;
            height: 55px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            background: #e4effb;
            color: #23669d;
            flex-shrink: 0;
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


        /* MAIN CONTENT */

        .content-card {
            background: white;
            border-radius: 14px;
            padding: 25px;
            margin-top: 30px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.05);
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #183b5b;
        }


        /* SEARCH */

        .search-form {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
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
            box-shadow: 0 0 0 3px rgba(35, 102, 157, 0.1);
        }

        .search-box i {
            position: absolute;
            left: 13px;
            top: 13px;
            color: #8794a3;
        }

        .btn-search {
            background: #123b64;
            color: white;
            border: none;
            padding: 11px 18px;
            border-radius: 8px;
        }

        .btn-search:hover {
            background: #23669d;
            color: white;
        }

        .btn-reset {
            background: #edf2f7;
            color: #35536e;
            padding: 11px 16px;
            border-radius: 8px;
            text-decoration: none;
        }

        .btn-reset:hover {
            background: #dce6f0;
            color: #123b64;
        }


        /* TABLE */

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
            padding: 16px 15px;
            color: #536273;
            font-size: 14px;
        }

        .table tbody tr:hover {
            background: #f8fbff;
        }

        .category-id {
            font-weight: 700;
            color: #23669d !important;
        }

        .category-name {
            font-weight: 600;
            color: #183b5b !important;
        }


        /* ACTION BUTTONS */

        .action-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            align-items: center;
        }

        .action-buttons form {
            margin: 0;
        }

        .action-buttons .btn {
            font-size: 12px;
            padding: 6px 9px;
            border-radius: 6px;
            transition: 0.2s;
            white-space: nowrap;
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


        /* ALERTS */

        .alert {
            border-radius: 9px;
        }


        /* EMPTY STATE */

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


        /* RESPONSIVE DESIGN */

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

            .search-form {
                width: 100%;
            }

            .search-box {
                width: 100%;
            }

            .search-form button,
            .search-form a {
                flex: 1;
                text-align: center;
            }

        }

    </style>

</head>

<body>

    <!-- NAVBAR -->

    <?php include "../includes/navbar.php"; ?>


    <div class="page-container">

        <!-- PAGE HEADER -->

        <div class="page-header">

            <div class="header-content">

                <div>

                    <h2>
                        <i class="bi bi-tags me-2"></i>
                        Categories Management
                    </h2>

                    <p>
                        Organise and manage the categories used for reported items.
                    </p>

                </div>

                <a href="add.php" class="btn-add">

                    <i class="bi bi-plus-circle me-2"></i>
                    Add New Category

                </a>

            </div>

        </div>


        <!-- SUCCESS MESSAGES -->

        <?php if (isset($_GET['message']) && $_GET['message'] === 'added'): ?>

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle me-2"></i>
                Category added successfully!

                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

            </div>

        <?php elseif (isset($_GET['message']) && $_GET['message'] === 'updated'): ?>

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle me-2"></i>
                Category updated successfully!

                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

            </div>

        <?php elseif (isset($_GET['message']) && $_GET['message'] === 'deleted'): ?>

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle me-2"></i>
                Category deleted successfully!

                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

            </div>

        <?php endif; ?>


        <!-- STATISTICS -->

        <div class="row g-4">

            <div class="col-lg-4 col-md-6">

                <div class="stat-card">

                    <div class="stat-icon">
                        <i class="bi bi-tags"></i>
                    </div>

                    <div>

                        <h3><?= (int)$total_categories ?></h3>

                        <p>Total Categories</p>

                    </div>

                </div>

            </div>

        </div>


        <!-- CATEGORIES TABLE -->

        <div class="content-card">

            <!-- SECTION HEADER AND SEARCH -->

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                <div>

                    <h4 class="section-title mb-1">

                        <i class="bi bi-list-ul me-2"></i>
                        All Categories

                    </h4>

                    <small class="text-muted">
                        View, search, edit and delete item categories.
                    </small>

                </div>


                <!-- SEARCH FORM -->

                <form method="GET" action="index.php" class="search-form">

                    <div class="search-box">

                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            name="search"
                            placeholder="Search categories..."
                            value="<?= clean($search) ?>"
                        >

                    </div>

                    <button type="submit" class="btn btn-search">
                        Search
                    </button>

                    <a href="index.php" class="btn-reset">
                        Reset
                    </a>

                </form>

            </div>


            <!-- TABLE -->

            <div class="table-responsive">

                <table class="table">

                    <thead>

                        <tr>

                            <th>Category ID</th>
                            <th>Category Name</th>
                            <th>Description</th>
                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($result && $result->num_rows > 0): ?>

                        <?php while ($category = $result->fetch_assoc()): ?>

                            <tr>

                                <td class="category-id">

                                    #<?= (int)$category['category_id'] ?>

                                </td>

                                <td class="category-name">

                                    <?= clean($category['category_name']) ?>

                                </td>

                                <td>

                                    <?= clean($category['description']) ?: 'No description provided' ?>

                                </td>

                                <td>

                                    <div class="action-buttons">

                                        <!-- EDIT BUTTON -->

                                        <a
                                            href="edit.php?id=<?= (int)$category['category_id'] ?>"
                                            class="btn btn-edit"
                                            title="Edit Category"
                                        >

                                            <i class="bi bi-pencil-square me-1"></i>
                                            Edit

                                        </a>


                                        <!-- DELETE BUTTON -->

                                        <a
                                            href="delete.php?id=<?= (int)$category['category_id'] ?>"
                                            class="btn btn-delete"
                                            title="Delete Category"
                                            onclick="return confirm('Are you sure you want to delete this category?');"
                                        >

                                            <i class="bi bi-trash me-1"></i>
                                            Delete

                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="4">

                                <div class="empty-state">

                                    <i class="bi bi-inbox"></i>

                                    <h5>No Categories Found</h5>

                                    <p>

                                        <?php if (!empty($search)): ?>

                                            No categories match your search.

                                        <?php else: ?>

                                            There are currently no categories available.

                                        <?php endif; ?>

                                    </p>

                                    <a href="add.php" class="btn btn-primary">

                                        <i class="bi bi-plus-circle me-2"></i>
                                        Add New Category

                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <!-- RESULT COUNT -->

            <div class="text-muted small mt-3">

                Showing <?= (int)$displayed_categories ?>
                categor<?= $displayed_categories === 1 ? 'y' : 'ies' ?>.

            </div>

        </div>

    </div>


    <!-- FOOTER -->

    <?php include $_SERVER['DOCUMENT_ROOT'] .
        "/USTED Lost and Found/includes/footer.php"; ?>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>