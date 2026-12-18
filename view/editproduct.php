<?php

if (!defined('APP_LOADED')) {
    $query = isset($_GET['id']) && is_string($_GET['id']) ? '&id=' . urlencode($_GET['id']) : '';
    header('Location: ../index.php?page=editproduct' . $query);
    exit;
}

$pageTitle = 'Edit Product';

$idInput = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null);
$productId = filter_var($idInput, FILTER_VALIDATE_INT);

if ($productId === false || $productId <= 0) {
    set_flash('danger', 'Invalid product ID.');
    redirect('index.php?page=listview');
}

$stmt = null;
try {
    $stmt = $connection->prepare(
        'SELECT ProductID, ProductName, Qty, Price, Description FROM TblProducts WHERE ProductID = ?'
    );
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing = $result ? $result->fetch_assoc() : null;
    if ($result instanceof mysqli_result) {
        $result->free();
    }
    $stmt->close();
    $stmt = null;
} catch (mysqli_sql_exception $ex) {
    if ($stmt instanceof mysqli_stmt) {
        $stmt->close();
    }
    set_flash('danger', 'Unable to load product details. Please try again.');
    redirect('index.php?page=listview');
}

if ($existing === null) {
    set_flash('warning', 'Product not found.');
    redirect('index.php?page=listview');
}

$errors = [];
$form = [
    'product_name' => $existing['ProductName'],
    'qty' => $existing['Qty'],
    'price' => $existing['Price'],
    'description_raw' => $existing['Description'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form token. Please reload the page and try again.';
    } else {
        $validation = validate_product_input($_POST);
        $form = $validation['data'];
        $errors = $validation['errors'];

        if (empty($errors)) {
            $updateStmt = null;
            try {
                $updateStmt = $connection->prepare(
                    'UPDATE TblProducts
                     SET ProductName = ?, Qty = ?, Price = ?, Description = ?
                     WHERE ProductID = ?'
                );
                $updateStmt->bind_param(
                    'sidsi',
                    $form['product_name'],
                    $form['qty'],
                    $form['price'],
                    $form['description'],
                    $productId
                );
                $updateStmt->execute();
                $updateStmt->close();
                $updateStmt = null;

                set_flash('success', 'Product updated successfully.');
                redirect('index.php?page=listview');
            } catch (mysqli_sql_exception $ex) {
                if ($updateStmt instanceof mysqli_stmt) {
                    $updateStmt->close();
                }

                if ($ex->getCode() === 1062) {
                    $errors[] = 'Product name already exists. Please use a different name.';
                } else {
                    $errors[] = 'Unable to update product. Please check your input and try again.';
                }
            }
        }
    }
}
?>

<div class="form-shell">
    <section class="section-frame">
        <div class="section-head">
            <h1 class="section-title">Edit Product #<?= e(str_pad((string)$productId, 3, '0', STR_PAD_LEFT)) ?></h1>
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

        <form method="post" action="index.php?page=editproduct&amp;id=<?= $productId ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= $productId ?>">

            <div class="mb-3">
                <label for="product_name" class="clean-label">Product Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control clean-input" id="product_name" name="product_name"
                    maxlength="100" required value="<?= e($form['product_name']) ?>">
            </div>

            <div class="row g-3">
                <div class="col-sm-6 mb-3">
                    <label for="qty" class="clean-label">Quantity <span class="text-danger">*</span></label>
                    <input type="number" class="form-control clean-input" id="qty" name="qty"
                        min="0" step="1" required value="<?= e($form['qty']) ?>">
                </div>

                <div class="col-sm-6 mb-3">
                    <label for="price" class="clean-label">Price (USD) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control clean-input" id="price" name="price"
                        min="0.01" step="0.01" required value="<?= e($form['price']) ?>">
                </div>
            </div>

            <div class="mb-4">
                <label for="description" class="clean-label">Description</label>
                <textarea class="form-control clean-input" id="description" name="description"
                    rows="3" maxlength="255"><?= e($form['description_raw']) ?></textarea>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button type="submit" class="btn-ink">Update Product</button>
                <a href="index.php?page=listview" class="btn-ghost">Cancel</a>
            </div>
        </form>
    </section>
</div>
