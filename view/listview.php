<?php

if (!defined('APP_LOADED')) {
    header('Location: ../index.php?page=listview');
    exit;
}

$pageTitle = 'Product List';

$products = [];
$loadError = '';

try {
    $result = $connection->query(
        'SELECT ProductID, ProductName, Qty, Price, Amount, Amount_Riel, Description, create_date
         FROM view_list_product
         ORDER BY CAST(ProductID AS UNSIGNED) ASC'
    );
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
} catch (mysqli_sql_exception $ex) {
    $loadError = 'Unable to load products right now. Please check the database setup.';
}
?>

<section class="section-frame">
    <div class="section-head">
        <h1 class="section-title">Product List</h1>
        <a href="index.php?page=insertproduct" class="btn-ink">+ Add Product</a>
    </div>

    <?php if ($loadError !== ''): ?>
        <div class="clean-alert clean-alert-danger mb-0" role="alert"><?= e($loadError) ?></div>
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
                            <td class="id-cell"><?= e($row['ProductID']) ?></td>
                            <td class="product-name-cell"><?= e($row['ProductName']) ?></td>
                            <td class="num-col"><?= e($row['Qty']) ?></td>
                            <td class="num-col">$<?= e(number_format((float)$row['Price'], 2)) ?></td>
                            <td class="num-col amount-usd"><?= e($row['Amount']) ?></td>
                            <td class="num-col amount-riel"><?= e($row['Amount_Riel']) ?></td>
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
