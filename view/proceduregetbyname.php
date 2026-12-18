<?php

if (!defined('APP_LOADED')) {
    $query = isset($_GET['name']) && is_string($_GET['name']) ? '&name=' . urlencode($_GET['name']) : '';
    header('Location: ../index.php?page=proceduregetbyname' . $query);
    exit;
}

$pageTitle = 'Search by Name';

$keyword = isset($_GET['name']) && is_string($_GET['name']) ? trim($_GET['name']) : '';
$searched = array_key_exists('name', $_GET);
$error = '';
$products = [];

if ($searched) {
    if ($keyword === '') {
        $error = 'Please enter a product name to search.';
    } elseif (mb_strlen($keyword, 'UTF-8') > 100) {
        $error = 'Search keyword must be 100 characters or fewer.';
    } else {
        $stmt = null;
        try {
            $stmt = $connection->prepare('CALL pro_getProductByName(?)');
            $stmt->bind_param('s', $keyword);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result instanceof mysqli_result) {
                $products = $result->fetch_all(MYSQLI_ASSOC);
                $result->free();
            }
            $stmt->close();
            $stmt = null;
            clear_stored_results($connection);
        } catch (mysqli_sql_exception $ex) {
            if ($stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
            clear_stored_results($connection);
            $error = 'Unable to search products right now. Please try again.';
        }
    }
} else {
    try {
        $products = fetch_all_products($connection);
    } catch (mysqli_sql_exception $ex) {
        $error = 'Unable to load products right now. Please try again.';
    }
}
?>

<section class="section-frame">
    <div class="section-head">
        <h1 class="section-title">Search Product by Name</h1>

        <form method="get" action="index.php" class="search-bar">
            <input type="hidden" name="page" value="proceduregetbyname">
            <div class="search-input-wrap">
                <span class="search-input-icon" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </span>
                <input type="text" class="form-control clean-input" id="name" name="name"
                    maxlength="100" placeholder="Enter product name..." aria-label="Product Name"
                    required value="<?= e($keyword) ?>">
            </div>
            <button type="submit" class="btn-ink">Search</button>
            <?php if ($searched): ?>
                <a href="index.php?page=proceduregetbyname" class="btn-ghost">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($error !== ''): ?>
        <div class="clean-alert clean-alert-danger mb-0" role="alert"><?= e($error) ?></div>
    <?php elseif ($searched && empty($products)): ?>
        <div class="not-found-state" role="status">
            <div class="not-found-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                    stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    <line x1="8" y1="11" x2="14" y2="11"></line>
                </svg>
            </div>
            <h2 class="not-found-title">No Results Found</h2>
            <p class="not-found-text">
                No products matched <strong><?= e($keyword) ?></strong>. Try a different keyword or view all products.
            </p>
            <div class="not-found-actions">
                <a href="index.php?page=proceduregetbyname" class="btn-ghost">Clear Search</a>
                <a href="index.php?page=listview" class="btn-ink">View All Products</a>
            </div>
        </div>
    <?php elseif (empty($products)): ?>
        <div class="empty-state">
            <div class="empty-state-title">No products yet</div>
            <p class="mb-3 small">Get started by adding your first product record.</p>
            <a href="index.php?page=insertproduct" class="btn-ink">+ Add Product</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="clean-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th class="num-col">Qty</th>
                        <th class="num-col">Price</th>
                        <th class="num-col">Amount</th>
                        <th class="num-col">Riel</th>
                        <th>Description</th>
                        <th>Created</th>
                        <th class="action-cell">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $row): ?>
                        <?php $numericId = (int)$row['ProductID']; ?>
                        <tr>
                            <td class="id-cell"><?= e(str_pad((string)$numericId, 3, '0', STR_PAD_LEFT)) ?></td>
                            <td class="product-name-cell"><?= e($row['ProductName']) ?></td>
                            <td class="num-col"><?= e($row['Qty']) ?></td>
                            <td class="num-col">$<?= e(number_format((float)$row['Price'], 2)) ?></td>
                            <td class="num-col amount-usd">$<?= e(number_format((float)$row['Amount'], 2)) ?></td>
                            <td class="num-col amount-riel"><?= e(number_format((float)$row['Amount'] * 4100, 0)) ?> ៛</td>
                            <td class="muted-cell"><?= ($row['Description'] !== null && $row['Description'] !== '') ? e($row['Description']) : '-' ?></td>
                            <td class="date-cell"><?= e(format_date_only($row['create_date'] ?? null)) ?></td>
                            <td class="action-cell"><?= render_row_actions($numericId, (string)$row['ProductName']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
