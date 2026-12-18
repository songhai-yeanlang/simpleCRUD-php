<?php

if (!defined('APP_LOADED')) {
    header('Location: ../index.php?page=insertproduct');
    exit;
}

$pageTitle = 'Add Product';

$errors = [];
$form = [
    'product_name' => '',
    'qty' => '',
    'price' => '',
    'description_raw' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form token. Please reload the page and try again.';
    } else {
        $validation = validate_product_input($_POST);
        $form = $validation['data'];
        $errors = $validation['errors'];

        if (empty($errors)) {
            $stmt = null;
            try {
                $stmt = $connection->prepare('CALL pro_insertProduct(?, ?, ?, ?)');
                $stmt->bind_param(
                    'sids',
                    $form['product_name'],
                    $form['qty'],
                    $form['price'],
                    $form['description']
                );
                $stmt->execute();
                $stmt->close();
                $stmt = null;
                clear_stored_results($connection);

                set_flash('success', 'Product added successfully.');
                redirect('index.php?page=listview');
            } catch (mysqli_sql_exception $ex) {
                if ($stmt instanceof mysqli_stmt) {
                    $stmt->close();
                }
                clear_stored_results($connection);

                if ($ex->getCode() === 1062) {
                    $errors[] = 'Product name already exists. Please use a different name.';
                } else {
                    $errors[] = 'Unable to add product. Please check your input and try again.';
                }
            }
        }
    }
}
?>

<div class="form-shell">
    <section class="section-frame">
        <div class="section-head">
            <h1 class="section-title">Add Product</h1>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="clean-alert clean-alert-danger" role="alert">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="index.php?page=insertproduct" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="mb-3">
                <label for="product_name" class="clean-label">Product Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control clean-input" id="product_name" name="product_name"
                    maxlength="100" placeholder="e.g. Iced Latte" required value="<?= e($form['product_name']) ?>">
            </div>

            <div class="row g-3">
                <div class="col-sm-6 mb-3">
                    <label for="qty" class="clean-label">Quantity <span class="text-danger">*</span></label>
                    <input type="number" class="form-control clean-input" id="qty" name="qty"
                        min="0" step="1" placeholder="0" required value="<?= e($form['qty']) ?>">
                </div>

                <div class="col-sm-6 mb-3">
                    <label for="price" class="clean-label">Price (USD) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control clean-input" id="price" name="price"
                        min="0.01" step="0.01" placeholder="0.00" required value="<?= e($form['price']) ?>">
                </div>
            </div>

            <div class="mb-4">
                <label for="description" class="clean-label">Description</label>
                <textarea class="form-control clean-input" id="description" name="description"
                    rows="3" maxlength="255" placeholder="Optional product note"><?= e($form['description_raw']) ?></textarea>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button type="submit" class="btn-ink">Save Product</button>
                <a href="index.php?page=listview" class="btn-ghost">Cancel</a>
            </div>
        </form>
    </section>
</div>
